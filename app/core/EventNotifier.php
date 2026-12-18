<?php

/**
 * Уведомления об одобрении и публикации мероприятия.
 */
class EventNotifier
{
    /** Мероприятие одобрено: ждёт оплаты (awaiting_payment) или уже опубликовано (approved). */
    public static function approved(array $event, int $senderId): void
    {
        $eventId = (int)$event['id'];
        $needsPayment = $event['status'] === 'awaiting_payment';
        $title = $needsPayment ? 'Мероприятие одобрено — можно оплатить' : 'Мероприятие одобрено';
        $text = "Ваше мероприятие \"{$event['title']}\" успешно одобрено и теперь отображается на сайте!";

        if ($needsPayment) {
            $payUrl = BASE_URL . 'events/pay?id=' . $eventId;
            $price = number_format(Event::publishPrice(), 0, ',', ' ') . ' ₸';
            $intro = "Модератор одобрил ваше мероприятие \"{$event['title']}\". Чтобы оно вышло на сайте, оплатите размещение: {$price}.";
            $text = $intro . "\n\nОплатить и разместить мероприятие: " . $payUrl;
            try {
                (new EmailService())->send((string)$event['email'], $title . ' — Aru',
                    '<div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;"><h2>' . $title . '</h2><p>'
                    . Helper::escape($intro) . '</p><p style="margin:24px 0;"><a href="' . Helper::escape($payUrl)
                    . '" style="background:#16a34a;color:#fff;padding:12px 22px;border-radius:8px;text-decoration:none;font-weight:bold;">Оплатить и разместить мероприятие</a></p></div>');
            } catch (Throwable $e) {
                error_log("EventNotifier email, event #{$eventId}: " . $e->getMessage());
            }
        }

        try {
            // Без привязки к event_id, чтобы сообщение попало в «Уведомления от администратора»
            (new Message())->send($senderId, (int)$event['user_id'], $text, null, null);
            (new PushNotificationService())->sendAdminNotification((int)$event['user_id'], $title, $text);
        } catch (Throwable $e) {
            error_log("EventNotifier message, event #{$eventId}: " . $e->getMessage());
        }

        if (!$needsPayment) {
            self::announce($eventId);
        }
    }

    /** Push о новом мероприятии пользователям в радиусе — только когда оно действительно опубликовано. */
    public static function announce(int $eventId): void
    {
        try {
            $event = (new Event())->getById($eventId);
            if ($event && $event['status'] === 'approved' && $event['latitude'] && $event['longitude']) {
                (new PushNotificationService())->sendNewEventNotification(
                    $eventId,
                    $event['title'],
                    $event['location'],
                    $event['latitude'],
                    $event['longitude'],
                    RADIUS_KM
                );
            }
        } catch (Throwable $e) {
            error_log("EventNotifier announce, event #{$eventId}: " . $e->getMessage());
        }
    }
}
