<?php

/**
 * ИНТЕРНЕТ-ЭКВАЙРИНГ ВТБ (КАЗАХСТАН) — REST API RBS
 *
 * Настройки (app/config/config.php):
 *   VTB_ENABLED        — true: после «Согласен оплатить» покупатель уходит на платёжную страницу банка
 *   VTB_TEST_MODE      — true: тестовый контур https://vtbkz.rbsuat.com, false: боевой https://payment.vtb.kz
 *   VTB_API_LOGIN      — логин API (тестовый или боевой, …-api)
 *   VTB_API_PASSWORD   — пароль API
 *   VTB_CALLBACK_SECRET — (необязательно) ключ контрольной суммы callback-уведомлений (симметричный, HMAC-SHA256)
 *   VTB_BINDINGS_ENABLED — (необязательно) true, когда банк включил мерчанту привязку карт (связки)
 *   VTB_CURRENCY       — (необязательно) ISO 4217 код валюты, по умолчанию 398 (KZT)
 *
 * Статусы заказа getOrderStatusExtended (orderStatus):
 *   0 — зарегистрирован, не оплачен; 1 — предавторизация; 2 — оплачен (deposited);
 *   3 — отменён (reversed); 4 — возврат (refunded); 5 — инициирована 3DS; 6 — отклонён.
 */
class VtbPayment
{
    public const URL_TEST = 'https://vtbkz.rbsuat.com/payment/rest/';
    public const URL_PROD = 'https://payment.vtb.kz/payment/rest/';

    public const STATUS_REGISTERED = 0;
    public const STATUS_APPROVED = 1;
    public const STATUS_DEPOSITED = 2;
    public const STATUS_REVERSED = 3;
    public const STATUS_REFUNDED = 4;
    public const STATUS_ACS = 5;
    public const STATUS_DECLINED = 6;

    public static function enabled(): bool
    {
        return defined('VTB_ENABLED') && VTB_ENABLED
            && defined('VTB_API_LOGIN') && VTB_API_LOGIN !== ''
            && defined('VTB_API_PASSWORD') && VTB_API_PASSWORD !== '';
    }

    /** Привязка карт: требует отдельного разрешения банка, поэтому включается своей настройкой. */
    public static function bindingsEnabled(): bool
    {
        return self::enabled() && defined('VTB_BINDINGS_ENABLED') && VTB_BINDINGS_ENABLED;
    }

    public static function isTestMode(): bool
    {
        return !defined('VTB_TEST_MODE') || VTB_TEST_MODE;
    }

    public static function baseUrl(): string
    {
        return self::isTestMode() ? self::URL_TEST : self::URL_PROD;
    }

    /** Тенге → тиыны (минимальные единицы, как требует API). */
    public static function toMinor(float $amount): int
    {
        return (int)round($amount * 100);
    }

    public static function fromMinor($minor): float
    {
        return round(((int)$minor) / 100, 2);
    }

    /**
     * Регистрация заказа (одностадийная оплата).
     * Возвращает ['ok'=>bool, 'orderId'=>?, 'formUrl'=>?, 'error'=>?].
     */
    public static function register(string $orderNumber, float $amount, string $returnUrl, string $failUrl, string $description, ?string $email = null): array
    {
        $params = [
            'orderNumber' => $orderNumber,
            'amount' => self::toMinor($amount),
            'currency' => defined('VTB_CURRENCY') ? (string)VTB_CURRENCY : '398',
            'returnUrl' => $returnUrl,
            'failUrl' => $failUrl,
            'description' => mb_substr(preg_replace('/[%\r\n]+/u', ' ', $description), 0, 512),
            'language' => 'ru',
        ];
        if ($email) {
            $params['jsonParams'] = json_encode(['email' => $email], JSON_UNESCAPED_UNICODE);
        }
        $res = self::call('register.do', $params);
        if (!$res['ok']) {
            return $res;
        }
        if (empty($res['data']['orderId']) || empty($res['data']['formUrl'])) {
            return ['ok' => false, 'error' => 'Банк не вернул ссылку на оплату'];
        }
        return ['ok' => true, 'orderId' => $res['data']['orderId'], 'formUrl' => $res['data']['formUrl'], 'error' => null];
    }

