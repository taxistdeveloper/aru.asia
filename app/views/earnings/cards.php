<?php
ob_start();
$cards = $cards ?? [];
$old = $old ?? [];
$bankCards = $bankCards ?? [];
$bindingsEnabled = !empty($bindingsEnabled);
$showBankCards = $bindingsEnabled || $bankCards;
?>

<style>
.earn-card-row {
    display: flex;
    align-items: center;
    gap: 0.85rem;
    padding: 0.75rem 0;
    border-bottom: 1px solid #ececf3;
}
.earn-card-row:first-of-type { padding-top: 0.35rem; }
.earn-card-row:last-child { border-bottom: 0; padding-bottom: 0; }
.earn-card-row > .bi { font-size: 1.5rem; color: #4338ca; }
.earn-card-info { flex: 1; min-width: 0; overflow-wrap: anywhere; }
</style>

<div class="container mt-4 mb-5">
    <?php include __DIR__ . '/_nav.php'; ?>

    <?php if ($showBankCards): ?>
        <section class="earn-panel">
            <h2 class="earn-panel-title">Привязанные карты</h2>
            <?php foreach ($bankCards as $card): ?>
                <div class="earn-card-row">
                    <i class="bi bi-credit-card" aria-hidden="true"></i>
                    <div class="earn-card-info">
                        <div class="fw-semibold"><?= Helper::escape($card['masked_pan']) ?></div>
                        <?php if ($card['expiry']): ?>
                            <div class="small text-muted">Действует до <?= Helper::escape(PartnerBankCard::expiryLabel($card['expiry'])) ?></div>
                        <?php endif; ?>
                    </div>
                    <form method="POST" action="<?= BASE_URL ?>profile/earnings/cards/unbind" onsubmit="return confirm('Отвязать карту?')">
                        <input type="hidden" name="form_token" value="<?= Helper::escape($formToken) ?>">
                        <input type="hidden" name="card_id" value="<?= (int)$card['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Отвязать карту <?= Helper::escape($card['masked_pan']) ?>">Отвязать</button>
                    </form>
                </div>
            <?php endforeach; ?>
            <?php if ($bindingsEnabled && count($bankCards) < PartnerCard::MAX_PER_USER): ?>
                <form method="POST" action="<?= BASE_URL ?>profile/earnings/cards/bind" class="mt-3">
                    <input type="hidden" name="form_token" value="<?= Helper::escape($formToken) ?>">
                    <button type="submit" class="btn btn-success"><i class="bi bi-plus-lg"></i> Привязать карту</button>
                    <div class="form-text">Номер, срок и CVC вы введёте на странице банка. Деньги не спишутся.</div>
                </form>
            <?php endif; ?>
            <p class="earn-note mb-0">Выплаты пока приходят только по IBAN. Добавьте его ниже.</p>
        </section>
    <?php endif; ?>

    <?php if (empty($cards)): ?>
        <div class="earn-empty mb-3">Пока нет карт. Добавьте карту, на которую хотите получать выплаты.</div>
    <?php else: ?>
        <section class="earn-panel">
            <h2 class="earn-panel-title"><?= $showBankCards ? 'IBAN для выплат' : 'Мои карты' ?></h2>
            <?php foreach ($cards as $card): ?>
                <div class="earn-card-row">
                    <i class="bi bi-credit-card" aria-hidden="true"></i>
                    <div class="earn-card-info">
                        <div class="fw-semibold"><?= Helper::escape(PartnerCard::title($card)) ?></div>
                        <div class="small text-muted"><?= Helper::escape(PartnerCard::maskIban($card['iban'])) ?> · <?= Helper::escape($card['recipient_name']) ?></div>
                    </div>
                    <form method="POST" action="<?= BASE_URL ?>profile/earnings/cards/delete" onsubmit="return confirm('Отвязать карту?')">
                        <input type="hidden" name="form_token" value="<?= Helper::escape($formToken) ?>">
                        <input type="hidden" name="card_id" value="<?= (int)$card['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Отвязать карту <?= Helper::escape(PartnerCard::maskIban($card['iban'])) ?>">
                            Отвязать
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <?php if (count($cards) < PartnerCard::MAX_PER_USER): ?>
        <section class="earn-panel mb-0">
            <h2 class="earn-panel-title"><?= $showBankCards ? 'Добавить IBAN' : 'Добавить карту' ?></h2>
            <form method="POST" action="<?= BASE_URL ?>profile/earnings/cards" class="row g-3">
                <input type="hidden" name="form_token" value="<?= Helper::escape($formToken) ?>">
                <div class="col-12">
                    <label class="form-label" for="cardIban">IBAN карты</label>
                    <input type="text" name="iban" id="cardIban" class="form-control" required maxlength="34"
                           autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="KZ…"
                           value="<?= Helper::escape($old['iban'] ?? '') ?>">
                    <div class="form-text">20 символов, начинается с KZ. Скопируйте в приложении банка, в реквизитах карты. Номер карты и CVV не нужны.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="cardName">Имя и фамилия получателя</label>
                    <input type="text" name="recipient_name" id="cardName" class="form-control" required maxlength="120"
                           autocomplete="name" value="<?= Helper::escape($old['recipient_name'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="cardLabel">Название (необязательно)</label>
                    <input type="text" name="label" id="cardLabel" class="form-control" maxlength="60"
                           placeholder="Например, Kaspi Gold" value="<?= Helper::escape($old['label'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-success"><i class="bi bi-plus-lg"></i> Добавить карту</button>
                </div>
            </form>
        </section>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
$title = 'Мои карты';
include __DIR__ . '/../layout.php';
?>
