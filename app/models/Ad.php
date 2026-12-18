<?php
/**
 * МОДЕЛЬ РЕКЛАМЫ
 *
 * Работает с таблицей ads - хранит рекламные баннеры
 */

class Ad {
    /** После стольких отказов подряд подача новой рекламы закрывается на паузу */
    const REJECTIONS_BEFORE_BLOCK = 3;
    const REJECTION_BLOCK_HOURS = 12;

    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Создает рекламный баннер
     */
    public function create($data) {
        $sql = "INSERT INTO ads
                (advertiser_name, advertiser_email, country, city, image_path, video_path,
                 start_date, end_date, click_url, paid_amount, created_at)
                VALUES
                (:advertiser_name, :advertiser_email, :country, :city, :image_path, :video_path,
                 :start_date, :end_date, :click_url, :paid_amount, NOW())";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':advertiser_name' => $data['advertiser_name'],
            ':advertiser_email' => $data['advertiser_email'],
            ':country' => $data['country'],
            ':city' => $data['city'],
            ':image_path' => $data['image_path'] ?? null,
            ':video_path' => $data['video_path'] ?? null,
            ':start_date' => $data['start_date'],
            ':end_date' => $data['end_date'],
            ':click_url' => $data['click_url'],
            ':paid_amount' => (float)($data['paid_amount'] ?? 0),
        ]);
    }

    /**
     * Возвращает ID последней созданной рекламы
     */
    public function getLastInsertId()
    {
        return (int)$this->db->lastInsertId();
    }

    /**
     * Получает активную рекламу для страны
     */
    public function getActiveByCountry($country) {
        $sql = "SELECT * FROM ads
                WHERE country = :country
                AND status = 'active'
                AND start_date <= NOW()
                AND end_date >= NOW()
                ORDER BY created_at DESC
                LIMIT 5";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':country' => $country]);
        return $stmt->fetchAll();
    }

    /**
     * Получает активную рекламу для страны и города пользователя, затем рекламы только для страны, затем общие рекламы
     */
    public function getActiveForUser($country = null, $city = null, $limit = 10) {
        if ($country && $city) {
            // Сначала получаем рекламы для города пользователя
            $sql = "SELECT * FROM ads
                    WHERE status = 'active'
                    AND start_date <= NOW()
                    AND end_date >= NOW()
                    AND country = :country
                    AND city = :city
                    ORDER BY created_at DESC";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':country', $country, PDO::PARAM_STR);
            $stmt->bindValue(':city', $city, PDO::PARAM_STR);
            $stmt->execute();
            $cityAds = $stmt->fetchAll();

            // Если рекламы для города есть, но меньше лимита, добавляем рекламы для страны (без города)
            if (count($cityAds) < $limit) {
                $remainingLimit = $limit - count($cityAds);

                $sql = "SELECT * FROM ads
                        WHERE status = 'active'
                        AND start_date <= NOW()
                        AND end_date >= NOW()
                        AND country = :country
                        AND (city IS NULL OR city = '' OR city = 'ВСЕ ГОРОДА')
                        AND id NOT IN (" . implode(',', array_column($cityAds, 'id') ?: [0]) . ")
                        ORDER BY created_at DESC
                        LIMIT :limit";

                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(':country', $country, PDO::PARAM_STR);
                $stmt->bindValue(':limit', $remainingLimit, PDO::PARAM_INT);
                $stmt->execute();
                $countryAds = $stmt->fetchAll();

                // Объединяем результаты: сначала рекламы для города, затем для страны
                $combinedAds = array_merge($cityAds, $countryAds);

                // Если все еще меньше лимита, добавляем общие рекламы
                if (count($combinedAds) < $limit) {
                    $remainingLimit = $limit - count($combinedAds);

                    $sql = "SELECT * FROM ads
                            WHERE status = 'active'
                            AND start_date <= NOW()
                            AND end_date >= NOW()
                            AND (country IS NULL OR country = '')
                            AND id NOT IN (" . implode(',', array_column($combinedAds, 'id') ?: [0]) . ")
                            ORDER BY created_at DESC
                            LIMIT :limit";

                    $stmt = $this->db->prepare($sql);
                    $stmt->bindValue(':limit', $remainingLimit, PDO::PARAM_INT);
                    $stmt->execute();
                    $generalAds = $stmt->fetchAll();

                    // Объединяем все результаты
                    return array_merge($combinedAds, $generalAds);
                } else {
                    return $combinedAds;
                }
            } else {
                // Если рекламы для города достаточно, возвращаем только их (с лимитом)
                return array_slice($cityAds, 0, $limit);
            }
        } elseif ($country) {
            // Если город не указан, но страна есть - получаем рекламы для страны
            $sql = "SELECT * FROM ads
                    WHERE status = 'active'
                    AND start_date <= NOW()
                    AND end_date >= NOW()
                    AND country = :country
                    ORDER BY created_at DESC";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':country', $country, PDO::PARAM_STR);
            $stmt->execute();
            $countryAds = $stmt->fetchAll();

            // Если рекламы для страны есть, но меньше лимита, добавляем общие рекламы
            if (count($countryAds) < $limit) {
                $remainingLimit = $limit - count($countryAds);

                $sql = "SELECT * FROM ads
                        WHERE status = 'active'
                        AND start_date <= NOW()
                        AND end_date >= NOW()
                        AND (country IS NULL OR country = '')
                        AND id NOT IN (" . implode(',', array_column($countryAds, 'id') ?: [0]) . ")
                        ORDER BY created_at DESC
                        LIMIT :limit";

                $stmt = $this->db->prepare($sql);
                $stmt->bindValue(':limit', $remainingLimit, PDO::PARAM_INT);
                $stmt->execute();
                $generalAds = $stmt->fetchAll();

                // Объединяем результаты: сначала рекламы для страны, затем общие
                return array_merge($countryAds, $generalAds);
            } else {
                // Если рекламы для страны достаточно, возвращаем только их (с лимитом)
                return array_slice($countryAds, 0, $limit);
            }
        } else {
            // Если страна не указана, показываем все активные рекламы
            return $this->getAllActive($limit);
        }
    }

    /**
     * Получает все активные рекламы (для лендинга)
     */
    public function getAllActive($limit = 10) {
        $sql = "SELECT * FROM ads
                WHERE status = 'active'
                AND start_date <= NOW()
                AND end_date >= NOW()
                ORDER BY created_at DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Удаляет просроченную рекламу
     */
    public function deleteExpired() {
        $sql = "UPDATE ads SET status = 'expired' WHERE end_date < NOW()";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute();
    }

    /**
     * Получает все рекламы пользователя по email
     */
    public function getByUserEmail($email) {
        $sql = "SELECT * FROM ads
                WHERE LOWER(advertiser_email) = LOWER(:email)
                ORDER BY created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => trim((string)$email)]);
        return $stmt->fetchAll();
    }

    /**
     * Получает рекламу по ID
     */
    public function findById($id) {
        $sql = "SELECT * FROM ads WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Проверяет, есть ли у пользователя реклама со статусом pending
     */
    public function hasPendingByEmail($email) {
        $sql = "SELECT COUNT(*) as count FROM ads
                WHERE LOWER(advertiser_email) = LOWER(:email)
                AND status = 'pending'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => trim((string)$email)]);
        $result = $stmt->fetch();
        return $result['count'] > 0;
    }

    /**
     * Получает рекламу со статусом pending по email
     */
    public function getPendingByEmail($email) {
        $sql = "SELECT * FROM ads
                WHERE LOWER(advertiser_email) = LOWER(:email)
                AND status = 'pending'
                ORDER BY created_at DESC
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => trim((string)$email)]);
        return $stmt->fetch();
    }

    /**
     * Все записи одной заявки: при выборе нескольких городов создаётся по строке на город
     * с общим баннером, а полная сумма записана только в одной из них.
     */
    public function getApplication(array $ad): array {
        if (empty($ad['image_path'])) {
            return [$ad];
        }
        $stmt = $this->db->prepare("SELECT * FROM ads
                WHERE image_path = :image AND LOWER(advertiser_email) = LOWER(:email)
                ORDER BY id");
        $stmt->execute([':image' => $ad['image_path'], ':email' => $ad['advertiser_email']]);
        return $stmt->fetchAll() ?: [$ad];
    }

    /** Сумма к оплате по всей заявке */
    public static function applicationAmount(array $application): float {
        return (float)array_sum(array_column($application, 'paid_amount'));
    }

    /**
     * Модератор одобряет заявку целиком (все города).
     * Возвращает 'approved' — ждёт оплаты, 'active' — оплата не нужна или уже получена, null — нечего одобрять.
     */
    public function approve($adId): ?string {
        $ad = $this->findById($adId);
        if (!$ad || $ad['status'] !== 'pending') {
            return null;
        }
        $application = $this->getApplication($ad);

        $stmt = $this->db->prepare("UPDATE ads SET status = 'approved', rejection_reason = NULL, pay_token = :token
                WHERE id = :id AND status = 'pending'");
        $token = bin2hex(random_bytes(24));
        $changed = 0;
        foreach ($application as $row) {
            $stmt->execute([':token' => $token, ':id' => $row['id']]);
            $changed += $stmt->rowCount();
        }
        if ($changed === 0) {
            return null;
        }
        $this->db->prepare("UPDATE ad_rejection_limits SET rejections = 0 WHERE email = :email")
            ->execute([':email' => self::normalizeEmail($ad['advertiser_email'])]);

        if (self::applicationAmount($application) <= 0 || PaymentService::findForAds(array_column($application, 'id'), ['paid'])) {
            $this->activateApplication((int)$adId);
            return 'active';
        }
        return 'approved';
    }

    /**
     * Запускает показ одобренной заявки после оплаты и начисляет комиссию партнёру.
     * Заявки, не прошедшие модерацию, не активируются.
     */
    public function activateApplication(int $adId): bool {
        $ad = $this->findById($adId);
        if (!$ad) {
            return false;
        }
        $this->shiftStartToToday($ad);

        $stmt = $this->db->prepare("UPDATE ads SET status = 'active' WHERE id = :id AND status = 'approved'");
        $activated = false;
        foreach ($this->getApplication($ad) as $row) {
            $stmt->execute([':id' => $row['id']]);
            if ($stmt->rowCount() > 0) {
                $activated = true;
                PartnerReferral::creditFromAd($row);
            }
        }
        return $activated;
    }

    /**
     * Если за время модерации и оплаты дата начала прошла, сдвигает период показа на сегодня,
     * сохраняя его длительность, — чтобы не сгорали оплаченные дни.
     */
    public function shiftStartToToday(array $ad): void {
        $stmt = $this->db->prepare("UPDATE ads
                SET end_date = DATE_ADD(end_date, INTERVAL :days DAY), start_date = DATE_ADD(start_date, INTERVAL :days2 DAY)
                WHERE id = :id AND status = 'approved'");
        $today = new DateTime('today');
        foreach ($this->getApplication($ad) as $row) {
            $start = (new DateTime($row['start_date']))->setTime(0, 0);
            if ($start < $today) {
                $days = (int)$start->diff($today)->days;
                $stmt->execute([':days' => $days, ':days2' => $days, ':id' => $row['id']]);
            }
        }
    }

    /**
     * Отклоняет заявку: удаляет все её города, ожидающие модерации, вместе с баннером.
     * Причину отказа рекламодатель получает в уведомлении, в ads она не хранится.
     */
    public function reject($adId): bool {
        $ad = $this->findById($adId);
        if (!$ad) {
            return false;
        }
        $application = $this->getApplication($ad);
        $stmt = $this->db->prepare("DELETE FROM ads WHERE id = :id AND status = 'pending'");
        $deleted = 0;
        foreach ($application as $row) {
            $stmt->execute([':id' => $row['id']]);
            $deleted += $stmt->rowCount();
        }
        if ($deleted >= count($application)) {
            $this->deleteBanner($ad);
        }
        if ($deleted > 0) {
            $this->countRejection($ad['advertiser_email']);
        }
        return $deleted > 0;
    }

    /**
     * Учитывает отказ (заявка на несколько городов — один отказ).
     * На третьем подряд включает паузу и начинает счёт заново.
     */
    private function countRejection($email): void {
        $email = self::normalizeEmail($email);
        $this->db->prepare("INSERT INTO ad_rejection_limits (email, rejections) VALUES (:email, 1)
                ON DUPLICATE KEY UPDATE rejections = rejections + 1")
            ->execute([':email' => $email]);
        $this->db->prepare("UPDATE ad_rejection_limits SET rejections = 0, blocked_until = :until
                WHERE email = :email AND rejections >= :max")
            ->execute([
                ':until' => date('Y-m-d H:i:s', time() + self::REJECTION_BLOCK_HOURS * 3600),
                ':email' => $email,
                ':max' => self::REJECTIONS_BEFORE_BLOCK,
            ]);
    }

    /**
     * Текст о паузе после отказов или null, если рекламу подавать можно
     */
    public function submissionBlockNotice($email): ?string {
        $stmt = $this->db->prepare("SELECT blocked_until FROM ad_rejection_limits WHERE email = :email");
        $stmt->execute([':email' => self::normalizeEmail($email)]);
        $until = strtotime((string)$stmt->fetchColumn());
        if (!$until || $until <= time()) {
            return null;
        }
        return 'Модератор отклонил рекламу ' . self::REJECTIONS_BEFORE_BLOCK . ' раза подряд. Подать новую можно после '
            . date('d.m.Y H:i', $until) . '.';
    }

    private static function normalizeEmail($email): string {
        return strtolower(trim((string)$email));
    }

    /**
     * Удаляет рекламу пользователя (проверяет принадлежность по email)
     */
    public function deleteByUser($adId, $userEmail) {
        // Сначала проверяем, что реклама принадлежит пользователю
        $ad = $this->findById($adId);
        if (
            !$ad ||
            strtolower(trim((string)$ad['advertiser_email'])) !== strtolower(trim((string)$userEmail))
        ) {
            return false;
        }

        return $this->remove($ad);
    }

    /**
     * Неоплаченная заявка удаляется целиком: сумма записана в одной из строк,
     * и без неё остальные города остались бы без оплаты.
     */
    private function remove(array $ad): bool {
        $unpaid = ['pending', 'approved'];
        $application = $this->getApplication($ad);
        $stmt = $this->db->prepare("DELETE FROM ads WHERE id = :id");
        $deleted = 0;
        foreach ($application as $row) {
            $sameUnpaid = in_array($ad['status'], $unpaid, true) && in_array($row['status'], $unpaid, true);
            if ((int)$row['id'] === (int)$ad['id'] || $sameUnpaid) {
                $stmt->execute([':id' => $row['id']]);
                $deleted += $stmt->rowCount();
            }
        }

        // Баннер общий для всех городов — удаляем файл вместе с последней записью
        if ($deleted >= count($application)) {
            $this->deleteBanner($ad);
        }
        return $deleted > 0;
    }

    private function deleteBanner(array $ad): void {
        if (empty($ad['image_path'])) {
            return;
        }
        $imagePath = __DIR__ . '/../../uploads/ads/' . $ad['image_path'];
        if (file_exists($imagePath)) {
            @unlink($imagePath);
        }
    }

    /**
     * Удаляет рекламу по ID (для менеджера/администратора)
     */
    public function delete($adId) {
        $ad = $this->findById($adId);
        return $ad ? $this->remove($ad) : false;
    }
}
