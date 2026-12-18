<?php

/**
 * ОПЛАТА РАЗМЕЩЕНИЯ МЕРОПРИЯТИЯ, ОДОБРЕННОГО МОДЕРАТОРОМ
 */

$status = $event['status'];
$isPast = strtotime($event['event_date']) <= time();
if ($status === 'approved') {
    [$noteClass, $note] = ['success', 'Мероприятие опубликовано, оплата не требуется.'];
} elseif ($status === 'pending') {
    [$noteClass, $note] = ['warning', 'Мероприятие на модерации. Оплата откроется после одобрения.'];
} elseif ($status === 'rejected') {
    [$noteClass, $note] = ['danger', 'Модератор отклонил мероприятие.'];
} elseif ($isPast) {
    [$noteClass, $note] = ['secondary', 'Дата мероприятия прошла, оплатить его нельзя.'];
} elseif ($awaitingManual) {
    [$noteClass, $note] = ['info', 'Заявка на оплату принята. Администратор свяжется с вами, мероприятие выйдет после подтверждения оплаты.'];
} else {
    [$noteClass, $note] = ['success', 'Модератор одобрил мероприятие. После оплаты оно сразу появится на сайте.'];
}

ob_start();
?>

<div class="container py-4" style="max-width: 640px;">
    <h2 class="mb-4">Оплата мероприятия</h2>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= Helper::escape($error) ?></div>
    <?php endif; ?>
    <div class="alert alert-<?= $noteClass ?>"><?= Helper::escape($note) ?></div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <?php if (!empty($event['photo'])): ?>
                <img src="<?= BASE_URL . UPLOAD_DIR . 'photos/' . Helper::escape($event['photo']) ?>"
                    alt="<?= Helper::escape($event['title']) ?>" class="img-fluid rounded mb-3">
            <?php endif; ?>
            <p class="mb-1"><strong><?= Helper::escape($event['title']) ?></strong></p>
            <p class="mb-1 text-muted"><?= Helper::escape($event['location']) ?></p>
            <p class="mb-3 text-muted"><?= date('d.m.Y H:i', strtotime($event['event_date'])) ?></p>

            <?php if ($status === 'awaiting_payment'): ?>
                <div class="fs-3 fw-bold mb-3"><?= number_format($amount, 0, ',', ' ') ?> ₸</div>
            <?php endif; ?>

            <?php if ($canPay): ?>
                <form method="POST" action="<?= BASE_URL ?>events/pay?id=<?= (int)$event['id'] ?>" class="event-pay-form">
                    <button type="submit" class="btn btn-success w-100 py-2 fw-bold">
                        <i class="bi bi-credit-card"></i> Оплатить и разместить мероприятие
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
if ($canPay) {
    $paymentFormSelector = '.event-pay-form';
    $paymentTitle = 'Размещение мероприятия';
    $paymentAmountKzt = (int)$amount;
    $paymentRefundText = 'После подтверждения выхода рекламы и запуска трансляции возврат денежных средств не осуществляется, за исключением случаев, предусмотренных законодательством.';
    $paymentDeclineText = 'Вы отказались от оплаты. Мероприятие остаётся одобренным — оплатить его можно до даты проведения.';
    include __DIR__ . '/../partials/payment_consent_modal.php';
}

$content = ob_get_clean();
$title = 'Оплата мероприятия | Aru';
include __DIR__ . '/../layout.php';
?>
