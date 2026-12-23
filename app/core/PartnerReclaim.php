<?php

/**
 * Заброшенные кошельки партнёров.
 *
 * Не заходил 6 месяцев — невыведенный остаток, начисленный после публикации правила, обнуляется (запись уходит на рабочий кошелёк Aru,
 * деньги в банке не двигаются). Ссылка и приглашённые остаются за партнёром, начисления идут дальше,
 * и через 6 месяцев после обнуления всё повторяется, пока он не зайдёт.
 * Уже поданные заявки на выплату не трогаем.
 *
 * Приглашённые переходят на рабочий кошелёк только при окончательном удалении аккаунта.
 */

class PartnerReclaim
{
    public const INACTIVE_MONTHS = 6;
    /** Начисленное раньше этой даты (публикация правила в условиях) не обнуляется. */
    public const RULE_PUBLISHED_AT = '2026-12-24';
    /** С этой даты сайт записывает last_activity_at. До неё о заходах ничего не известно. */
    private const ACTIVITY_TRACKED_SINCE = '2026-08-18';
    public const HOUSE_EMAIL = 'house-wallet@aru.asia';

    public static function runIfDue(): void
    {
        $lock = sys_get_temp_dir() . '/aru-partner-reclaim-' . md5((string)DB_NAME);
        $last = @filemtime($lock);
        if ($last && (time() - $last) < 86400) {
            return;
        }

        $handle = @fopen($lock, 'c');
        if (!$handle || !flock($handle, LOCK_EX | LOCK_NB)) {
            if ($handle) {
                fclose($handle);
            }
            return;
        }

        try {
            self::reclaimDormant();
            @touch($lock);
        } catch (Throwable $e) {
            error_log('PartnerReclaim failed: ' . $e->getMessage());
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public static function houseUserId(): int
    {
        PartnerSchema::ensure();
        $db = Database::getInstance()->getConnection();

        $stmt = $db->query(
            'SELECT id FROM users WHERE is_house_wallet = 1 AND deleted_at IS NULL ORDER BY id ASC LIMIT 1'
        );
        $id = (int)$stmt->fetchColumn();
        if ($id > 0) {
            return $id;
        }

        $userModel = new User();
        $existing = $userModel->findByEmail(self::HOUSE_EMAIL);
        if ($existing) {
            $db->prepare(
                'UPDATE users
                 SET is_house_wallet = 1, is_partner = 1, full_name = :name,
                     profile_blocked = 1, updated_at = NOW()
                 WHERE id = :id'
            )->execute([
                ':name' => 'Рабочий кошелёк Aru',
                ':id' => (int)$existing['id'],
            ]);
            return (int)$existing['id'];
        }

        $userModel->create(
            self::HOUSE_EMAIL,
            bin2hex(random_bytes(24)),
            bin2hex(random_bytes(16)),
            '127.0.0.1',
            null
        );
        $created = $userModel->findByEmail(self::HOUSE_EMAIL);
        if (!$created) {
            throw new RuntimeException('Не удалось создать рабочий кошелёк');
        }

        $db->prepare(
            'UPDATE users
             SET full_name = :name, is_partner = 1, is_house_wallet = 1,
                 email_verified = 0, profile_blocked = 1, updated_at = NOW()
             WHERE id = :id'
        )->execute([
            ':name' => 'Рабочий кошелёк Aru',
            ':id' => (int)$created['id'],
        ]);

        return (int)$created['id'];
    }

    /** SQL: когда пользователь (алиас u) последний раз был на сайте. */
    public static function lastSeenSql(): string
    {
        return "COALESCE(u.last_activity_at, GREATEST(u.created_at, '" . self::ACTIVITY_TRACKED_SINCE . "'))";
    }

    /** SQL-условие: аккаунт (алиас u) заброшен — давно не заходил или удалился сам. */
    public static function abandonedSql(): string
    {
        return '(COALESCE(u.is_house_wallet, 0) = 0 AND (u.deleted_at IS NOT NULL OR '
            . self::lastSeenSql() . ' < DATE_SUB(NOW(), INTERVAL ' . (int)self::INACTIVE_MONTHS . ' MONTH)))';
    }

    /** SQL: дата ближайшего обнуления кошелька. */
    public static function nextResetSql(): string
    {
        $seen = self::lastSeenSql();
        return "DATE_ADD(GREATEST({$seen}, COALESCE(u.partner_reclaimed_at, {$seen})), INTERVAL "
            . (int)self::INACTIVE_MONTHS . ' MONTH)';
    }

    public static function isAbandoned(int $userId): bool
    {
        $stmt = Database::getInstance()->getConnection()->prepare(
            'SELECT 1 FROM users u WHERE u.id = :id AND ' . self::abandonedSql()
        );
        $stmt->execute([':id' => $userId]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Обнуляет кошельки, у которых подошёл срок.
     *
     * @return int сколько кошельков обнулено
     */
    public static function reclaimDormant(): int
    {
        PartnerSchema::ensure();
        $houseId = self::houseUserId();
        $db = Database::getInstance()->getConnection();

        // Срок отмечаем и при нулевом остатке: следующий отсчёт всегда ровно 6 месяцев
        $stmt = $db->query(
            'SELECT u.id FROM users u
             WHERE COALESCE(u.is_house_wallet, 0) = 0
               AND ' . self::nextResetSql() . ' < NOW()
               AND (
                    COALESCE(u.is_partner, 0) = 1
                 OR EXISTS (SELECT 1 FROM partner_earnings e WHERE e.partner_user_id = u.id)
                 OR EXISTS (SELECT 1 FROM users r WHERE r.referred_by_partner_user_id = u.id)
                 OR EXISTS (SELECT 1 FROM partner_companies c WHERE c.partner_user_id = u.id)
               )'
        );

        $reset = 0;
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) ?: [] as $id) {
            if (self::resetWallet((int)$id, $houseId)) {
                $reset++;
            }
        }

        return $reset;
    }

    /** @return bool обнулён ли ненулевой остаток */
    private static function resetWallet(int $userId, int $houseId): bool
    {
        $db = Database::getInstance()->getConnection();
        $db->beginTransaction();
        try {
            // Под блокировкой проверяем срок ещё раз: человек мог только что зайти
            $lock = $db->prepare(
                'SELECT u.id FROM users u WHERE u.id = :id AND ' . self::nextResetSql() . ' < NOW() FOR UPDATE'
            );
            $lock->execute([':id' => $userId]);
            if (!$lock->fetchColumn()) {
                $db->rollBack();
                return false;
            }

            $months = self::INACTIVE_MONTHS;
            $balance = (new Partner())->getBalance($userId);
            $amount = self::moveBalance(
                $userId,
                $houseId,
                $balance['available'] - self::protectedAmount(
                    (new PartnerEarning())->sumByPartner($userId, self::RULE_PUBLISHED_AT),
                    $balance['reserved']
                ),
                "Остаток аннулирован: не было входа {$months} мес.",
                "Аннулированный остаток аккаунта #{$userId} ({$months} мес. без входа)"
            );
            $db->prepare('UPDATE users SET partner_reclaimed_at = NOW() WHERE id = :id')->execute([':id' => $userId]);
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('PartnerReclaim user ' . $userId . ': ' . $e->getMessage());
            return false;
        }

        if ($amount <= 0) {
            return false;
        }

        ActivityLogger::info(
            'partner.wallet_reset',
            'Кошелёк неактивного партнёра обнулён',
            'user',
            $userId,
            ['house_user_id' => $houseId, 'amount' => $amount, 'months' => $months],
            $userId
        );
        return true;
    }

    /**
     * Перед окончательным удалением аккаунта: остаток, приглашённые и компании
     * переходят на рабочий кошелёк, чтобы оплаты от них шли напрямую Aru.
     */
    public static function handOver(int $userId): void
    {
        PartnerSchema::ensure();
        $db = Database::getInstance()->getConnection();

        $check = $db->prepare(
            'SELECT COALESCE(u.is_house_wallet, 0) = 0 AND (
                    EXISTS (SELECT 1 FROM partner_earnings e WHERE e.partner_user_id = u.id)
                 OR EXISTS (SELECT 1 FROM users r WHERE r.referred_by_partner_user_id = u.id)
                 OR EXISTS (SELECT 1 FROM partner_companies c WHERE c.partner_user_id = u.id)
             ) FROM users u WHERE u.id = :id'
        );
        $check->execute([':id' => $userId]);
        if (!$check->fetchColumn()) {
            return;
        }

        $houseId = self::houseUserId();
        $db->beginTransaction();
        try {
            $db->prepare('SELECT id FROM users WHERE id = :id FOR UPDATE')->execute([':id' => $userId]);
            $amount = self::moveBalance(
                $userId,
                $houseId,
                (new Partner())->getBalance($userId)['available'],
                'Остаток аннулирован: аккаунт удалён',
                "Остаток удалённого аккаунта #{$userId}"
            );
            $referrals = (new User())->reassignReferrals($userId, $houseId);
            $companies = (new PartnerCompany())->reassignAll($userId, $houseId);
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }

        ActivityLogger::info(
            'partner.hand_over',
            'Приглашённые удалённого партнёра переданы на рабочий кошелёк',
            'user',
            $userId,
            ['house_user_id' => $houseId, 'amount' => $amount, 'referrals' => $referrals, 'companies' => $companies],
            $userId
        );
    }

    /**
     * Часть остатка, начисленная до публикации правила: её не обнуляем.
     * Выплаты и заявки списываются сначала со старых начислений.
     */
    public static function protectedAmount(float $earnedBeforeRule, float $reserved): float
    {
        return round(max(0, $earnedBeforeRule - $reserved), 2);
    }

    /** Переносит сумму между кошельками. Вызывать внутри транзакции. */
    private static function moveBalance(int $fromId, int $toId, float $amount, string $debitNote, string $creditNote): float
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return 0.0;
        }

        $earnings = new PartnerEarning();
        if (!$earnings->create(['partner_user_id' => $fromId, 'amount' => -$amount, 'description' => $debitNote])
            || !$earnings->create(['partner_user_id' => $toId, 'amount' => $amount, 'description' => $creditNote])
        ) {
            throw new RuntimeException('Не удалось перенести остаток #' . $fromId);
        }
        return $amount;
    }
}
