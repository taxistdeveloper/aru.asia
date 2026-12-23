<?php

/**
 * МОДЕЛЬ НАЧИСЛЕНИЙ ПАРТНЁРАМ
 */

class PartnerEarning
{
    private $db;

    public function __construct()
    {
        PartnerSchema::ensure();
        $this->db = Database::getInstance()->getConnection();
    }

    public function create(array $data): ?int
    {
        $partnerUserId = (int)($data['partner_user_id'] ?? 0);
        $amount = (float)($data['amount'] ?? 0);
        $adId = !empty($data['ad_id']) ? (int)$data['ad_id'] : null;
        $eventId = !empty($data['event_id']) ? (int)$data['event_id'] : null;

        if ($partnerUserId <= 0 || $amount == 0.0) {
            return null;
        }

        if ($adId) {
            $existing = $this->findByAdId($adId);
            if ($existing) {
                return (int)$existing['id'];
            }
        }

        $stmt = $this->db->prepare(
            "INSERT INTO partner_earnings
             (partner_user_id, company_id, ad_id, event_id, amount, currency, description, created_by_admin_id, created_at)
             VALUES
             (:partner_user_id, :company_id, :ad_id, :event_id, :amount, :currency, :description, :created_by_admin_id, NOW())"
        );

        try {
            $ok = $stmt->execute([
                ':partner_user_id' => $partnerUserId,
                ':company_id' => !empty($data['company_id']) ? (int)$data['company_id'] : null,
                ':ad_id' => $adId,
                ':event_id' => $eventId,
                ':amount' => $amount,
                ':currency' => $data['currency'] ?? 'KZT',
                ':description' => trim((string)($data['description'] ?? '')) ?: null,
                ':created_by_admin_id' => !empty($data['created_by_admin_id']) ? (int)$data['created_by_admin_id'] : null,
            ]);
        } catch (PDOException $e) {
            // UNIQUE ad_id — повторное начисление
            if ($adId && $this->findByAdId($adId)) {
                return (int)$this->findByAdId($adId)['id'];
            }
            return null;
        }

        return $ok ? (int)$this->db->lastInsertId() : null;
    }

    public function findByEventId(int $eventId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM partner_earnings WHERE event_id = ?');
        $stmt->execute([$eventId]);
        return $stmt->fetch() ?: null;
    }

    public function findByAdId(int $adId)
    {
        if ($adId <= 0) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT * FROM partner_earnings WHERE ad_id = :ad_id LIMIT 1');
        $stmt->execute([':ad_id' => $adId]);
        return $stmt->fetch() ?: null;
    }

    public function getByPartner(int $partnerUserId, int $limit = 100): array
    {
        $stmt = $this->db->prepare(
            "SELECT e.*, c.company_name
             FROM partner_earnings e
             LEFT JOIN partner_companies c ON c.id = e.company_id
             WHERE e.partner_user_id = :uid
             ORDER BY e.created_at DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':uid', $partnerUserId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Все начисления партнёра с пользователем, за которого начислено
     * (организатор мероприятия, рекламодатель по email, иначе — по email контакта компании).
     */
    public function getByPartnerWithPeople(int $partnerUserId): array
    {
        $stmt = $this->db->prepare(
            "SELECT e.*,
                    c.company_name,
                    a.advertiser_name AS ad_advertiser_name,
                    u.id AS person_id,
                    u.full_name AS person_name,
                    u.age AS person_age,
                    u.email AS person_email,
                    (SELECT photo FROM user_photos
                      WHERE user_id = u.id AND photo IS NOT NULL AND TRIM(photo) <> ''
                      ORDER BY created_at ASC LIMIT 1) AS person_photo
             FROM partner_earnings e
             LEFT JOIN partner_companies c ON c.id = e.company_id
             LEFT JOIN ads a ON a.id = e.ad_id
             LEFT JOIN events ev ON ev.id = e.event_id
             LEFT JOIN users u ON u.id = COALESCE(ev.user_id, (
                    SELECT u2.id FROM users u2
                    WHERE u2.deleted_at IS NULL
                      AND LOWER(TRIM(u2.email)) = LOWER(TRIM(COALESCE(NULLIF(TRIM(a.advertiser_email), ''), c.contact_email)))
                    ORDER BY u2.id ASC LIMIT 1
             ))
             WHERE e.partner_user_id = :uid
             ORDER BY e.created_at DESC"
        );
        $stmt->execute([':uid' => $partnerUserId]);
        return $stmt->fetchAll() ?: [];
    }

    /** @param string|null $before учитывать только начисленное раньше этой даты */
    public function sumByPartner(int $partnerUserId, ?string $before = null): float
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(SUM(amount), 0) FROM partner_earnings WHERE partner_user_id = :uid'
            . ($before !== null ? ' AND created_at < :before' : '')
        );
        $stmt->execute([':uid' => $partnerUserId] + ($before !== null ? [':before' => $before] : []));
        return (float)$stmt->fetchColumn();
    }
}
