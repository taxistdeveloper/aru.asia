<?php

/**
 * Партнёрская реферальная программа:
 * ссылка → cookie → привязка при регистрации → вознаграждение с каждой оплаты рекламы и мероприятий навсегда.
 */

class PartnerReferral
{
    public const COOKIE = 'partner_ref';
    /** Доля партнёра от оплаты: 600 ₸ с рекламы за 2 000 ₸, 150 ₸ с мероприятия за 500 ₸. */
    public const COMMISSION_RATE = 0.30;
    public const COOKIE_DAYS = 90;

    /**
     * Тарифы баннерной рекламы (KZT).
     * 1–5 городов: 2 000 ₸ × число городов за месяц.
     * Все города: по цене 5 городов (10 000 ₸ за месяц).
     * Скидка за период: 3 месяца — 10%, 6 месяцев — 20%.
     * Партнёр получает COMMISSION_RATE от суммы. Форма подачи рекламы берёт цены отсюда же.
     */
    public static function tariffs(): array
    {
        return [
            '1' => ['1' => 2000, '3' => 5400, '6' => 9600],
            '2' => ['1' => 4000, '3' => 10800, '6' => 19200],
            '3' => ['1' => 6000, '3' => 16200, '6' => 28800],
            '4' => ['1' => 8000, '3' => 21600, '6' => 38400],
            '5' => ['1' => 10000, '3' => 27000, '6' => 48000],
            'all' => ['1' => 10000, '3' => 27000, '6' => 48000],
        ];
    }

    public static function calcTariffAmount(string $cityCount, $period): float
    {
        $cityCount = (string)$cityCount;
        $period = (string)$period;
        if (!in_array($period, ['1', '3', '6'], true)) {
            $period = '1';
        }
        $tariffs = self::tariffs();
        return (float)($tariffs[$cityCount][$period] ?? $tariffs['1']['1']);
    }

    public static function periodFromDates(?string $start, ?string $end): string
    {
        $s = strtotime((string)$start);
        $e = strtotime((string)$end);
        if (!$s || !$e || $e <= $s) {
            return '1';
        }
        $months = (int)round(($e - $s) / (30 * 24 * 3600));
        if ($months >= 5) {
            return '6';
        }
        if ($months >= 2) {
            return '3';
        }
        return '1';
    }

    public static function buildLink(string $aruCode): string
    {
        $aruCode = preg_replace('/\D+/', '', $aruCode);
        return rtrim(BASE_URL, '/') . '/r?ref=' . urlencode($aruCode);
    }

