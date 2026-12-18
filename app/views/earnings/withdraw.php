<?php
ob_start();
$balance = $balance ?? ['available' => 0, 'currency' => 'KZT'];
$available = (float)$balance['available'];
$old = $old ?? [];
?>

<div class="container mt-4 mb-5">
    <?php include __DIR__ . '/_nav.php'; ?>

    <section class="earn-panel mb-0">
        <h2 class="earn-panel-title">Вывод средств</h2>
        <?php if ($available <= 0): ?>
            <p class="mb-0 text-muted">Сейчас нечего выводить. Доступная сумма появится после начислений.</p>
        <?php else: ?>
            <form method="POST" action="<?= BASE_URL ?>profile/earnings/withdraw" class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="withdrawAmount">Сумма, KZT</label>
                    <input type="number" name="amount" id="withdrawAmount" class="form-control" min="1" step="1"
                           max="<?= $available ?>" required
                           value="<?= Helper::escape(($old['amount'] ?? '') !== '' ? $old['amount'] : (string)(int)$available) ?>">
                    <div class="form-text">Не больше <?= Helper::escape(Partner::formatMoney($available)) ?></div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="withdrawName">Имя и фамилия получателя</label>
                    <input type="text" name="recipient_name" id="withdrawName" class="form-control" required maxlength="120"
                           autocomplete="name" value="<?= Helper::escape($old['recipient_name'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="withdrawIban">IBAN вашей карты</label>
                    <input type="text" name="iban" id="withdrawIban" class="form-control" required maxlength="34"
                           autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="KZ…"
                           value="<?= Helper::escape($old['iban'] ?? '') ?>">
                    <div class="form-text">20 символов, начинается с KZ. Скопируйте в приложении банка, в реквизитах карты. Номер карты не нужен.</div>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-send"></i> Отправить заявку
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </section>
</div>

<?php
$content = ob_get_clean();
$title = 'Вывести средства';
include __DIR__ . '/../layout.php';
?>
