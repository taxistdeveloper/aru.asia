<?php

/**
 * Уведомления рекламодателю о решении модератора: email, «Сообщения» и push.
 */
class AdNotifier
{
    /** Реклама одобрена: ждёт оплаты (status approved) или уже опубликована (active). */
    public static function approved(array $ad, int $senderId): void
    {
        $needsPayment = $ad['status'] === 'approved';
        $application = (new Ad())->getApplication($ad);
        $payUrl = BASE_URL . 'ads/pay?id=' . (int)$ad['id'];

        $title = $needsPayment ? 'Реклама одобрена — можно оплатить' : 'Реклама одобрена';
        $intro = $needsPayment
            ? 'Модератор одобрил вашу рекламу. Чтобы она вышла на сайте, оплатите размещение.'
            : 'Ваша реклама одобрена и активирована.';

        $details = [
            'Рекламодатель' => $ad['advertiser_name'] ?: '-',
            'Период показа' => date('d.m.Y', strtotime($ad['start_date'])) . ' - ' . date('d.m.Y', strtotime($ad['end_date'])),
            'Страна' => $ad['country'] ?: '-',
            'Город' => implode(', ', array_filter(array_column($application, 'city'))) ?: '—',
        ];
        if ($needsPayment) {
            $details['К оплате'] = number_format(Ad::applicationAmount($application), 0, ',', ' ') . ' ₸';
        }

        $email = (string)$ad['advertiser_email'];
        try {
            $rows = '';
            foreach ($details as $label => $value) {
                $rows .= '<p style="margin:5px 0;"><strong>' . $label . ':</strong> ' . Helper::escape($value) . '</p>';
            }
            // Ключ в ссылке — только в письме: по нему платит рекламодатель без аккаунта
            $button = $needsPayment
                ? '<p style="margin:24px 0;"><a href="' . Helper::escape($payUrl . '&token=' . $ad['pay_token'])
                    . '" style="background:#16a34a;color:#fff;padding:12px 22px;border-radius:8px;text-decoration:none;font-weight:bold;">Оплатить и разместить рекламу</a></p>'
                : '';
            (new EmailService())->send($email, $title . ' — Aru', '<div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;">'
                . '<h2>' . $title . '</h2><p>' . $intro . '</p>' . $rows . $button . '</div>');
        } catch (Throwable $e) {
            error_log("AdNotifier email, ad #{$ad['id']}: " . $e->getMessage());
        }

        $user = (new User())->findByEmail($email);
        if (!$user || empty($user['id']) || !$senderId) {
            return;
        }
        $text = $intro . "\n\n";
        foreach ($details as $label => $value) {
            $text .= $label . ': ' . $value . "\n";
        }
        if ($needsPayment) {
            $text .= "\nОплатить и разместить рекламу: " . $payUrl;
        }
        try {
            if ((new Message())->send($senderId, (int)$user['id'], $text)) {
                (new PushNotificationService())->sendAdminNotification((int)$user['id'], $title, $intro);
            }
        } catch (Throwable $e) {
            error_log("AdNotifier message, ad #{$ad['id']}: " . $e->getMessage());
        }
    }
}