    public static function captureFromRequest(): void
    {
        PartnerSchema::ensure();

        $ref = trim((string)($_GET['ref'] ?? $_GET['partner'] ?? ''));
        $ref = preg_replace('/\D+/', '', $ref);
        if ($ref === '') {
            return;
        }

        $partner = (new User())->findByAruCode($ref);
        if (!$partner) {
            return;
        }

        // Нельзя привязать себя
        if (Helper::isLoggedIn() && (int)Helper::getUserId() === (int)$partner['id']) {
            return;
        }

        setcookie(self::COOKIE, (string)$partner['aru_code'], [
            'expires' => time() + (self::COOKIE_DAYS * 24 * 60 * 60),
            'path' => '/',
            'domain' => '',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::COOKIE] = (string)$partner['aru_code'];
    }

    public static function getRefCodeFromCookie(): ?string
    {
        $code = preg_replace('/\D+/', '', (string)($_COOKIE[self::COOKIE] ?? ''));
        return $code !== '' ? $code : null;
    }

    public static function resolvePartnerUserIdFromCookie(): ?int
    {
        $code = self::getRefCodeFromCookie();
        if (!$code) {
            return null;
        }
        $partner = (new User())->findByAruCode($code);
        if (!$partner) {
            return null;
        }

        return self::walletUserId((int)$partner['id']);
    }

    /**
     * Если ссылка аккаунта уже передана рабочему кошельку или партнёр удалён,
     * новые оплаты и регистрации идут туда.
     */
    public static function walletUserId(int $partnerUserId): int
    {
        if ($partnerUserId <= 0) {
            return $partnerUserId;
        }

        $user = (new User())->findById($partnerUserId);
        if (!$user) {
            return PartnerReclaim::houseUserId();
        }
        $redirect = (int)($user['earnings_redirect_user_id'] ?? 0);
        if ($redirect > 0 && $redirect !== $partnerUserId) {
            return $redirect;
        }

        return $partnerUserId;
    }

    /**
     * Навсегда привязывает нового пользователя к партнёру (перепривязка запрещена).
     * Создаёт запись компании по email.
     */
    public static function attributeNewUser(int $newUserId, string $email): void
    {
        $userModel = new User();
        $user = $userModel->findById($newUserId);
        if (!$user) {
            return;
        }

        // Уже привязан — не меняем
        if (!empty($user['referred_by_partner_user_id'])) {
            self::ensureCompanyForUser($user);
            return;
        }

        $partnerId = self::resolvePartnerUserIdFromCookie();
        if (!$partnerId || $partnerId === $newUserId) {
            return;
        }

        $userModel->setReferredByPartner($newUserId, $partnerId);
        $fresh = $userModel->findById($newUserId);
        if ($fresh) {
            self::ensureCompanyForUser($fresh);
        }
    }

    /**
     * Гарантирует компанию-привязку по email пользователя.
     */
    public static function ensureCompanyForUser(array $user): void
    {
        $partnerId = (int)($user['referred_by_partner_user_id'] ?? 0);
        $email = strtolower(trim((string)($user['email'] ?? '')));
        if ($partnerId <= 0 || $email === '') {
            return;
        }

        $companyModel = new PartnerCompany();
        $bindKey = PartnerCompany::makeBindKey($email, null);
        if ($bindKey === null) {
            return;
        }

        $existing = $companyModel->findByBindKey($bindKey);
        if ($existing) {
            return; // уже чья-то — перепривязка запрещена
        }

        $companyModel->create([
            'partner_user_id' => $partnerId,
            'company_name' => $user['full_name'] ?: ('Бизнес ' . $email),
            'contact_name' => $user['full_name'] ?? null,
            'contact_email' => $email,
            'contact_phone' => null,
            'description' => 'Зарегистрирован по партнёрской ссылке',
        ]);

        // Сразу активная привязка
        $created = $companyModel->findByBindKey($bindKey);
        if ($created) {
            $companyModel->updateStatus((int)$created['id'], 'active');
        }
    }

    /**
     * Находит партнёра для рекламодателя: компания по email, иначе referred_by пользователя.
     */
    public static function findPartnerForAdvertiser(string $advertiserEmail, ?string $advertiserName = null): ?array
    {
        $email = strtolower(trim($advertiserEmail));
        if ($email === '') {
            return null;
        }

        $companyModel = new PartnerCompany();
        $bindKey = PartnerCompany::makeBindKey($email, null);
        $company = $bindKey ? $companyModel->findByBindKey($bindKey) : null;

        if ($company) {
            return [
                'partner_user_id' => self::walletUserId((int)$company['partner_user_id']),
                'company_id' => (int)$company['id'],
            ];
        }

        $user = (new User())->findByEmail($email);
        if ($user && !empty($user['referred_by_partner_user_id'])) {
            // Автосоздание компании при первой оплате
            self::ensureCompanyForUser($user);
            $company = $bindKey ? $companyModel->findByBindKey($bindKey) : null;
            return [
                'partner_user_id' => self::walletUserId((int)$user['referred_by_partner_user_id']),
                'company_id' => $company ? (int)$company['id'] : null,
            ];
        }

        return null;
    }

    /** Ставка для текстов и описаний, например «30%». */
    public static function rateLabel(): string
    {
        return round(self::COMMISSION_RATE * 100) . '%';
    }

    /**
     * Автоначисление с оплаты рекламы. Идемпотентно по ad_id.
     *
     * @return array{ok:bool,amount?:float,error?:string}
     */
    public static function creditFromAd(array $ad): array
    {
        $adId = (int)($ad['id'] ?? 0);
        if ($adId <= 0) {
            return ['ok' => false, 'error' => 'no_ad'];
        }
        if ((new PartnerEarning())->findByAdId($adId)) {
            return ['ok' => false, 'error' => 'already_credited'];
        }
        return self::credit(
            ['ad_id' => $adId],
            (float)($ad['paid_amount'] ?? 0),
            (string)($ad['advertiser_email'] ?? ''),
            $ad['advertiser_name'] ?? null,
            'рекламы #' . $adId
        );
    }

    /**
     * Автоначисление с оплаты мероприятия. Идемпотентно по event_id.
     *
     * @return array{ok:bool,amount?:float,error?:string}
     */
    public static function creditFromEvent(int $eventId, float $paid): array
    {
        $event = (new Event())->findById($eventId);
        $organizer = $event ? (new User())->findById((int)$event['user_id']) : null;
        if (!$organizer) {
            return ['ok' => false, 'error' => 'no_event'];
        }
        if ((new PartnerEarning())->findByEventId($eventId)) {
            return ['ok' => false, 'error' => 'already_credited'];
        }
        return self::credit(
            ['event_id' => $eventId],
            $paid,
            (string)($organizer['email'] ?? ''),
            $organizer['full_name'] ?? null,
            'мероприятия #' . $eventId
        );
    }

    /** Общее начисление: $source — ['ad_id' => …] или ['event_id' => …], $payerEmail — кто оплатил. */
    private static function credit(array $source, float $paid, string $payerEmail, ?string $payerName, string $what): array
    {
        if ($paid <= 0) {
            return ['ok' => false, 'error' => 'no_amount'];
        }

        $partner = self::findPartnerForAdvertiser($payerEmail, $payerName);
        if (!$partner) {
            return ['ok' => false, 'error' => 'no_partner'];
        }

        // Нельзя начислить самому себе
        $payer = (new User())->findByEmail($payerEmail);
        if ($payer && (int)$payer['id'] === (int)$partner['partner_user_id']) {
            return ['ok' => false, 'error' => 'self'];
        }

        $commission = round($paid * self::COMMISSION_RATE, 2);
        if ($commission <= 0) {
            return ['ok' => false, 'error' => 'zero'];
        }

        // Обновим имя компании, если было заглушкой
        if (!empty($partner['company_id']) && !empty($payerName)) {
            (new PartnerCompany())->updateNameIfEmpty((int)$partner['company_id'], $payerName);
        }

        $id = (new PartnerEarning())->create($source + [
            'partner_user_id' => $partner['partner_user_id'],
            'company_id' => $partner['company_id'],
            'amount' => $commission,
            'description' => self::rateLabel() . ' от оплаты ' . $what . ' (' . Partner::formatMoney($paid) . ')',
        ]);
        if (!$id) {
            return ['ok' => false, 'error' => 'insert_failed'];
        }

        ActivityLogger::info(
            'partner.auto_commission',
            'Автоначисление партнёру с оплаты ' . $what,
            'partner_earning',
            $id,
            $source + [
                'paid_amount' => $paid,
                'commission' => $commission,
                'partner_user_id' => $partner['partner_user_id'],
            ],
            $partner['partner_user_id']
        );

        return ['ok' => true, 'amount' => $commission];
    }
}
