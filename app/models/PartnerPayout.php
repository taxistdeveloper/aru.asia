<?php

/**
 * МОДЕЛЬ ВЫПЛАТ ПАРТНЁРАМ
 */

class PartnerPayout
{
    private $db;

    /**
     * Разрешённые переходы: новый статус => из каких статусов в него можно перейти.
     * pending — ждёт проверки, approved — принята, перевод готовится, paid — деньги отправлены.
     * paid и rejected окончательные.
     */
    private const TRANSITIONS = [
        'approved' => ['pending'],
        'paid' => ['approved'],
        'rejected' => ['pending', 'approved'],
    ];

    public function __construct()
    {
        PartnerSchema::ensure();
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Заявка на вывод. Строка пользователя блокируется на время проверки баланса,
     * чтобы одновременные запросы не вывели больше, чем доступно.
     *
     * @return array{ok:bool,id?:int,error?:string}
     */
    public function request(int $partnerUserId, float $amount, string $recipientName, string $iban): array
    {
        $amount = round($amount, 2);
        if ($partnerUserId <= 0 || $amount <= 0) {
            return ['ok' => false, 'error' => 'Укажите сумму вывода'];
        }

        $recipientName = trim(preg_replace('/\s+/u', ' ', $recipientName) ?? '');
        if ($recipientName === '' || mb_strlen($recipientName) > 120) {
            return ['ok' => false, 'error' => 'Укажите имя и фамилию получателя'];
        }

        $iban = self::normalizeIban($iban);
        if ($iban === null) {
            return ['ok' => false, 'error' => 'Проверьте IBAN: 20 символов, начинается с KZ'];
        }

        $earningModel = new PartnerEarning();
        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare('SELECT id FROM users WHERE id = :id FOR UPDATE');
            $lock->execute([':id' => $partnerUserId]);
            $lock->fetchAll();

            $open = $this->db->prepare(
                "SELECT COUNT(*) FROM partner_payouts WHERE partner_user_id = :uid AND status IN ('pending','approved')"
            );
            $open->execute([':uid' => $partnerUserId]);
            if ((int)$open->fetchColumn() > 0) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'У вас уже есть заявка в работе. Новую можно создать после её обработки'];
            }

            $available = round(
                $earningModel->sumByPartner($partnerUserId) - $this->sumReservedByPartner($partnerUserId),
                2
            );
            if ($amount > $available) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'Сумма превышает доступный баланс ('
                    . Partner::formatMoney(max(0, $available)) . ')'];
            }

            $stmt = $this->db->prepare(
                "INSERT INTO partner_payouts
                 (partner_user_id, amount, currency, payment_details, status, created_at)
                 VALUES (:uid, :amount, 'KZT', :details, 'pending', NOW())"
            );
            $stmt->execute([
                ':uid' => $partnerUserId,
                ':amount' => $amount,
                ':details' => 'Получатель: ' . $recipientName . "\nIBAN: " . $iban,
            ]);
            $id = (int)$this->db->lastInsertId();
            $this->db->commit();
            return ['ok' => true, 'id' => $id];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('PartnerPayout::request: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Не удалось создать заявку'];
        }
    }

    /** Казахстанский IBAN без пробелов или null, если не сходится формат либо контрольная сумма. */
    public static function normalizeIban(string $iban): ?string
    {
        $iban = strtoupper(preg_replace('/\s+/', '', $iban) ?? '');
        if (!preg_match('/^KZ(?!00|01|99)\d{2}[A-Z0-9]{16}$/D', $iban)) {
            return null;
        }
        $remainder = 0;
        foreach (str_split(substr($iban, 4) . substr($iban, 0, 4)) as $char) {
            $value = ctype_digit($char) ? $char : (string)(ord($char) - 55);
            foreach (str_split($value) as $digit) {
                $remainder = ($remainder * 10 + (int)$digit) % 97;
            }
        }
        return $remainder === 1 ? $iban : null;
    }

    public function findById(int $id)
    {
        $stmt = $this->db->prepare('SELECT * FROM partner_payouts WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function getByPartner(int $partnerUserId, int $limit = 100): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM partner_payouts WHERE partner_user_id = :uid ORDER BY created_at DESC LIMIT :lim'
        );
        $stmt->bindValue(':uid', $partnerUserId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Сумма выплат в статусах, которые «замораживают» или уже списали баланс.
     * pending/approved/paid — уменьшают доступный баланс; rejected — нет.
     */
    public function sumReservedByPartner(int $partnerUserId): float
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(amount), 0)
             FROM partner_payouts
             WHERE partner_user_id = :uid
               AND status IN ('pending','approved','paid')"
        );
        $stmt->execute([':uid' => $partnerUserId]);
        return (float)$stmt->fetchColumn();
    }

    public function sumPaidByPartner(int $partnerUserId): float
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(amount), 0)
             FROM partner_payouts
             WHERE partner_user_id = :uid
               AND status = 'paid'"
        );
        $stmt->execute([':uid' => $partnerUserId]);
        return (float)$stmt->fetchColumn();
    }

    /**
     * Меняет статус, только если переход разрешён. Проверка и запись — одним UPDATE,
     * поэтому одну заявку нельзя обработать дважды.
     */
    public function transition(int $id, string $status, ?int $adminId, ?string $adminNote = null, ?string $bankReference = null): bool
    {
        $from = self::TRANSITIONS[$status] ?? null;
        if ($from === null || ($status === 'paid' && (string)$bankReference === '')) {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE partner_payouts
             SET status = ?,
                 admin_note = COALESCE(?, admin_note),
                 bank_reference = COALESCE(?, bank_reference),
                 processed_by_admin_id = ?,
                 processed_at = NOW()
             WHERE id = ? AND status IN (" . implode(',', array_fill(0, count($from), '?')) . ")"
        );
        $stmt->execute(array_merge([$status, $adminNote, $bankReference, $adminId, $id], $from));
        return $stmt->rowCount() === 1;
    }

    public function hasOpen(int $partnerUserId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM partner_payouts WHERE partner_user_id = :uid AND status IN ('pending','approved') LIMIT 1"
        );
        $stmt->execute([':uid' => $partnerUserId]);
        return (bool)$stmt->fetchColumn();
    }

    /** Незавершённые заявки: ждут проверки или перевода. */
    public function getPending(int $limit = 100): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, u.email AS partner_email, u.full_name AS partner_name
             FROM partner_payouts p
             LEFT JOIN users u ON u.id = p.partner_user_id
             WHERE p.status IN ('pending','approved')
             ORDER BY p.created_at ASC
             LIMIT :lim"
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }
}
