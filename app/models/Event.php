<?php
/**
 * МОДЕЛЬ МЕРОПРИЯТИЙ
 *
 * Работает с таблицей events - хранит информацию о мероприятиях
 */

class Event {
    private $db;
    private $rejectionLimit;
    private static $currencyColumnReady = false;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->rejectionLimit = new RejectionLimit($this->db, 'event_rejection_limits', 'user_id');
        $this->ensureCurrencyColumn();
        DemoEvents::ensureSchema($this->db);
    }

    /**
     * Колонка валюты цены и заполнение старых объявлений по стране адреса.
     */
    public function ensureCurrencyColumn(): void
    {
        if (self::$currencyColumnReady) {
            return;
        }

        try {
            $check = $this->db->query("SHOW COLUMNS FROM events LIKE 'currency_code'");
            if ($check && $check->rowCount() === 0) {
                $this->db->exec("ALTER TABLE events ADD COLUMN currency_code CHAR(3) NULL DEFAULT NULL AFTER price");
            }
            $this->backfillCurrencyCodes();
            self::$currencyColumnReady = true;
        } catch (Exception $e) {
            error_log('Event::ensureCurrencyColumn error: ' . $e->getMessage());
        }
    }

    private function backfillCurrencyCodes(): void
    {
        $stmt = $this->db->query("SELECT id, location FROM events WHERE currency_code IS NULL OR currency_code = ''");
        $rows = $stmt ? $stmt->fetchAll() : [];
        if (!$rows) {
            return;
        }

        $update = $this->db->prepare(
            "UPDATE events SET currency_code = :code WHERE id = :id AND (currency_code IS NULL OR currency_code = '')"
        );
        foreach ($rows as $row) {
            $update->execute([
                ':code' => Helper::currencyFromLocation($row['location'] ?? ''),
                ':id' => $row['id'],
            ]);
        }
    }

    private function currencyCodeFromData(array $data): string
    {
        return Helper::resolveEventCurrency($data['currency_code'] ?? null, $data['location'] ?? '');
    }

    /**
     * Создает новое мероприятие
     */
    public function create($data) {
        $sql = "INSERT INTO events
                (user_id, title, description, event_date, location, latitude, longitude, price, currency_code, photo, status, created_at)
                VALUES
                (:user_id, :title, :description, :event_date, :location, :latitude, :longitude, :price, :currency_code, :photo, :status, NOW())";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':user_id' => $data['user_id'],
            ':title' => $data['title'],
            ':description' => $data['description'],
            ':event_date' => $data['event_date'],
            ':location' => $data['location'],
            ':latitude' => $data['latitude'],
            ':longitude' => $data['longitude'],
            ':price' => (isset($data['price']) && $data['price'] !== '' && is_numeric($data['price'])) ? (float)$data['price'] : 0,
            ':currency_code' => $this->currencyCodeFromData($data),
            ':photo' => $data['photo'] ?? null,
            ':status' => $data['status'] ?? 'pending'
        ]);
    }

    /**
     * Получает мероприятия в радиусе 50км (только одобренные)
     */
    public function getInRadius($lat, $lon, $radius = 50) {
        // Используем разные имена параметров для каждого использования
        $sql = "SELECT e.*, u.email, u.gender,
                (6371 * acos(cos(radians(:lat1)) * cos(radians(e.latitude)) *
                cos(radians(e.longitude) - radians(:lon1)) +
                sin(radians(:lat2)) * sin(radians(e.latitude)))) AS distance
                FROM events e
                JOIN users u ON e.user_id = u.id
                WHERE e.event_date >= NOW()
                AND e.status = 'approved'
                AND e.is_demo = 0
                AND e.latitude IS NOT NULL
                AND e.longitude IS NOT NULL
                HAVING distance <= :radius
                ORDER BY distance, e.event_date";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':lat1' => $lat,
            ':lat2' => $lat,
            ':lon1' => $lon,
            ':radius' => $radius
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Получает мероприятие по ID
     */
    public function getById($id) {
        $sql = "SELECT e.*, u.email, u.gender
                FROM events e
                JOIN users u ON e.user_id = u.id
                WHERE e.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Получает мероприятие по ID (алиас для совместимости)
     */
    public function findById($id) {
        return $this->getById($id);
    }

    /**
     * Получает текущее мероприятие пользователя (ожидает модерации, оплаты или опубликовано)
     */
    public function getByUserId($userId) {
        $sql = "SELECT * FROM events
                WHERE user_id = :user_id
                AND event_date >= NOW()
                AND status IN ('pending', 'awaiting_payment', 'approved')
                ORDER BY CASE status WHEN 'approved' THEN 0 WHEN 'awaiting_payment' THEN 1 ELSE 2 END,
                         created_at DESC
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetch();
    }

    /**
     * Получает все мероприятия ожидающие модерации
     */
    public function getPending() {
        $sql = "SELECT e.*, u.email as user_email
                FROM events e
                LEFT JOIN users u ON e.user_id = u.id
                WHERE e.status = 'pending'
                ORDER BY e.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Стоимость размещения (₸); 0 — публикация бесплатная */
    public static function publishPrice(): int {
        if (!defined('EVENT_PUBLISH_PAYMENT_ENABLED') || !EVENT_PUBLISH_PAYMENT_ENABLED) {
            return 0;
        }
        return defined('EVENT_PUBLISH_PRICE_KZT') ? (int)EVENT_PUBLISH_PRICE_KZT : 500;
    }

    /**
     * Модератор одобряет мероприятие.
     * Возвращает 'awaiting_payment' — ждёт оплаты, 'approved' — опубликовано (бесплатно или уже оплачено),
     * null — нечего одобрять.
     */
    public function approve($eventId, $moderatorId): ?string {
        $event = $this->getById($eventId);
        if (!$event) {
            return null;
        }
        $status = self::publishPrice() > 0 && !PaymentService::findForEvent((int)$eventId, ['paid'])
            ? 'awaiting_payment'
            : 'approved';
        $stmt = $this->db->prepare("UPDATE events
                SET status = :status,
                    moderated_by = :moderator_id,
                    moderated_at = NOW(),
                    rejection_reason = NULL
                WHERE id = :event_id AND status = 'pending'");
        $stmt->execute([
            ':status' => $status,
            ':event_id' => $eventId,
            ':moderator_id' => $moderatorId
        ]);
        if ($stmt->rowCount() === 0) {
            return null;
        }
        $this->rejectionLimit->reset((int)$event['user_id']);
        return $status;
    }

    /** Публикует одобренное мероприятие после оплаты. false — если оно не ждало оплаты. */
    public function publishPaid(int $eventId): bool {
        $stmt = $this->db->prepare("UPDATE events SET status = 'approved' WHERE id = :id AND status = 'awaiting_payment'");
        $stmt->execute([':id' => $eventId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Статусы для организатора: [['class' => суффикс event-status-*, 'text' => подпись], ...].
     * Мероприятие, опубликованное бесплатно, подписи об оплате не получает.
     */
    public static function ownerBadges(array $event, bool $isPaid): array {
        $badges = [];
        if ($isPaid) {
            $badges[] = ['class' => 'approved', 'text' => 'Оплачено'];
        } elseif ($event['status'] === 'awaiting_payment') {
            $badges[] = ['class' => 'approved', 'text' => 'Одобрено'];
            $badges[] = ['class' => 'rejected', 'text' => 'Не оплачено'];
        }
        if ($event['status'] === 'approved') {
            $badges[] = ['class' => 'approved', 'text' => 'Опубликовано'];
        } elseif ($event['status'] === 'pending') {
            $badges[] = ['class' => 'pending', 'text' => 'На модерации'];
        } elseif ($event['status'] === 'rejected') {
            $badges[] = ['class' => 'rejected', 'text' => 'Отклонено'];
        }
        if (strtotime($event['event_date']) < time()) {
            $badges[] = ['class' => 'past', 'text' => 'Прошло'];
        }
        return $badges;
    }

    /** Чат открыт только у опубликованного мероприятия (после оплаты, если она нужна) */
    public static function isChatOpen(array $event): bool {
        return $event['status'] === 'approved';
    }

    /** Править можно до решения модератора; одобренное мероприятие больше не меняется */
    public static function isEditable(array $event): bool {
        return in_array($event['status'], ['pending', 'rejected'], true);
    }

    /** Можно ли оплатить: одобрено модератором и ещё не прошло */
    public static function isPayable(array $event): bool {
        return $event['status'] === 'awaiting_payment' && strtotime($event['event_date']) > time();
    }

    /**
     * Отклоняет мероприятие: удаляет его вместе с баннером и учитывает отказ.
     * Причину организатор получает в уведомлении, в events она не хранится.
     */
    public function reject($eventId): bool {
        $event = $this->getById($eventId);
        if (!$event) {
            return false;
        }
        $stmt = $this->db->prepare("DELETE FROM events WHERE id = :id AND status = 'pending'");
        $stmt->execute([':id' => $eventId]);
        if ($stmt->rowCount() === 0) {
            return false;
        }

        if (!empty($event['photo'])) {
            $photoPath = __DIR__ . '/../../uploads/photos/' . $event['photo'];
            if (is_file($photoPath)) {
                @unlink($photoPath);
            }
        }
        $this->rejectionLimit->add((int)$event['user_id']);
        return true;
    }

    /**
     * Текст о паузе после отказов или null, если мероприятие подавать можно
     */
    public function submissionBlockNotice($userId): ?string {
        $until = $this->rejectionLimit->blockedUntil((int)$userId);
        return $until
            ? 'Модератор отклонил мероприятие ' . RejectionLimit::MAX_REJECTIONS . " раза подряд. Подать новое можно после {$until}."
            : null;
    }

    /**
     * Получает мероприятия пользователя со статусами
     */
    public function getByUserIdWithStatus($userId) {
        $sql = "SELECT * FROM events WHERE user_id = :user_id ORDER BY created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Получает все мероприятия пользователя (алиас для совместимости)
     */
    public function getAllByUserId($userId) {
        return $this->getByUserIdWithStatus($userId);
    }

    /**
     * Обновляет мероприятие
     */
    public function update($id, $userId, $data) {
        // Если photo передан (даже если null), обновляем его
        if (isset($data['photo'])) {
            $sql = "UPDATE events
                    SET title = :title,
                        description = :description,
                        event_date = :event_date,
                        location = :location,
                        latitude = :latitude,
                        longitude = :longitude,
                        price = :price,
                        currency_code = :currency_code,
                        photo = :photo,
                        status = 'pending'
                    WHERE id = :id AND user_id = :user_id";

            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                ':id' => $id,
                ':user_id' => $userId,
                ':title' => $data['title'],
                ':description' => $data['description'],
                ':event_date' => $data['event_date'],
                ':location' => $data['location'],
                ':latitude' => $data['latitude'],
                ':longitude' => $data['longitude'],
                ':price' => (isset($data['price']) && $data['price'] !== '' && is_numeric($data['price'])) ? (float)$data['price'] : 0,
                ':currency_code' => $this->currencyCodeFromData($data),
                ':photo' => $data['photo']
            ]);
        } else {
            // Если photo не передан, не обновляем его
            $sql = "UPDATE events
                    SET title = :title,
                        description = :description,
                        event_date = :event_date,
                        location = :location,
                        latitude = :latitude,
                        longitude = :longitude,
                        price = :price,
                        currency_code = :currency_code,
                        status = 'pending'
                    WHERE id = :id AND user_id = :user_id";

            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                ':id' => $id,
                ':user_id' => $userId,
                ':title' => $data['title'],
                ':description' => $data['description'],
                ':event_date' => $data['event_date'],
                ':location' => $data['location'],
                ':latitude' => $data['latitude'],
                ':longitude' => $data['longitude'],
                ':price' => (isset($data['price']) && $data['price'] !== '' && is_numeric($data['price'])) ? (float)$data['price'] : 0,
                ':currency_code' => $this->currencyCodeFromData($data)
            ]);
        }
    }

    /**
     * Удаляет мероприятие
     */
    public function delete($id, $userId) {
        $sql = "DELETE FROM events WHERE id = :id AND user_id = :user_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id' => $id,
            ':user_id' => $userId
        ]);
    }

    /**
     * Обновляет дату мероприятия (для менеджера)
     */
    public function updateDate($id, $newDate) {
        $sql = "UPDATE events SET event_date = :event_date WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id' => $id,
            ':event_date' => $newDate
        ]);
    }

    /**
     * Обновляет фотографию мероприятия без изменения статуса модерации
     */
    public function updatePhoto($id, $photo) {
        $sql = "UPDATE events SET photo = :photo WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id' => $id,
            ':photo' => $photo
        ]);
    }

    /**
     * Получает все активные мероприятия (без фильтрации по геолокации)
     * Используется для неавторизованных пользователей и пользователей без геолокации
     */
    public function getAllActive() {
        $sql = "SELECT e.*, u.email, u.gender,
                CASE 
                    WHEN e.latitude IS NOT NULL AND e.longitude IS NOT NULL THEN 0
                    ELSE NULL
                END AS distance
                FROM events e
                JOIN users u ON e.user_id = u.id
                WHERE e.event_date >= NOW()
                AND e.status = 'approved'
                AND e.is_demo = 0
                ORDER BY e.event_date";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Удаляет просроченные мероприятия (автоматически)
     * Не удаляет pending — они должны пройти модерацию
     */
    public function deleteExpired() {
        $sql = "DELETE FROM events WHERE event_date < NOW() AND status IN ('approved', 'rejected', 'awaiting_payment') AND is_demo = 0";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute();
    }

    /**
     * Получает общее количество активных мероприятий
     */
    public function getActiveCount() {
        $sql = "SELECT COUNT(*) as total FROM events 
                WHERE event_date >= NOW() AND status = 'approved' AND is_demo = 0";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        return (int)($result['total'] ?? 0);
    }

    /**
     * Получает общее количество всех мероприятий (включая прошедшие)
     */
    public function getTotalCount() {
        $sql = "SELECT COUNT(*) as total FROM events WHERE status = 'approved' AND is_demo = 0";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        return (int)($result['total'] ?? 0);
    }

    /**
     * Получает мероприятия по списку ID
     */
    public function getByIds($ids) {
        if (empty($ids)) {
            return [];
        }
        
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT e.*, u.email, u.gender,
                CASE 
                    WHEN e.latitude IS NOT NULL AND e.longitude IS NOT NULL THEN 0
                    ELSE NULL
                END AS distance
                FROM events e
                JOIN users u ON e.user_id = u.id
                WHERE e.id IN ($placeholders)
                ORDER BY e.event_date DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($ids);
        return $stmt->fetchAll();
    }
}

