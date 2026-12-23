<?php
ob_start();
$partnerLink = $partnerLink ?? null;
$shareText = $shareText ?? 'Присоединяйтесь к Aru — размещайте рекламу и мероприятия. Моя ссылка:';
?>

<style>
    .earn-invite-wrap { margin-top: 0.15rem; }
    @media (max-width: 767px) {
        .earn-invite-wrap { margin-bottom: 96px; }
    }
</style>

<div class="container mt-4 mb-5">
    <?php include __DIR__ . '/_nav.php'; ?>

    <section class="earn-panel">
        <ol class="mb-0" style="line-height: 1.7;">
            <li class="mb-2">На ОБЗОРЕ ваша партнёрская ссылка.</li>
            <li class="mb-2">Делитесь ссылкой с предпринимателями, самозанятыми и просто с знакомыми.</li>
            <li>
                Как начисляется ваше вознаграждение:
                <ul class="mt-2 mb-0" style="padding-left: 1.1rem;">
                    <li class="mb-2">Приглашай предпринимателей, самозанятых и просто своих знакомых.</li>
                    <li class="mb-2">Они размещают рекламу на сайте, дают объявления.</li>
                    <li class="mb-2">Ты получаешь <?= PartnerReferral::rateLabel() ?> от стоимости каждого размещения. Например, 600 ₸ с рекламы за 2 000 ₸ и 150 ₸ с мероприятия за 500 ₸.</li>
                    <li class="mb-2">Каждый зарегистрировавшийся по твоей ссылке навсегда закрепляется за тобой.</li>
                    <li class="mb-2">Ты получаешь вознаграждение независимо от того, когда он разместит рекламу или мероприятие.</li>
                    <li>Пригласил один раз, зарабатываешь снова и снова!!!</li>
                </ul>
            </li>
            <li class="mt-2">
                Заходите в аккаунт хотя бы раз в <?= PartnerReclaim::INACTIVE_MONTHS ?> месяцев. Если не заходить дольше, невыведенный остаток аннулируется,
                и так каждые <?= PartnerReclaim::INACTIVE_MONTHS ?> месяцев, пока вы не войдёте. Уже поданные заявки на вывод
                и начисленное до <?= date('d.m.Y', strtotime(PartnerReclaim::RULE_PUBLISHED_AT)) ?> это не затрагивает.
            </li>
        </ol>
    </section>

    <div class="earn-invite-wrap">
        <?php if (!empty($partnerLink)): ?>
            <button type="button" class="btn btn-primary btn-lg w-100" data-bs-toggle="modal" data-bs-target="#partnerShareModal">
                Пригласить
            </button>
        <?php else: ?>
            <a href="<?= BASE_URL ?>profile/earnings" class="btn btn-primary btn-lg w-100">
                Пригласить
            </a>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/_share_modal.php'; ?>

<?php
$content = ob_get_clean();
$title = 'Инструкция';
include __DIR__ . '/../layout.php';
?>
