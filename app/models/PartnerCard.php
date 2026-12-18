<?php

/**
 * КАРТЫ ПАРТНЁРА ДЛЯ ВЫПЛАТ
 *
 * Хранится только IBAN карты: номер карты, срок и CVV на сайте не запрашиваются.
 */

class PartnerCard
{
    public const MAX_PER_USER = 5;

    private $db;

    public function __construct()
    {
        PartnerSchema::ensure();
        $this->db = Database::getInstance()->getConnection();
    }

    public function getByUser(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM partner_cards WHERE user_id = ? ORDER BY id');
        $stmt->execute([$userId]);
        return $stmt->fetchAll() ?: [];
    }

    /** Карта только своего владельца. */
    public function findForUser(int $id, int $userId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM partner_cards WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }

    /** @return array{ok:bool,id?:int,error?:string} */
    public function add(int $userId, string $label, string $recipientName, string $iban): array
    {
        $label = trim($label);
        $recipientName = trim(preg_replace('/\s+/u', ' ', $recipientName) ?? '');
        if ($recipientName === '' || mb_strlen($recipientName) > 120) {
            return ['ok' => false, 'error' => 'Укажите имя и фамилию получателя'];
        }
        if (mb_strlen($label) > 60) {
            return ['ok' => false, 'error' => 'Название карты — не больше 60 символов'];
        }
        $iban = PartnerPayout::normalizeIban($iban);
        if ($iban === null) {
            return ['ok' => false, 'error' => 'Проверьте IBAN: 20 символов, начинается с KZ'];
        }
        if (count($this->getByUser($userId)) >= self::MAX_PER_USER) {
            return ['ok' => false, 'error' => 'Можно сохранить не больше ' . self::MAX_PER_USER . ' карт'];
        }

        try {
            $this->db->prepare('INSERT INTO partner_cards (user_id, label, recipient_name, iban) VALUES (?, ?, ?, ?)')
                ->execute([$userId, $label !== '' ? $label : null, $recipientName, $iban]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return ['ok' => false, 'error' => 'Эта карта уже добавлена'];
            }
            error_log('PartnerCard::add: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Не удалось добавить карту'];
        }
        return ['ok' => true, 'id' => (int)$this->db->lastInsertId()];
    }

    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM partner_cards WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        return $stmt->rowCount() === 1;
    }

    public static function maskIban(string $iban): string
    {
        return substr($iban, 0, 4) . ' •••• ' . substr($iban, -4);
    }

    public static function title(array $card): string
    {
        return trim((string)($card['label'] ?? '')) ?: 'Карта';
    }
}
