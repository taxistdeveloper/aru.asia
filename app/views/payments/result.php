<?php

/**
 * РЕЗУЛЬТАТ ОНЛАЙН-ОПЛАТЫ (возврат покупателя из банка ВТБК)
 * Статус показывается по данным банка (PaymentService::syncFromBank), а не по адресу страницы.
 */

$status = $payment['status'] ?? null;
$amount = $payment ? number_format((float)$payment['amount'], 0, ',', ' ') . ' ₸' : '';
$homeUrl = BASE_URL . (Helper::isLoggedIn() ? 'profile' : '');

if ($status === 'paid' || $status === 'refunded') {
    $icon = 'bi-check-circle-fill text-success';
    $heading = 'Оплата прошла успешно';
    $adPublished = $payment['kind'] === 'ad' && (((new Ad())->findById((int)$payment['ad_id']) ?: [])['status'] ?? '') === 'active';
    $eventPublished = $payment['kind'] === 'event' && (((new Event())->findById((int)$payment['event_id']) ?: [])['status'] ?? '') === 'approved';
    $text = 'Спасибо! Чек № ' . ($payment['receipt_number'] ?? '') . ' отправлен на ' . $payment['payer_email']
        . (Helper::isLoggedIn() ? ' и в «Сообщения».' : '.') . ($adPublished ? ' Реклама размещена.' : ($eventPublished ? ' Мероприятие опубликовано.' : ' Публикация выйдет после модерации.'));
} elseif ($status === 'failed') {
    $icon = 'bi-x-circle-fill text-danger';
    $heading = 'Оплата не прошла';
    $text = 'Деньги не списаны. ' . (!empty($payment['bank_error']) ? 'Причина: ' . $payment['bank_error'] . '. ' : '')
        . 'Попробуйте ещё раз или используйте другую карту.';
} elseif ($status === 'pending') {
    $icon = 'bi-hourglass-split text-warning';
    $heading = 'Ожидаем подтверждение банка';
    $text = 'Оплата ещё обрабатывается. Обновите страницу через минуту — чек придёт на email автоматически, как только банк подтвердит платёж.';
} else {
    $icon = 'bi-exclamation-triangle-fill text-danger';
    $heading = 'Не удалось проверить оплату';
    $text = '';
}

ob_start();
?>

<div class="container py-5" style="max-width: 560px;">
    <div class="card shadow-sm border-0">
        <div class="card-body text-center p-4 p-md-5">
            <i class="bi <?= $icon ?>" style="font-size: 3.5rem;"></i>
            <h1 class="h4 mt-3 mb-3"><?= Helper::escape($heading) ?></h1>

            <?php if ($payment): ?>
                <div class="text-muted mb-3">
                    <?= Helper::escape($payment['description']) ?><br>
                    <strong class="text-dark"><?= Helper::escape($amount) ?></strong>
                    · заказ <?= Helper::escape($payment['bank_order_number'] ?: ('#' . (int)$payment['id'])) ?>
                </div>
            <?php endif; ?>

            <?php if ($text !== ''): ?>
                <p><?= Helper::escape($text) ?></p>
            <?php endif; ?>

            <?php if (!empty($error) && $status !== 'failed'): ?>
                <div class="alert alert-warning text-start small"><?= Helper::escape($error) ?></div>
            <?php endif; ?>

            <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
                <?php if ($payment && in_array($status, ['failed', 'pending'], true)): ?>
                    <?php if ($status === 'pending'): ?>
                        <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>payments/success?orderId=<?= urlencode((string)$payment['bank_order_id']) ?>">
                            <i class="bi bi-arrow-clockwise"></i> Проверить ещё раз
                        </a>
                    <?php else: ?>
                        <a class="btn btn-primary" href="<?= BASE_URL ?>payments/pay?id=<?= (int)$payment['id'] ?>">
                            <i class="bi bi-credit-card"></i> Оплатить ещё раз
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($payment && ($status === 'paid' || $status === 'refunded') && Helper::isLoggedIn()): ?>
                    <a class="btn btn-outline-primary" href="<?= BASE_URL ?>receipts/view?id=<?= (int)$payment['id'] ?>">
                        <i class="bi bi-receipt"></i> Открыть чек
                    </a>
                <?php endif; ?>
                <a class="btn btn-light" href="<?= $homeUrl ?>">На сайт</a>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
$title = $heading . ' | Aru';
include __DIR__ . '/../layout.php';
?>
