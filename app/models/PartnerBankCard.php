<?php

/**
 * КАРТЫ, ПРИВЯЗАННЫЕ ЧЕРЕЗ СТРАНИЦУ БАНКА
 *
 * Номер, срок и CVC вводятся только на странице ВТБ. У нас хранятся связка (bindingId),
 * маска номера и срок действия — по ним нельзя расплатиться.
 */

class PartnerBankCard
{
    private $db;

    public function __construct()
    {
        PartnerSchema::ensure();
        $this->db = Database::getInstance()->getConnection();
    }

    private static function clientId(int $userId): string
    {
        return 'aru-partner-' . $userId;
    }

    public function getActive(int $userId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM partner_bank_cards WHERE user_id = ? AND status = 'active' ORDER BY id");
        $stmt->execute([$userId]);
        return $stmt->fetchAll() ?: [];
    }

    public function findByOrderId(string $orderId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM partner_bank_cards WHERE order_id = ?');
        $stmt->execute([$orderId]);
        return $stmt->fetch() ?: null;
    }

    /** Начинает привязку. @return array{ok:bool,formUrl?:string,error?:string} */
    public function start(int $userId, string $returnUrl): array
    {
        if (count($this->getActive($userId)) >= PartnerCard::MAX_PER_USER) {
            return ['ok' => false, 'error' => 'Можно привязать не больше ' . PartnerCard::MAX_PER_USER . ' карт'];
        }
        $orderNumber = 'CARD-' . $userId . '-' . strtoupper(bin2hex(random_bytes(6)));
        $res = VtbPayment::registerBinding($orderNumber, self::clientId($userId), $returnUrl);
        if (!$res['ok']) {
            return ['ok' => false, 'error' => 'Банк не открыл страницу привязки: ' . $res['error']];
        }
        $this->db->prepare('INSERT INTO partner_bank_cards (user_id, order_number, order_id) VALUES (?, ?, ?)')
            ->execute([$userId, $orderNumber, $res['orderId']]);
        return ['ok' => true, 'formUrl' => $res['formUrl']];
    }

    /**
     * Сверяет привязку с банком. Карта становится активной, только если банк вернул связку
     * по нашему заказу и она есть в списке действующих связок этого партнёра.
     *
     * @return array{ok:bool,status:string,error:?string} ok=false — банк не ответил, можно повторить
     */
    public function sync(array $card): array
    {
        if ($card['status'] !== 'pending') {
            return ['ok' => true, 'status' => $card['status'], 'error' => null];
        }
        $clientId = self::clientId((int)$card['user_id']);

        $order = VtbPayment::status($card['order_id']);
        if (!$order['ok']) {
            return ['ok' => false, 'status' => 'pending', 'error' => $order['error']];
        }
        $data = $order['data'];
        if (($data['orderNumber'] ?? '') !== $card['order_number']) {
            error_log('PartnerBankCard::sync #' . $card['id'] . ': orderNumber mismatch');
            return ['ok' => false, 'status' => 'pending', 'error' => 'Номер заказа не совпадает'];
        }
        if ((int)($data['orderStatus'] ?? -1) === VtbPayment::STATUS_DECLINED) {
            $this->db->prepare("UPDATE partner_bank_cards SET status = 'failed' WHERE id = ? AND status = 'pending'")
                ->execute([$card['id']]);
            return ['ok' => true, 'status' => 'failed', 'error' => (string)($data['actionCodeDescription'] ?? '') ?: 'Банк отклонил карту'];
        }

        $bindingId = (string)($data['bindingInfo']['bindingId'] ?? '');
        if ($bindingId === '' || ($data['bindingInfo']['clientId'] ?? '') !== $clientId) {
            return ['ok' => true, 'status' => 'pending', 'error' => null];
        }

        $list = VtbPayment::bindings($clientId);
        if (!$list['ok']) {
            return ['ok' => false, 'status' => 'pending', 'error' => $list['error']];
        }
        foreach ($list['data']['bindings'] ?? [] as $binding) {
            if ((string)($binding['bindingId'] ?? '') !== $bindingId) {
                continue;
            }
            try {
                $this->db->prepare("
                    UPDATE partner_bank_cards SET status = 'active', binding_id = ?, masked_pan = ?, expiry = ?
                    WHERE id = ? AND status = 'pending'
                ")->execute([
                    $bindingId,
                    self::mask((string)($binding['maskedPan'] ?? '')),
                    preg_match('/^\d{6}$/D', (string)($binding['expiryDate'] ?? '')) ? $binding['expiryDate'] : null,
                    $card['id'],
                ]);
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
                $this->db->prepare("UPDATE partner_bank_cards SET status = 'failed' WHERE id = ?")->execute([$card['id']]);
                return ['ok' => true, 'status' => 'failed', 'error' => 'Эта карта уже привязана'];
            }
            ActivityLogger::info('partner.bank_card_bind', 'Карта привязана через банк', 'partner_bank_card', (int)$card['id'], null, (int)$card['user_id']);
            return ['ok' => true, 'status' => 'active', 'error' => null];
        }
        return ['ok' => true, 'status' => 'pending', 'error' => null];
    }

    /** Отвязывает карту в банке и только после этого удаляет у нас. */
    public function unbind(int $id, int $userId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM partner_bank_cards WHERE id = ? AND user_id = ? AND status = 'active'");
        $stmt->execute([$id, $userId]);
        $card = $stmt->fetch();
        if (!$card) {
            return ['ok' => false, 'error' => 'Карта не найдена'];
        }
        $res = VtbPayment::unbind($card['binding_id']);
        if (!$res['ok']) {
            return ['ok' => false, 'error' => 'Банк не отвязал карту: ' . $res['error']];
        }
        $this->db->prepare('DELETE FROM partner_bank_cards WHERE id = ?')->execute([$id]);
        ActivityLogger::info('partner.bank_card_unbind', 'Карта отвязана в банке', 'partner_bank_card', $id, null, $userId);
        return ['ok' => true, 'error' => null];
    }

    /** Первые 4 и последние 4 цифры, что бы ни прислал банк. */
    private static function mask(string $pan): string
    {
        return preg_match('/^(\d{4}).*(\d{4})$/D', $pan, $m) ? $m[1] . ' •••• ' . $m[2] : 'Карта';
    }

    public static function expiryLabel(?string $expiry): string
    {
        return $expiry ? substr($expiry, 4, 2) . '/' . substr($expiry, 2, 2) : '';
    }
}
