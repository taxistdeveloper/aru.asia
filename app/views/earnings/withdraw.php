<?php
ob_start();
$balance = $balance ?? ['available' => 0, 'currency' => 'KZT'];
$available = (float)$balance['available'];
$old = $old ?? [];
$cards = $cards ?? [];
$selectedCard = (int)($old['card_id'] ?? 0) ?: (int)($cards[0]['id'] ?? 0);
?>

<div class="container mt-4 mb-5">
    <?php include __DIR__ . '/_nav.php'; ?>

    <section class="earn-panel mb-0">
        <h2 class="earn-panel-title">Вывод средств</h2>
        <?php if ($available <= 0): ?>
            <p class="mb-0 text-muted">Сейчас нечего выводить. Доступная сумма появится после начислений.</p>
        <?php elseif (empty($cards) && VtbPayment::bindingsEnabled()): ?>
            <p class="mb-0 text-muted">Доступно <?= Helper::escape(Partner::formatMoney($available)) ?>. Вывод на привязанную карту пока недоступен.</p>
        <?php elseif (empty($cards)): ?>
            <p class="text-muted">Доступно <?= Helper::escape(Partner::formatMoney($available)) ?>. Сначала добавьте карту, на которую придут деньги.</p>
            <a href="<?= BASE_URL ?>profile/earnings/cards" class="btn btn-success"><i class="bi bi-credit-card"></i> Добавить карту</a>
        <?php else: ?>
            <form method="POST" action="<?= BASE_URL ?>profile/earnings/withdraw" class="row g-3">
                <input type="hidden" name="form_token" value="<?= Helper::escape($formToken) ?>">
                <div class="col-md-6">
                    <label class="form-label" for="withdrawAmount">Сумма, KZT</label>
                    <input type="number" name="amount" id="withdrawAmount" class="form-control" min="1" step="1"
                           max="<?= $available ?>" required
                           value="<?= Helper::escape(($old['amount'] ?? '') !== '' ? $old['amount'] : (string)(int)$available) ?>">
                    <div class="form-text">Не больше <?= Helper::escape(Partner::formatMoney($available)) ?></div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="withdrawCard">Карта</label>
                    <select name="card_id" id="withdrawCard" class="form-select" required>
                        <?php foreach ($cards as $card): ?>
                            <option value="<?= (int)$card['id'] ?>"<?= (int)$card['id'] === $selectedCard ? ' selected' : '' ?>>
                                <?= Helper::escape(PartnerCard::title($card) . ' · ' . PartnerCard::maskIban($card['iban'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!VtbPayment::bindingsEnabled()): ?>
                        <div class="form-text"><a href="<?= BASE_URL ?>profile/earnings/cards">Добавить другую карту</a></div>
                    <?php endif; ?>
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
