<?php

/**
 * ОПЛАТА РЕКЛАМЫ, ОДОБРЕННОЙ МОДЕРАТОРОМ
 */

$status = $ad['status'];
$canPay = $status === 'approved' && !$awaitingManual;
$statusNotes = [
    'pending' => ['warning', 'Реклама на модерации. Оплата откроется после одобрения.'],
    'active' => ['success', 'Реклама оплачена и размещена.'],
    'rejected' => ['danger', 'Модератор отклонил рекламу.' . (!empty($ad['rejection_reason']) ? ' Причина: ' . $ad['rejection_reason'] : '')],
    'expired' => ['secondary', 'Срок показа рекламы закончился.'],
];
[$noteClass, $note] = $statusNotes[$status] ?? ($awaitingManual
    ? ['info', 'Заявка на оплату принята. Администратор свяжется с вами, реклама выйдет после подтверждения оплаты.']
    : ['success', 'Модератор одобрил рекламу. После оплаты она выйдет на сайте в указанный период.']);

ob_start();
?>

<div class="container py-4" style="max-width: 640px;">
    <h2 class="mb-4">Оплата рекламы</h2>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= Helper::escape($error) ?></div>
    <?php endif; ?>
    <div class="alert alert-<?= $noteClass ?>"><?= Helper::escape($note) ?></div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <?php if (!empty($ad['image_path'])): ?>
                <img src="<?= BASE_URL . UPLOAD_DIR . 'ads/' . Helper::escape($ad['image_path']) ?>"
                    alt="<?= Helper::escape($ad['advertiser_name']) ?>" class="img-fluid rounded mb-3">
            <?php endif; ?>
            <p class="mb-1"><strong><?= Helper::escape($ad['advertiser_name']) ?></strong></p>
            <p class="mb-1 text-muted"><?= Helper::escape($ad['country']) ?>: <?= Helper::escape(implode(', ', array_filter($cities))) ?></p>
            <p class="mb-3 text-muted">
                <?= date('d.m.Y', strtotime($ad['start_date'])) ?> – <?= date('d.m.Y', strtotime($ad['end_date'])) ?>
                <?php if ($canPay && strtotime($ad['start_date']) < strtotime('today')): ?>
                    <br><small>Дата начала уже прошла — показ начнётся со дня оплаты, срок сохранится полностью.</small>
                <?php endif; ?>
            </p>
            <?php if ($status === 'approved'): ?>
                <div class="fs-3 fw-bold mb-3"><?= number_format($amount, 0, ',', ' ') ?> ₸</div>
            <?php endif; ?>

            <?php if ($canPay): ?>
                <form method="POST" action="<?= Helper::escape($payUrl) ?>" class="ad-pay-form">
                    <button type="submit" class="btn btn-success w-100 py-2 fw-bold">
                        <i class="bi bi-credit-card"></i> Оплатить и разместить рекламу
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
if ($canPay) {
    $paymentFormSelector = '.ad-pay-form';
    $paymentTitle = 'Баннерная реклама';
    $paymentAmountKzt = (int)$amount;
    $paymentRefundText = 'После подтверждения выхода рекламы и запуска трансляции возврат денежных средств не осуществляется, за исключением случаев, предусмотренных законодательством.';
    $paymentDeclineText = 'Вы отказались от оплаты. Реклама остаётся одобренной — оплатить её можно в любой момент.';
    include __DIR__ . '/../partials/payment_consent_modal.php';
}

$content = ob_get_clean();
$title = 'Оплата рекламы | Aru';
include __DIR__ . '/../layout.php';
?>
