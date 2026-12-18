<?php

/**
 * Гарантирует наличие таблиц/колонок партнёрской программы.
 * Безопасно вызывать повторно (idempotent).
 */

class PartnerSchema
{
    private static $ready = false;

    public static function ensure(): void
    {
        if (self::$ready) {
            return;
        }

        try {
            $db = Database::getInstance()->getConnection();

            if (!self::tableExists($db, 'partner_companies')) {
                $db->exec("
                    CREATE TABLE partner_companies (
                        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        partner_user_id INT UNSIGNED NOT NULL,
                        company_name VARCHAR(255) NOT NULL,
                        contact_name VARCHAR(255) NULL,
                        contact_email VARCHAR(255) NULL,
                        contact_phone VARCHAR(64) NULL,
                        website VARCHAR(255) NULL,
                        description TEXT NULL,
                        status ENUM('pending','approved','rejected','active') NOT NULL DEFAULT 'pending',
                        bind_key VARCHAR(255) NOT NULL,
                        admin_note TEXT NULL,
                        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                        updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
                        UNIQUE KEY uk_partner_companies_bind_key (bind_key),
                        KEY idx_partner_companies_partner (partner_user_id),
                        KEY idx_partner_companies_status (status)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ");
            }

            if (!self::tableExists($db, 'partner_earnings')) {
                $db->exec("
                    CREATE TABLE partner_earnings (
                        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        partner_user_id INT UNSIGNED NOT NULL,
                        company_id INT UNSIGNED NULL,
                        ad_id INT UNSIGNED NULL,
                        amount DECIMAL(12,2) NOT NULL,
                        currency VARCHAR(3) NOT NULL DEFAULT 'KZT',
                        description VARCHAR(500) NULL,
                        created_by_admin_id INT UNSIGNED NULL,
                        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                        UNIQUE KEY uk_partner_earnings_ad_id (ad_id),
                        KEY idx_partner_earnings_partner (partner_user_id),
                        KEY idx_partner_earnings_company (company_id)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ");
            } elseif (!self::columnExists($db, 'partner_earnings', 'ad_id')) {
                $db->exec("ALTER TABLE partner_earnings ADD COLUMN ad_id INT UNSIGNED NULL DEFAULT NULL AFTER company_id");
                try {
                    $db->exec("ALTER TABLE partner_earnings ADD UNIQUE INDEX uk_partner_earnings_ad_id (ad_id)");
                } catch (Throwable $e) {
                    // индекс уже есть
                }
            }

            // Начисление за мероприятие: не больше одного на мероприятие
            if (!self::columnExists($db, 'partner_earnings', 'event_id')) {
                $db->exec("ALTER TABLE partner_earnings
                    ADD COLUMN event_id INT UNSIGNED NULL DEFAULT NULL AFTER ad_id,
                    ADD UNIQUE KEY uk_partner_earnings_event_id (event_id)");
            }

            if (!self::tableExists($db, 'partner_payouts')) {
                $db->exec("
                    CREATE TABLE partner_payouts (
                        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        partner_user_id INT UNSIGNED NOT NULL,
                        amount DECIMAL(12,2) NOT NULL,
                        currency VARCHAR(3) NOT NULL DEFAULT 'KZT',
                        payment_details TEXT NOT NULL,
                        status ENUM('pending','approved','paid','rejected') NOT NULL DEFAULT 'pending',
                        admin_note TEXT NULL,
                        processed_by_admin_id INT UNSIGNED NULL,
                        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                        processed_at DATETIME NULL,
                        KEY idx_partner_payouts_partner (partner_user_id),
                        KEY idx_partner_payouts_status (status)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ");
            }

            if (!self::tableExists($db, 'partner_cards')) {
                $db->exec("
                    CREATE TABLE IF NOT EXISTS partner_cards (
                        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        user_id INT UNSIGNED NOT NULL,
                        label VARCHAR(60) NULL,
                        recipient_name VARCHAR(120) NOT NULL,
                        iban CHAR(20) NOT NULL,
                        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                        UNIQUE KEY uk_partner_cards_user_iban (user_id, iban)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ");
            }

            if (!self::tableExists($db, 'partner_bank_cards')) {
                $db->exec("
                    CREATE TABLE IF NOT EXISTS partner_bank_cards (
                        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                        user_id INT UNSIGNED NOT NULL,
                        order_number VARCHAR(32) NOT NULL,
                        order_id VARCHAR(64) NULL,
                        status ENUM('pending','active','failed') NOT NULL DEFAULT 'pending',
                        binding_id VARCHAR(255) NULL,
                        masked_pan VARCHAR(24) NULL,
                        expiry CHAR(6) NULL,
                        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                        UNIQUE KEY uk_partner_bank_cards_order (order_id),
                        UNIQUE KEY uk_partner_bank_cards_binding (binding_id(191)),
                        KEY idx_partner_bank_cards_user (user_id, status)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ");
            }

            if (!self::columnExists($db, 'partner_payouts', 'bank_reference')) {
                $db->exec("ALTER TABLE partner_payouts ADD COLUMN bank_reference VARCHAR(64) NULL DEFAULT NULL AFTER admin_note");
            }

            if (!self::columnExists($db, 'users', 'referred_by_partner_user_id')) {
                $db->exec("ALTER TABLE users ADD COLUMN referred_by_partner_user_id INT UNSIGNED NULL DEFAULT NULL");
                try {
                    $db->exec("ALTER TABLE users ADD INDEX idx_users_referred_by (referred_by_partner_user_id)");
                } catch (Throwable $e) {
                }
            }

            if (!self::columnExists($db, 'users', 'is_partner')) {
                $db->exec("ALTER TABLE users ADD COLUMN is_partner TINYINT(1) NOT NULL DEFAULT 0");
            }

            if (!self::columnExists($db, 'ads', 'paid_amount')) {
                $db->exec("ALTER TABLE ads ADD COLUMN paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0");
            }

            // Реклама: статус «одобрена, ожидает оплаты» и ключ ссылки на оплату для рекламодателей без аккаунта
            $adStatus = $db->query("SHOW COLUMNS FROM ads LIKE 'status'")->fetch(PDO::FETCH_ASSOC);
            $adStatusType = (string)($adStatus['Type'] ?? '');
            if (stripos($adStatusType, 'enum(') === 0 && strpos($adStatusType, "'approved'") === false) {
                $db->exec('ALTER TABLE ads MODIFY status ' . substr($adStatusType, 0, -1) . ",'approved') DEFAULT 'pending'");
            }
            // Мероприятия: 'approved' значит «опубликовано», поэтому ожидание оплаты — отдельный статус
            $eventStatus = $db->query("SHOW COLUMNS FROM events LIKE 'status'")->fetch(PDO::FETCH_ASSOC);
            $eventStatusType = (string)($eventStatus['Type'] ?? '');
            if (stripos($eventStatusType, 'enum(') === 0 && strpos($eventStatusType, "'awaiting_payment'") === false) {
                $db->exec('ALTER TABLE events MODIFY status ' . substr($eventStatusType, 0, -1) . ",'awaiting_payment') DEFAULT 'pending'");
            }
            if (!self::columnExists($db, 'ads', 'pay_token')) {
                $db->exec("ALTER TABLE ads ADD COLUMN pay_token VARCHAR(64) NULL DEFAULT NULL");
            }

            // Реклама: счётчик отказов модератора и пауза на подачу новых заявок
            if (!self::tableExists($db, 'ad_rejection_limits')) {
                $db->exec("
                    CREATE TABLE IF NOT EXISTS ad_rejection_limits (
                        email VARCHAR(191) NOT NULL PRIMARY KEY,
                        rejections INT UNSIGNED NOT NULL DEFAULT 0,
                        blocked_until DATETIME NULL DEFAULT NULL
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ");
            }

            // Мероприятия: то же самое, но по аккаунту организатора
            if (!self::tableExists($db, 'event_rejection_limits')) {
                $db->exec("
                    CREATE TABLE IF NOT EXISTS event_rejection_limits (
                        user_id INT UNSIGNED NOT NULL PRIMARY KEY,
                        rejections INT UNSIGNED NOT NULL DEFAULT 0,
                        blocked_until DATETIME NULL DEFAULT NULL
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ");
            }

            if (!self::columnExists($db, 'users', 'is_house_wallet')) {
                $db->exec("ALTER TABLE users ADD COLUMN is_house_wallet TINYINT(1) NOT NULL DEFAULT 0");
            }

            if (!self::columnExists($db, 'users', 'partner_reclaimed_at')) {
                $db->exec("ALTER TABLE users ADD COLUMN partner_reclaimed_at DATETIME NULL DEFAULT NULL");
            }

            if (!self::columnExists($db, 'users', 'earnings_redirect_user_id')) {
                $db->exec("ALTER TABLE users ADD COLUMN earnings_redirect_user_id INT UNSIGNED NULL DEFAULT NULL");
                try {
                    $db->exec("ALTER TABLE users ADD INDEX idx_users_earnings_redirect (earnings_redirect_user_id)");
                } catch (Throwable $e) {
                }
            }

            self::$ready = true;
        } catch (Throwable $e) {
            error_log('PartnerSchema::ensure failed: ' . $e->getMessage());
            // не кэшируем ready — попробуем снова в следующем запросе
            throw $e;
        }
    }

    private static function tableExists(PDO $db, string $table): bool
    {
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
        $stmt = $db->query('SHOW TABLES LIKE ' . $db->quote($table));
        return (bool)$stmt->fetchColumn();
    }

    private static function columnExists(PDO $db, string $table, string $column): bool
    {
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
        $column = preg_replace('/[^a-zA-Z0-9_]/', '', $column);
        $stmt = $db->query("SHOW COLUMNS FROM `{$table}` LIKE " . $db->quote($column));
        return (bool)$stmt->fetch();
    }
}