    /**
     * Привязка карты без списания: карту покупатель вводит на странице банка.
     * VERIFY — только проверка карты, FORCE_CREATE_BINDING — обязательно сохранить связку.
     * Возвращает ['ok'=>bool, 'orderId'=>?, 'formUrl'=>?, 'error'=>?].
     */
    public static function registerBinding(string $orderNumber, string $clientId, string $returnUrl): array
    {
        $res = self::call('register.do', [
            'orderNumber' => $orderNumber,
            'amount' => 0,
            'currency' => defined('VTB_CURRENCY') ? (string)VTB_CURRENCY : '398',
            'returnUrl' => $returnUrl,
            'failUrl' => $returnUrl,
            'description' => 'Привязка карты',
            'language' => 'ru',
            'clientId' => $clientId,
            'features' => ['VERIFY', 'FORCE_CREATE_BINDING'],
        ]);
        if (!$res['ok']) {
            return $res;
        }
        if (empty($res['data']['orderId']) || empty($res['data']['formUrl'])) {
            return ['ok' => false, 'error' => 'Банк не вернул ссылку на привязку карты'];
        }
        return ['ok' => true, 'orderId' => $res['data']['orderId'], 'formUrl' => $res['data']['formUrl'], 'error' => null];
    }

    /** Действующие связки клиента: ['ok'=>bool, 'data'=>['bindings'=>[...]], 'error'=>?]. */
    public static function bindings(string $clientId): array
    {
        return self::call('getBindings.do', ['clientId' => $clientId]);
    }

    /** Отвязка карты в банке. Код 2 — связка уже неактивна, для нас это тоже успех. */
    public static function unbind(string $bindingId): array
    {
        $res = self::call('unBindCard.do', ['bindingId' => $bindingId]);
        if (!$res['ok'] && (string)($res['data']['errorCode'] ?? '') === '2') {
            return ['ok' => true, 'data' => $res['data'], 'error' => null];
        }
        return $res;
    }

    /** Расширенный статус заказа. ['ok'=>bool, 'data'=>array, 'error'=>?]. */
    public static function status(string $orderId): array
    {
        return self::call('getOrderStatusExtended.do', ['orderId' => $orderId, 'language' => 'ru']);
    }

    /** Возврат (полный или частичный), сумма в тенге. */
    public static function refund(string $orderId, float $amount): array
    {
        return self::call('refund.do', ['orderId' => $orderId, 'amount' => self::toMinor($amount)]);
    }

    /**
     * Проверка контрольной суммы callback (если в ЛК включены уведомления с подписью).
     * Без VTB_CALLBACK_SECRET проверка пропускается — статус всё равно перепроверяется запросом к банку.
     */
    public static function verifyCallback(array $query): bool
    {
        if (!defined('VTB_CALLBACK_SECRET') || VTB_CALLBACK_SECRET === '') {
            return true;
        }
        if (empty($query['checksum'])) {
            return false;
        }
        $checksum = (string)$query['checksum'];
        unset($query['checksum'], $query['sign_alias']);
        ksort($query, SORT_STRING);
        $str = '';
        foreach ($query as $k => $v) {
            $str .= $k . ';' . $v . ';';
        }
        $calc = strtoupper(hash_hmac('sha256', $str, (string)VTB_CALLBACK_SECRET));
        return hash_equals($calc, strtoupper($checksum));
    }

    /** Значение-массив передаётся повтором параметра (features=A&features=B), а не features[0]=A. */
    private static function encode(array $params): string
    {
        $parts = [];
        foreach ($params as $name => $values) {
            foreach ((array)$values as $value) {
                $parts[] = urlencode((string)$name) . '=' . urlencode((string)$value);
            }
        }
        return implode('&', $parts);
    }

    /** POST к REST API. errorCode != 0 — ошибка. */
    private static function call(string $method, array $params): array
    {
        $params['userName'] = defined('VTB_API_LOGIN') ? (string)VTB_API_LOGIN : '';
        $params['password'] = defined('VTB_API_PASSWORD') ? (string)VTB_API_PASSWORD : '';

        $ch = curl_init(self::baseUrl() . $method);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => self::encode($params),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        ]);
        $body = curl_exec($ch);
        $curlErr = curl_error($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($body === false) {
            error_log("VtbPayment {$method}: curl error {$curlErr}");
            return ['ok' => false, 'data' => [], 'error' => 'Нет связи с банком: ' . $curlErr];
        }
        $data = json_decode((string)$body, true);
        if (!is_array($data)) {
            error_log("VtbPayment {$method}: HTTP {$http}, bad response " . mb_substr((string)$body, 0, 300));
            return ['ok' => false, 'data' => [], 'error' => 'Некорректный ответ банка (HTTP ' . $http . ')'];
        }
        $code = (string)($data['errorCode'] ?? '0');
        if ($code !== '0' && $code !== '') {
            $msg = (string)($data['errorMessage'] ?? 'Ошибка банка');
            error_log("VtbPayment {$method}: errorCode {$code} {$msg}");
            return ['ok' => false, 'data' => $data, 'error' => $msg . ' (код ' . $code . ')'];
        }
        return ['ok' => true, 'data' => $data, 'error' => null];
    }
}
