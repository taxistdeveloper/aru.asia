<?php

/**
 * ЛИЧНЫЙ КАБИНЕТ
 */

// Убеждаемся, что все переменные определены и имеют правильный тип
if (!isset($userEvent) || (!is_array($userEvent) && $userEvent !== false && $userEvent !== null)) {
    $userEvent = null;
} elseif ($userEvent === false) {
    $userEvent = null;
}

if (!isset($userDate) || (!is_array($userDate) && $userDate !== false && $userDate !== null)) {
    $userDate = null;
} elseif ($userDate === false) {
    $userDate = null;
}

if (!isset($userAds) || !is_array($userAds)) {
    $userAds = [];
}

ob_start();
?>

<style>
    /* Мобильные стили для страницы профиля */
    @media (max-width: 767px) {
        .profile-header {
            flex-direction: column;
            align-items: flex-start !important;
            gap: 15px;
        }

        .profile-header h2 {
            font-size: 1.5rem;
            margin-bottom: 0;
        }

        .profile-header-actions {
            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .profile-header-actions .btn {
            width: 100%;
            justify-content: center;
        }

        .profile-card {
            margin-bottom: 20px;
            border-radius: 12px;
        }

        .profile-card .card-body {
            padding: 20px 15px;
        }

        .profile-card .card-title {
            font-size: 1.1rem;
            margin-bottom: 15px;
        }

        .progress-section {
            margin-bottom: 20px;
        }

        .progress-section .badge {
            font-size: 0.9rem;
            padding: 6px 12px;
        }

        .progress {
            height: 20px !important;
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-bar {
            font-size: 0.75rem;
            font-weight: 600;
        }

        .photos-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .photos-grid img {
            width: 100%;
            height: 180px;
            object-fit: cover;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .photo-item {
            position: relative;
        }

        .photo-item .btn {
            z-index: 10 !important;
            opacity: 0.9 !important;
        }

        .photos-title {
            font-size: 1.1rem;
            margin-bottom: 15px;
        }

        .ads-section .btn:not(.btn-sm) {
            width: 100%;
            margin-bottom: 10px;
        }

        .profile-announcements-accordion .accordion-button {
            font-weight: 600;
            padding: 12px 16px;
        }

        .profile-announcements-accordion .accordion-button:not(.collapsed) {
            background-color: rgba(102, 126, 234, 0.08);
            color: #667eea;
        }

        .profile-announcements-accordion .accordion-body {
            padding: 16px;
        }

        .ads-section .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 15px;
        }

        .ads-section .alert .btn {
            width: auto;
            margin-top: 10px;
            float: none !important;
            display: block;
        }

        .alert-warning {
            border-radius: 10px;
            padding: 15px;
        }

        .alert-warning h5 {
            font-size: 1.1rem;
            margin-bottom: 10px;
        }

        .alert-warning ul {
            margin-bottom: 10px;
            padding-left: 20px;
        }

        .alert-warning li {
            margin-bottom: 5px;
            font-size: 0.9rem;
        }

        .ads-section .table {
            font-size: 0.85rem;
        }

        .ads-section .table th,
        .ads-section .table td {
            padding: 8px 4px;
        }

        .ads-section .btn-sm {
            padding: 4px 8px;
            font-size: 0.8rem;
            width: auto !important;
            opacity: 1 !important;
            pointer-events: auto !important;
            position: relative !important;
            z-index: 10 !important;
        }

        .delete-ad-btn {
            cursor: pointer !important;
        }

        .text__del {
            color: #fff;
        }
    }

    /* Общие улучшения для всех устройств */
    .profile-card {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .profile-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    /* Стили для фотографий */
    .photo-item {
        position: relative;
    }

    .photo-item .btn {
        transition: all 0.3s ease;
        opacity: 0.85 !important;
        z-index: 10 !important;
        padding: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 36px !important;
        height: 36px !important;
        min-width: 36px !important;
        border-radius: 50% !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.25), 0 0 0 2px rgba(255, 255, 255, 0.3) inset !important;
        border: none !important;
        background: linear-gradient(135deg, #dc3545 0%, #c82333 100%) !important;
    }

    .photo-item .btn i {
        font-size: 1rem !important;
        line-height: 1 !important;
        margin: 0 !important;
        padding: 0 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    .photo-item:hover .btn {
        opacity: 1 !important;
        transform: scale(1.15) !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.35), 0 0 0 2px rgba(255, 255, 255, 0.4) inset !important;
    }

    .photo-item:active .btn {
        transform: scale(1.05) !important;
    }

    .profile-announcements-accordion .accordion-button {
        font-weight: 600;
    }

    .profile-announcements-accordion .accordion-button:not(.collapsed) {
        background-color: rgba(102, 126, 234, 0.08);
        color: #667eea;
        box-shadow: none;
    }

    .profile-announcements-accordion .accordion-item {
        border-radius: 0;
    }

    .profile-announcements-accordion .accordion-item:first-of-type {
        border-top-left-radius: 8px;
        border-top-right-radius: 8px;
    }

    .profile-announcements-accordion .accordion-item:last-of-type {
        border-bottom-left-radius: 8px;
        border-bottom-right-radius: 8px;
    }

    .profile-header-actions a.btn-info,
    .profile-header-actions a.btn-success,
    .profile-header-actions a.btn-info:hover,
    .profile-header-actions a.btn-info:focus,
    .profile-header-actions a.btn-info:active,
    .profile-header-actions a.btn-success:hover,
    .profile-header-actions a.btn-success:focus,
    .profile-header-actions a.btn-success:active {
        color: #fff;
        text-decoration: none;
    }

    .progress-section .badge.bg-profile-primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: #fff;
    }

    .progress-section .progress-bar.bg-profile-primary,
    .progress-section .progress-bar.bg-profile-primary.progress-bar-animated {
        position: relative;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        animation: none;
        color: #fff;
    }

    .progress-section .progress-bar.bg-profile-primary.progress-bar-striped::before {
        content: "";
        position: absolute;
        inset: 0;
        z-index: 0;
        background-image: linear-gradient(
            45deg,
            rgba(255, 255, 255, 0.15) 25%,
            transparent 25%,
            transparent 50%,
            rgba(255, 255, 255, 0.15) 50%,
            rgba(255, 255, 255, 0.15) 75%,
            transparent 75%,
            transparent
        );
        background-size: 1rem 1rem;
        pointer-events: none;
    }

    .progress-section .progress-bar.bg-profile-primary.progress-bar-animated::before {
        animation: 1s linear infinite progress-bar-stripes;
    }

    /* Карточки кабинета с цветной шапкой */
    .mobile-page-container .card.ads-section,
    .mobile-page-container .card.info-card {
        border: none;
        border-radius: 16px;
        overflow: hidden;
        background: #fff;
    }

    .mobile-page-container .card.ads-section {
        box-shadow: 0 6px 20px rgba(21, 115, 71, 0.18);
    }

    .mobile-page-container .card.info-card {
        box-shadow: 0 6px 20px rgba(118, 75, 162, 0.18);
    }

    .mobile-page-container .card .card-title.cabinet-card-head {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0;
        padding: 14px 16px;
        color: #fff;
        font-size: 1.1rem;
        font-weight: 600;
    }

    .ads-section .cabinet-card-head {
        background: linear-gradient(135deg, #198754 0%, #126c43 100%);
    }

    .info-card .cabinet-card-head {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }

    .mobile-page-container .card.ads-section > .card-body {
        padding: 0;
    }

    .mobile-page-container .card.info-card > .card-body {
        padding: 4px 16px 12px;
    }

    /* Строки объявлений */
    .profile-announcements-accordion .accordion-item,
    .profile-announcements-accordion .accordion-item:first-of-type,
    .profile-announcements-accordion .accordion-item:last-of-type {
        border: 0;
        border-radius: 0;
    }

    .profile-announcements-accordion .accordion-item + .accordion-item {
        border-top: 1px solid #edf0f4;
    }

    .mobile-page-container .profile-announcements-accordion .accordion-header {
        margin: 0;
    }

    .profile-announcements-accordion .accordion-button {
        min-height: 60px;
        padding: 10px 16px;
        color: #2d3748;
        font-size: 1rem;
        border-radius: 0 !important;
    }

    .profile-announcements-accordion .accordion-button:not(.collapsed) {
        background-color: #eef7f2;
        color: #126c43;
    }

    .profile-announcements-accordion .accordion-button:focus {
        box-shadow: none;
    }

    .profile-announcements-accordion .accordion-button:focus-visible {
        box-shadow: inset 0 0 0 2px #198754;
    }

    .profile-announcements-accordion .accordion-button::after {
        flex-shrink: 0;
        width: 1rem;
        height: 1rem;
        background-size: 1rem;
    }

    .announcement-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        width: 36px;
        height: 36px;
        margin-right: 4px;
        border-radius: 10px;
        background: #e3f3ea;
        color: #198754;
        font-size: 1.05rem;
    }

    /* Данные профиля */
    .info-list {
        margin: 0;
    }

    .info-row {
        display: flex;
        gap: 16px;
        padding: 12px 0;
        border-bottom: 1px solid #edf0f4;
    }

    .info-row:last-child {
        border-bottom: 0;
    }

    .info-row dt {
        flex: 0 0 90px;
        color: #6b7280;
        font-weight: 500;
    }

    .info-row dd {
        flex: 1;
        min-width: 0;
        margin: 0;
        color: #2d3748;
        font-weight: 500;
        overflow-wrap: anywhere;
    }

    .info-row-about {
        flex-direction: column;
        gap: 4px;
    }

    .info-row-about dt {
        flex-basis: auto;
    }

    .info-row-about dd {
        font-weight: 400;
        line-height: 1.55;
    }

    .info-note {
        margin: 4px 0 0;
        color: #6b7280;
        font-size: 0.8125rem;
    }

    /* Компактный кабинет на телефоне */
    @media (max-width: 767px) {
        .mobile-page-container.cabinet-page {
            margin-top: 0 !important;
            padding-top: 12px;
        }

        .cabinet-page .profile-header {
            gap: 12px;
            margin-bottom: 12px !important;
        }

        .cabinet-page .profile-header h2 {
            margin: 0;
            font-size: 1.375rem;
        }

        .cabinet-page .profile-header-actions .btn,
        .cabinet-page .cabinet-edit-btn {
            min-height: 46px;
            padding: 10px 16px;
            border-radius: 12px;
            font-size: 0.9375rem;
        }

        .cabinet-page .cabinet-edit-btn,
        .cabinet-page .card.profile-card {
            margin-bottom: 12px !important;
        }

        .cabinet-page .card.profile-card:active {
            transform: none;
        }

        .cabinet-page .card .card-title.cabinet-card-head {
            padding: 11px 14px;
            font-size: 1rem;
        }

        /* Объявления */
        .cabinet-page .profile-announcements-accordion .accordion-button {
            min-height: 54px;
            padding: 8px 14px !important;
            font-size: 0.9375rem;
        }

        .cabinet-page .announcement-icon {
            width: 34px;
            height: 34px;
        }

        .cabinet-page .profile-announcements-accordion .accordion-body {
            padding: 12px 14px;
        }

        .cabinet-page .ads-section .accordion-body .btn:not(.btn-sm) {
            min-height: 44px;
            margin-bottom: 0;
            padding: 9px 16px;
            border-radius: 10px;
            font-size: 0.9375rem;
        }

        .cabinet-page .ads-section .accordion-body p.text-muted {
            margin: 0;
            padding: 0 !important;
        }

        /* Список поданных объявлений внутри раздела */
        .cabinet-page .profile-announcements-accordion .accordion {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
        }

        .cabinet-page .profile-announcements-accordion .accordion .accordion-button {
            padding: 9px 12px !important;
        }

        .cabinet-page .profile-announcements-accordion .accordion .accordion-body {
            padding: 10px 12px !important;
        }

        .cabinet-page .profile-announcements-accordion .accordion .text-muted {
            margin: 0 !important;
            padding: 0;
        }

        .cabinet-page .profile-announcements-accordion .accordion .text-muted i {
            margin: 0 2px 0 0;
        }

        /* «С … По …» в одну строку */
        .cabinet-page .ads-section .accordion .col-md-6 .flex-column:not(:has(.countdown-timer)) {
            flex-flow: row wrap !important;
            column-gap: 14px !important;
        }

        .cabinet-page .ads-section .accordion .delete-ad-btn,
        .cabinet-page .ads-section .accordion .btn-sm {
            min-height: 36px;
            padding: 5px 12px !important;
        }

        /* Заполненность: процент уже есть в бейдже, полоса без подписи */
        .cabinet-page .progress-section > .card-body {
            padding: 14px;
        }

        .cabinet-page .progress-section .mb-3 {
            margin-bottom: 10px !important;
        }

        .cabinet-page .progress-section .card-title {
            font-size: 1rem;
        }

        .cabinet-page .progress-section .badge {
            padding: 5px 10px;
            font-size: 0.8125rem !important;
        }

        .cabinet-page .progress-section .progress {
            height: 8px !important;
        }

        .cabinet-page .progress-section .progress-bar span {
            display: none;
        }

        /* Информация */
        .cabinet-page .card.info-card > .card-body {
            padding: 2px 14px 10px;
        }

        .cabinet-page .info-row {
            gap: 12px;
            padding: 9px 0;
            font-size: 0.9375rem;
        }

        .cabinet-page .info-row dt {
            flex-basis: 76px;
        }

        .cabinet-page .info-row-about {
            gap: 2px;
        }

        .cabinet-page .info-row-about dt {
            flex-basis: auto;
        }

        /* Фотографии */
        .cabinet-page .card-body:has(> .photos-title) {
            padding: 14px;
        }

        .cabinet-page .card .photos-title {
            margin-bottom: 10px;
            font-size: 1rem;
        }

        .cabinet-page .photos-grid {
            gap: 8px;
        }

        .cabinet-page .photos-grid img {
            height: auto;
            aspect-ratio: 1;
        }
    }
</style>

<div class="mobile-page-container cabinet-page mt-3 mt-md-4">
    <?php foreach (['success_message' => 'success', 'error_message' => 'danger'] as $flashKey => $flashClass): ?>
        <?php if (!empty($_SESSION[$flashKey])): ?>
            <div class="alert alert-<?= $flashClass ?>"><?= Helper::escape($_SESSION[$flashKey]) ?></div>
            <?php unset($_SESSION[$flashKey]); ?>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php if (!empty($_SESSION['account_restored_message'])): ?>
        <div class="alert alert-success">
            <?= Helper::escape($_SESSION['account_restored_message']) ?>
        </div>
        <?php unset($_SESSION['account_restored_message']); ?>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4 profile-header">
        <h2>Мой кабинет</h2>
        <div class="profile-header-actions">
            <?php if (Helper::isManager()): ?>
                <a href="<?= BASE_URL ?>manager" class="btn btn-info">
                    <i class="bi bi-speedometer2"></i> Панель менеджера
                </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>profile/earnings" class="btn btn-success">
                <i class="bi bi-cash-coin"></i> Мой заработок
            </a>
            <a href="<?= BASE_URL ?>profile/edit" class="btn btn-primary d-none d-md-inline-block">
                <i class="bi bi-pencil"></i> Редактировать профиль
            </a>
        </div>
    </div>
    <!-- Мои объявления -->
    <?php
    try {
        $userEvent = $userEvent ?? null;
        $userDate = $userDate ?? null;
        $userAds = $userAds ?? [];
        if (!is_array($userAds)) {
            $userAds = [];
        }

        $isDateExpired = false;
        if (!empty($userDate) && is_array($userDate) && isset($userDate['id'])) {
            if (!empty($userDate['date_time']) && strtotime($userDate['date_time']) < time()) {
                $isDateExpired = true;
            }
        }

        $hasPendingAd = false;
        $hasAdToPay = false;
        if (!empty($userAds)) {
            foreach ($userAds as $ad) {
                if (isset($ad['status']) && $ad['status'] === 'approved') {
                    $hasAdToPay = true;
                }
            }
            foreach ($userAds as $ad) {
                if (isset($ad['status']) && $ad['status'] === 'pending') {
                    $hasPendingAd = true;
                    break;
                }
            }
        }

        $hasActiveEvent = !empty($userEvent) && is_array($userEvent) && isset($userEvent['id']);
        $hasActiveDate = !empty($userDate) && is_array($userDate) && isset($userDate['id']) && !$isDateExpired;
        $hasAds = !empty($userAds);
    } catch (Exception $e) {
        $userEvent = null;
        $userDate = null;
        $userAds = [];
        $isDateExpired = false;
        $hasPendingAd = false;
        $hasAdToPay = false;
        $hasActiveEvent = false;
        $hasActiveDate = false;
        $hasAds = false;
    }
    ?>
    <div class="card mb-4 profile-card ads-section">
        <h5 class="card-title cabinet-card-head">
            <i class="bi bi-megaphone"></i> Мои объявления
        </h5>
        <div class="card-body">

            <div class="accordion profile-announcements-accordion" id="profileAnnouncementsAccordion">
                <!-- Мероприятия -->
                <div class="accordion-item">
                    <h2 class="accordion-header" id="eventsSectionHeading">
                        <button class="accordion-button collapsed py-3" type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#eventsSection"
                            aria-expanded="false"
                            aria-controls="eventsSection">
                            <span class="d-flex align-items-center gap-2 w-100">
                                <span class="announcement-icon"><i class="bi bi-calendar-event"></i></span>
                                <span>Создать мероприятие</span>
                                <?php if ($hasActiveEvent): ?>
                                    <?php if (($userEvent['status'] ?? '') === 'pending'): ?>
                                        <span class="badge bg-warning text-dark ms-auto me-2">На модерации</span>
                                    <?php elseif (($userEvent['status'] ?? '') === 'awaiting_payment'): ?>
                                        <span class="badge bg-primary ms-auto me-2">Ждёт оплаты</span>
                                    <?php else: ?>
                                        <span class="badge bg-info ms-auto me-2">Активно</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </span>
                        </button>
                    </h2>
                    <div id="eventsSection" class="accordion-collapse collapse" aria-labelledby="eventsSectionHeading" data-bs-parent="#profileAnnouncementsAccordion">
                        <div class="accordion-body">
                            <div class="mb-3">
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createEventModal" <?= $hasActiveEvent ? 'disabled' : '' ?>>
                                    <i class="bi bi-calendar-plus"></i> Создать мероприятие
                                </button>
                            </div>

                            <?php if ($hasActiveEvent): ?>
                                <?php
                                $eventStatus = $userEvent['status'] ?? 'pending';
                                $eventAlertClass = $eventStatus === 'pending' ? 'alert-warning' : 'alert-info';
                                $eventStatusLabel = $eventStatus === 'pending'
                                    ? 'На модерации'
                                    : ($eventStatus === 'awaiting_payment' ? 'Одобрено, ждёт оплаты' : 'Активное мероприятие');
                                ?>
                                <div class="alert <?= $eventAlertClass ?> d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-0">
                                    <div class="mb-2 mb-md-0">
                                        <strong><i class="bi bi-calendar-event"></i> <?= $eventStatusLabel ?>:</strong><br>
                                        <span class="ms-3"><?= Helper::escape($userEvent['title'] ?? '') ?></span>
                                        <?php if ($eventStatus === 'pending'): ?>
                                            <div class="mt-2 ms-3">
                                                <small class="text-muted"><i class="bi bi-hourglass-split"></i> Ожидает проверки модератором</small>
                                            </div>
                                        <?php elseif (!empty($userEvent['event_date']) && strtotime($userEvent['event_date']) >= time()): ?>
                                            <div class="mt-2 ms-3">
                                                <small class="text-muted d-block mb-1"><i class="bi bi-clock"></i> До дедлайна:</small>
                                                <div class="countdown-timer" data-deadline="<?= date('Y-m-d H:i:s', strtotime($userEvent['event_date'])) ?>" data-event-id="<?= $userEvent['id'] ?>">
                                                    <span class="badge bg-info">Загрузка...</span>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-flex gap-2 justify-content-end">
                                        <?php if ($eventStatus === 'awaiting_payment'): ?>
                                            <a href="<?= BASE_URL ?>events/pay?id=<?= (int)$userEvent['id'] ?>" class="btn btn-sm btn-success">
                                                <i class="bi bi-credit-card"></i> Оплатить и разместить мероприятие
                                            </a>
                                        <?php endif; ?>
                                        <a href="<?= BASE_URL ?>events/delete?id=<?= $userEvent['id'] ?>"
                                            class="btn btn-sm btn-danger"
                                            style="color: white;"
                                            onclick="return confirm('Удалить мероприятие?')">
                                            <i class="bi bi-trash"></i> Удалить
                                        </a>
                                    </div>
                                </div>
                            <?php else: ?>
                                <p class="text-muted text-center py-2 mb-0">
                                    <i class="bi bi-info-circle"></i> У вас пока нет активных мероприятий
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Свидания -->
                <div class="accordion-item">
                    <h2 class="accordion-header" id="datesSectionHeading">
                        <button class="accordion-button collapsed py-3" type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#datesSection"
                            aria-expanded="false"
                            aria-controls="datesSection">
                            <span class="d-flex align-items-center gap-2 w-100">
                                <span class="announcement-icon"><i class="bi bi-heart"></i></span>
                                <span>Создать свидание</span>
                                <?php if ($hasActiveDate): ?>
                                    <span class="badge bg-info ms-auto me-2">Активно</span>
                                <?php endif; ?>
                            </span>
                        </button>
                    </h2>
                    <div id="datesSection" class="accordion-collapse collapse" aria-labelledby="datesSectionHeading" data-bs-parent="#profileAnnouncementsAccordion">
                        <div class="accordion-body">
                            <div class="mb-3">
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createDateModal" <?= $hasActiveDate ? 'disabled' : '' ?>>
                                    <i class="bi bi-heart-fill"></i> Создать свидание
                                </button>
                            </div>

                            <?php if ($hasActiveDate): ?>
                                <div class="alert alert-info d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-0">
                                    <div class="mb-2 mb-md-0">
                                        <strong><i class="bi bi-heart"></i> Активное свидание:</strong><br>
                                        <span class="ms-3"><?= Helper::escape($userDate['title'] ?? '') ?></span>
                                        <?php if (!empty($userDate['date_time'])): ?>
                                            <div class="mt-2 ms-3">
                                                <small class="text-muted d-block mb-1"><i class="bi bi-clock"></i> До дедлайна:</small>
                                                <div class="countdown-timer" data-deadline="<?= date('Y-m-d H:i:s', strtotime($userDate['date_time'])) ?>" data-date-id="<?= $userDate['id'] ?>">
                                                    <span class="badge bg-info">Загрузка...</span>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <a href="<?= BASE_URL ?>dates/edit?id=<?= $userDate['id'] ?>"
                                            class="btn btn-sm btn-primary">
                                            <i class="bi bi-pencil"></i> Редактировать
                                        </a>
                                        <a href="<?= BASE_URL ?>dates/delete?id=<?= $userDate['id'] ?>"
                                            class="btn btn-sm btn-danger text__del"
                                            style="color: white;"
                                            onclick="return confirm('Удалить свидание?')">
                                            <i class="bi bi-trash"></i> Удалить
                                        </a>
                                    </div>
                                </div>
                            <?php else: ?>
                                <p class="text-muted text-center py-2 mb-0">
                                    <i class="bi bi-info-circle"></i> У вас пока нет активных свиданий
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Реклама -->
                <div class="accordion-item">
                    <h2 class="accordion-header" id="adsSectionHeading">
                        <button class="accordion-button collapsed py-3" type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#adsSection"
                            aria-expanded="false"
                            aria-controls="adsSection">
                            <span class="d-flex align-items-center gap-2 w-100">
                                <span class="announcement-icon"><i class="bi bi-badge-ad"></i></span>
                                <span>Подать рекламу</span>
                                <?php if ($hasAdToPay): ?>
                                    <span class="badge bg-primary ms-auto me-2">Ждёт оплаты</span>
                                <?php elseif ($hasPendingAd): ?>
                                    <span class="badge bg-warning text-dark ms-auto me-2">На модерации</span>
                                <?php elseif ($hasAds): ?>
                                    <span class="badge bg-secondary ms-auto me-2"><?= count($userAds) ?></span>
                                <?php endif; ?>
                            </span>
                        </button>
                    </h2>
                    <div id="adsSection" class="accordion-collapse collapse" aria-labelledby="adsSectionHeading" data-bs-parent="#profileAnnouncementsAccordion">
                        <div class="accordion-body">
                            <?php if ($hasPendingAd): ?>
                                <div class="alert alert-warning mb-3">
                                    <i class="bi bi-exclamation-triangle-fill"></i>
                                    <strong>У вас есть заявка на модерации.</strong> Дождитесь рассмотрения текущей заявки перед подачей новой.
                                </div>
                            <?php else: ?>
                                <div class="mb-3">
                                    <a href="<?= BASE_URL ?>ads/create" class="btn btn-primary">
                                        <i class="bi bi-plus-circle"></i> Подать рекламу
                                    </a>
                                </div>
                            <?php endif; ?>

                            <?php if ($hasAds): ?>
                                <div class="accordion" id="userAdsAccordion">
                    <?php foreach ($userAds as $ad): ?>
                        <?php if (!is_array($ad) || empty($ad['id'])) continue; ?>
                        <?php
                        $adId = (int)($ad['id'] ?? 0);
                        $adName = trim((string)($ad['advertiser_name'] ?? ''));
                        if ($adName === '') $adName = 'Без названия';

                        $statusClass = 'secondary';
                        $statusText = 'Ожидает';
                        $isRejected = false;
                        if (isset($ad['status'])) {
                            if ($ad['status'] === 'active') {
                                $statusClass = 'success';
                                $statusText = 'Активна';
                            } elseif ($ad['status'] === 'expired') {
                                $statusClass = 'danger';
                                $statusText = 'Истекла';
                            } elseif ($ad['status'] === 'pending') {
                                $statusClass = 'warning';
                                $statusText = 'На модерации';
                            } elseif ($ad['status'] === 'approved') {
                                $statusClass = 'primary';
                                $statusText = 'Одобрена, ждёт оплаты';
                            } elseif ($ad['status'] === 'rejected') {
                                $statusClass = 'danger';
                                $statusText = 'Отказано';
                                $isRejected = true;
                            }
                        }

                        $endDateTs = !empty($ad['end_date']) ? strtotime($ad['end_date']) : null;
                        $isExpired = $endDateTs ? ($endDateTs < time()) : false;
                        $isActive = isset($ad['status']) && $ad['status'] === 'active';
                        ?>

                        <div class="accordion-item">
                            <h2 class="accordion-header" id="adHeading<?= $adId ?>">
                                <button class="accordion-button collapsed py-2" type="button"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#adCollapse<?= $adId ?>"
                                    aria-expanded="false"
                                    aria-controls="adCollapse<?= $adId ?>">
                                    <div class="w-100 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-1 pe-1">
                                        <div class="d-flex align-items-center flex-wrap column-gap-2 row-gap-0">
                                            <div class="fw-semibold small"><?= Helper::escape($adName) ?></div>
                                            <?php if (!empty($ad['country'])): ?>
                                                <small class="text-muted d-flex align-items-center gap-1 lh-sm">
                                                    <i class="bi bi-geo-alt"></i>
                                                    <?= Helper::escape($ad['country']) ?>
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                        <div class="d-flex align-items-center gap-1 flex-wrap">
                                            <span class="badge bg-<?= $statusClass ?> small"><?= $statusText ?></span>
                                            <?php if (!empty($ad['end_date'])): ?>
                                                <small class="text-muted"><i class="bi bi-calendar-check"></i> <?= date('d.m.Y', strtotime($ad['end_date'])) ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </button>
                            </h2>

                            <div id="adCollapse<?= $adId ?>" class="accordion-collapse collapse" aria-labelledby="adHeading<?= $adId ?>">
                                <div class="accordion-body py-2">
                                    <div class="row g-2">
                                        <div class="col-12 col-md-6">
                                            <div class="p-2 border rounded bg-light h-100">
                                                <div class="fw-semibold small mb-1"><i class="bi bi-calendar-range"></i> Период</div>
                                                <div class="d-flex flex-column gap-1 small">
                                                    <?php if (!empty($ad['start_date'])): ?>
                                                        <div class="d-flex align-items-center gap-2">

                                                            <span class="text-muted">С:</span>
                                                            <span class="fw-semibold"><?= date('d.m.Y', strtotime($ad['start_date'])) ?></span>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if (!empty($ad['end_date'])): ?>
                                                        <div class="d-flex align-items-center gap-2">

                                                            <span class="text-muted">По:</span>
                                                            <span class="fw-semibold"><?= date('d.m.Y', strtotime($ad['end_date'])) ?></span>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if (empty($ad['start_date']) && empty($ad['end_date'])): ?>
                                                        <span class="text-muted">—</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-12 col-md-6">
                                            <div class="p-2 border rounded bg-light h-100">
                                                <div class="fw-semibold small mb-1"><i class="bi bi-hourglass-split"></i> Дедлайн</div>
                                                <?php if ($endDateTs): ?>
                                                    <div class="d-flex flex-column gap-1 small">
                                                        <small class="text-muted">
                                                            <i class="bi bi-calendar-check"></i> <?= date('d.m.Y H:i', $endDateTs) ?>
                                                        </small>
                                                        <?php if ($isActive && !$isExpired): ?>
                                                            <div>
                                                                <small class="text-muted d-block mb-1"><i class="bi bi-clock"></i> Осталось:</small>
                                                                <div class="countdown-timer" data-deadline="<?= date('Y-m-d H:i:s', $endDateTs) ?>" data-ad-id="<?= $adId ?>">
                                                                    <span class="badge bg-info">Загрузка...</span>
                                                                </div>
                                                            </div>
                                                        <?php elseif ($isExpired): ?>
                                                            <span class="badge bg-danger"><i class="bi bi-x-circle"></i> Истекла</span>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-muted">—</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <?php if ($isRejected && !empty($ad['rejection_reason'])): ?>
                                            <div class="col-12">
                                                <div class="alert alert-danger mb-2 py-2">
                                                    <div class="fw-semibold small mb-1">
                                                        <i class="bi bi-exclamation-triangle-fill"></i> Причина отказа:
                                                    </div>
                                                    <div class="small"><?= nl2br(Helper::escape($ad['rejection_reason'])) ?></div>
                                                </div>
                                            </div>
                                        <?php endif; ?>

                                        <div class="col-12">
                                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                                <div class="text-muted small">
                                                    <i class="bi bi-flag"></i> Страна: <span class="fw-semibold"><?= Helper::escape($ad['country'] ?? '—') ?></span>
                                                </div>
                                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                                    <?php if (($ad['status'] ?? '') === 'approved'): ?>
                                                        <a href="<?= BASE_URL ?>ads/pay?id=<?= $adId ?>"
                                                            class="btn btn-sm btn-success rounded-pill px-3 d-inline-flex align-items-center gap-2">
                                                            <i class="bi bi-credit-card"></i>
                                                            <span>Оплатить и разместить рекламу</span>
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php if ($isRejected): ?>
                                                        <a href="<?= BASE_URL ?>ads/create"
                                                            class="btn btn-sm btn-primary rounded-pill px-3 d-inline-flex align-items-center gap-2">
                                                            <i class="bi bi-pencil-square"></i>
                                                            <span>Исправить</span>
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php if (!empty($ad['image_path'])): ?>
                                                        <a href="<?= BASE_URL ?>ads/view?id=<?= $adId ?>"
                                                            class="btn btn-sm btn-outline-primary rounded-pill px-3 d-inline-flex align-items-center gap-2">
                                                            <i class="bi bi-eye"></i>
                                                            <span>Просмотр</span>
                                                        </a>
                                                    <?php endif; ?>
                                                    <button type="button"
                                                        class="btn btn-sm btn-outline-danger rounded-pill px-3 d-inline-flex align-items-center gap-2 delete-ad-btn"
                                                        data-ad-id="<?= $adId ?>"
                                                        data-ad-name="<?= htmlspecialchars($adName, ENT_QUOTES) ?>">
                                                        <i class="bi bi-trash"></i>
                                                        <span>Удалить</span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                                <p class="text-muted text-center py-2 mb-0">
                                    <i class="bi bi-info-circle"></i> У вас пока нет поданных реклам
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- На мобильных кнопка стоит под объявлениями, на десктопе — в шапке -->
    <a href="<?= BASE_URL ?>profile/edit" class="btn btn-primary w-100 mb-4 d-md-none cabinet-edit-btn">
        <i class="bi bi-pencil"></i> Редактировать профиль
    </a>

    <!-- Ползунок заполняемости профиля -->
    <?php
    // Рассчитываем процент заполняемости
    $completion = 0;
    $maxCompletion = 100;

    if (!empty($user['gender'])) $completion += 20; // Пол - 20%
    if (!empty($user['age'])) $completion += 20; // Возраст - 20%
    if (!empty($user['country'])) $completion += 15; // Страна - 15%
    if (!empty($user['city'])) $completion += 15; // Город - 15%
    if (count($photos) >= MIN_PHOTOS) $completion += 20; // Фото - 20%
    if (!empty($user['about'])) $completion += 10; // О себе - 10%

    // Определяем цвет ползунка в зависимости от заполняемости
    $progressColor = 'bg-profile-primary';
    if ($completion < 50) {
        $progressColor = 'bg-danger';
    } elseif ($completion < 80) {
        $progressColor = 'bg-warning';
    }
    ?>

    <div class="card mb-4 profile-card progress-section">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title mb-0">Заполненность профиля</h5>
                <span class="badge <?= $progressColor ?> fs-6"><?= $completion ?>%</span>
            </div>
            <div class="progress" style="height: 25px;">
                <div class="progress-bar <?= $progressColor ?> progress-bar-striped progress-bar-animated"
                    role="progressbar"
                    style="width: <?= $completion ?>%"
                    aria-valuenow="<?= $completion ?>"
                    aria-valuemin="0"
                    aria-valuemax="100">
                    <span class="position-relative" style="z-index: 1;"><?= $completion ?>%</span>
                </div>
            </div>
            <?php if ($completion < 100): ?>
                <!-- <small class="text-muted mt-2 d-block">
                    Для полного заполнения профиля добавьте:
                    <?php
                    $missing = [];
                    if (empty($user['gender'])) $missing[] = 'пол';
                    if (empty($user['age'])) $missing[] = 'возраст';
                    if (empty($user['country'])) $missing[] = 'страну';
                    if (empty($user['city'])) $missing[] = 'город';
                    if (count($photos) < MIN_PHOTOS) $missing[] = 'фотографии (минимум ' . MIN_PHOTOS . ')';
                    if (empty($user['about'])) $missing[] = 'информацию о себе';
                    echo implode(', ', $missing);
                    ?>
                </small> -->
            <?php else: ?>
                <small class="text-success mt-2 d-block">
                    <i class="bi bi-check-circle"></i> Профиль полностью заполнен!
                </small>
            <?php endif; ?>
        </div>
    </div>

    <!-- Проверка заполненности профиля -->
    <?php
    $userModel = new User();
    $profileComplete = $userModel->isProfileComplete(Helper::getUserId());

    // Показываем сообщение из сессии, если есть
    if (isset($_SESSION['profile_incomplete_message'])) {
        $incompleteMessage = $_SESSION['profile_incomplete_message'];
        unset($_SESSION['profile_incomplete_message']);
    }
    ?>

    <?php if (!$profileComplete || isset($incompleteMessage)): ?>
        <div class="alert alert-danger mb-4">
            <h5 class="mb-3"><i class="bi bi-exclamation-triangle-fill"></i> Профиль не заполнен</h5>
            <?php if (isset($incompleteMessage)): ?>
                <p class="mb-3"><strong><?= Helper::escape($incompleteMessage) ?></strong></p>
            <?php else: ?>
                <p class="mb-2"><strong>Для использования всех функций приложения необходимо заполнить профиль:</strong></p>
            <?php endif; ?>

            <ul class="mb-3">
                <?php if (empty($user['full_name'])): ?><li>Указать ФИО</li><?php endif; ?>
                <?php if (empty($user['gender'])): ?><li>Указать свой пол</li><?php endif; ?>
                <?php if (empty($user['age'])): ?><li>Указать возраст</li><?php endif; ?>
                <?php if (empty($user['marital_status'])): ?><li>Указать семейный статус</li><?php endif; ?>
                <?php if (empty($user['country'])): ?><li>Указать страну</li><?php endif; ?>
                <?php if (empty($user['city'])): ?><li>Указать город</li><?php endif; ?>
            </ul>
            <p class="mb-0">
                <strong>Без заполнения профиля вы не сможете отправлять сообщения, создавать свидания и мероприятия.</strong>
            </p>
            <p class="mb-0 mt-2">
                <a href="<?= BASE_URL ?>profile/edit" class="btn btn-warning">
                    <i class="bi bi-pencil"></i> Заполнить профиль
                </a>
            </p>
        </div>
    <?php endif; ?>

    <!-- Информация о пользователе -->
    <div class="card mb-4 profile-card info-card">
        <h5 class="card-title cabinet-card-head">
            <i class="bi bi-person"></i> Информация
        </h5>
        <div class="card-body info-section">
            <dl class="info-list">
            <?php if (!empty($user['full_name'])): ?>
                <div class="info-row"><dt>ФИО</dt><dd><?= Helper::escape($user['full_name']) ?></dd></div>
            <?php endif; ?>
            <div class="info-row"><dt>Email</dt><dd><?= Helper::escape($user['email']) ?></dd></div>
            <div class="info-row"><dt>Пол</dt><dd><?= $user['gender'] === 'male' ? 'Мужской' : ($user['gender'] === 'female' ? 'Женский' : 'Не указан') ?></dd></div>
            <div class="info-row"><dt>Возраст</dt><dd><?= $user['age'] ?? 'Не указан' ?></dd></div>
            <div class="info-row"><dt>Страна</dt><dd><?= Helper::escape($user['country'] ?? 'Не указана') ?></dd></div>
            <?php
            $city = $user['city'] ?? 'Не указан';
            if ($city !== 'Не указан') {
                // Универсальная обработка названий типа "Название городская администрация"
                if (preg_match('/^(.+?)(?:ская|ая)\s+городская\s+администрация$/iu', $city, $matches)) {
                    $cityName = trim($matches[1]);

                    // Специальные случаи для известных городов
                    $specialCases = [
                        'Карагандин' => 'Караганда',
                        'Алматин' => 'Алматы',
                        'Астанин' => 'Астана',
                        'Шымкент' => 'Шымкент',
                    ];

                    // Проверяем специальные случаи
                    if (isset($specialCases[$cityName])) {
                        $city = $specialCases[$cityName];
                    } else {
                        // Универсальное преобразование: убираем "ин" в конце, если есть
                        $city = preg_replace('/ин$/', '', $cityName);
                        // Если после преобразования получилась пустая строка, оставляем оригинал
                        if (empty($city)) {
                            $city = $user['city'];
                        }
                    }
                }
            }
            ?>
            <div class="info-row"><dt>Город</dt><dd><?= Helper::escape($city) ?></dd></div>
            <?php if (!empty($user['about'])): ?>
                <div class="info-row info-row-about"><dt>О себе</dt><dd><?= Helper::escape($user['about']) ?></dd></div>
            <?php endif; ?>
            </dl>
            <?php if ($user['age_changes_count'] > 0): ?>
                <p class="info-note"><i class="bi bi-info-circle"></i> Возраст изменен <?= $user['age_changes_count'] ?> раз(а) из 2 возможных</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Фотографии -->
    <div class="card mb-4 profile-card">
        <div class="card-body">
            <h5 class="card-title photos-title">
                <i class="bi bi-images"></i> Фотографии
            </h5>

            <?php if (count($photos) > 0): ?>
                <div class="photos-grid">
                    <?php foreach ($photos as $photo): ?>
                        <div class="photo-item position-relative">
                            <img src="<?= BASE_URL . UPLOAD_DIR . 'photos/' . $photo['photo'] ?>"
                                class="img-fluid"
                                alt="Фото профиля">
                            <a href="<?= BASE_URL ?>profile/deletePhoto?id=<?= $photo['id'] ?>"
                                class="btn  btn-sm btn-danger text__del position-absolute top-0 end-0 m-2"
                                onclick="return confirm('Удалить эту фотографию?')"
                                title="Удалить фотографию">
                                <i class="bi bi-trash" style="color: white;"></i>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-muted text-center py-4">
                    <i class="bi bi-image" style="font-size: 2rem;"></i><br>
                    Фотографии не загружены
                </p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Модальное окно для создания мероприятия -->
    <div class="modal fade" id="createEventModal" tabindex="-1" aria-labelledby="createEventModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="createEventModalLabel">Создать мероприятие</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if ($userEvent): ?>
                        <div class="alert alert-warning mb-0">
                            <i class="bi bi-exclamation-triangle"></i>
                            <p class="mb-0 mt-2">
                                Название: <?= Helper::escape($userEvent['title']) ?>
                                <?php if (($userEvent['status'] ?? '') === 'pending'): ?>
                                    <br><small class="text-muted">Статус: на модерации</small>
                                <?php elseif (($userEvent['status'] ?? '') === 'awaiting_payment'): ?>
                                    <br><small class="text-muted">Статус: одобрено, ждёт оплаты</small>
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <p>Вы будете перенаправлены на страницу создания мероприятия.</p>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                    <?php if (!$userEvent): ?>
                        <a href="<?= BASE_URL ?>events/create" class="btn btn-primary">
                            <i class="bi bi-calendar-plus"></i> Создать мероприятие
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Модальное окно для создания свидания -->
    <div class="modal fade" id="createDateModal" tabindex="-1" aria-labelledby="createDateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="createDateModalLabel">Создать свидание</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if ($userDate): ?>
                        <div class="alert alert-warning mb-0">
                            <i class="bi bi-exclamation-triangle"></i>

                            <p class="mb-0 mt-2">Заголовок: <?= Helper::escape($userDate['title']) ?></p>
                        </div>
                    <?php else: ?>
                        <p>Вы будете перенаправлены на страницу создания свидания.</p>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                    <?php if (!$userDate): ?>
                        <a href="<?= BASE_URL ?>dates/create" class="btn btn-primary">
                            <i class="bi bi-heart-fill"></i> Создать свидание
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Обработчик для удаления рекламы через делегирование событий
        document.body.addEventListener('click', function(e) {
            // Проверяем, была ли нажата кнопка удаления или её дочерний элемент
            const deleteBtn = e.target.closest('.delete-ad-btn');

            if (deleteBtn) {
                e.preventDefault();
                e.stopPropagation();

                const adId = deleteBtn.getAttribute('data-ad-id');
                const adName = deleteBtn.getAttribute('data-ad-name');

                console.log('Удаление рекламы:', {
                    adId,
                    adName
                });

                if (confirm('Вы уверены, что хотите удалить рекламу "' + adName + '"?\n\nЭто действие нельзя отменить.')) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '<?= BASE_URL ?>ads/delete';
                    form.style.display = 'none';

                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'ad_id';
                    input.value = adId;
                    form.appendChild(input);

                    document.body.appendChild(form);
                    console.log('Отправка формы для удаления рекламы ID:', adId);
                    form.submit();
                }
            }
        });

        let expiredCleanupInProgress = false;

        function updateCountdown() {
            const timers = document.querySelectorAll('.countdown-timer');

            timers.forEach(function(timer) {
                const deadline = new Date(timer.getAttribute('data-deadline')).getTime();
                const now = new Date().getTime();
                const distance = deadline - now;

                if (distance < 0) {
                    timer.innerHTML = '<span class="badge bg-danger">Истекло</span>';

                    // Защита от множественных запросов и бесконечной перезагрузки
                    if (expiredCleanupInProgress) return;

                    // Проверяем, не было ли уже перезагрузки
                    const reloadKey = 'expired_reload_' + timer.getAttribute('data-date-id');
                    if (sessionStorage.getItem(reloadKey)) {
                        // Уже пытались перезагрузить - просто скрываем блок
                        const parentAlert = timer.closest('.alert');
                        if (parentAlert) parentAlert.style.display = 'none';
                        sessionStorage.removeItem(reloadKey);
                        return;
                    }

                    expiredCleanupInProgress = true;
                    sessionStorage.setItem(reloadKey, '1');

                    // Вызываем AJAX для удаления просроченных свиданий из базы
                    fetch(BASE_URL + 'dates/deleteExpired', {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    }).then(function(response) {
                        return response.json();
                    }).then(function(data) {
                        if (data.success) {
                            // Перезагружаем страницу после успешного удаления
                            window.location.reload();
                        } else {
                            // При ошибке скрываем блок
                            const parentAlert = timer.closest('.alert');
                            if (parentAlert) parentAlert.style.display = 'none';
                            sessionStorage.removeItem(reloadKey);
                        }
                    }).catch(function() {
                        // При ошибке скрываем блок
                        const parentAlert = timer.closest('.alert');
                        if (parentAlert) parentAlert.style.display = 'none';
                        sessionStorage.removeItem(reloadKey);
                    });
                    return;
                }

                const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);

                let timeString = '';
                if (days > 0) {
                    timeString += days + ' дн. ';
                }
                if (hours > 0 || days > 0) {
                    timeString += hours + ' ч. ';
                }
                if (minutes > 0 || hours > 0 || days > 0) {
                    timeString += minutes + ' мин. ';
                }
                timeString += seconds + ' сек.';

                let badgeClass = 'bg-success';
                if (distance < 3600000) { // Меньше часа
                    badgeClass = 'bg-danger';
                } else if (distance < 86400000) { // Меньше суток
                    badgeClass = 'bg-warning';
                }

                timer.innerHTML = '<span class="badge ' + badgeClass + '">' + timeString + '</span>';
            });
        }

        // Обновляем счетчик каждую секунду
        updateCountdown();
        setInterval(updateCountdown, 1000);

        // Функция для сжатия изображения (максимально оптимизированная версия)
        function compressImage(file, maxWidth = 1024, maxHeight = 1024, quality = 0.7) {
            return new Promise((resolve, reject) => {
                // Если файл маленький (меньше 2MB), не сжимаем
                if (file.size < 2 * 1024 * 1024) {
                    resolve(file);
                    return;
                }

                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = new Image();
                    img.onload = function() {
                        const canvas = document.createElement('canvas');
                        let width = img.width;
                        let height = img.height;

                        // Вычисляем новые размеры с сохранением пропорций
                        if (width > maxWidth || height > maxHeight) {
                            if (width > height) {
                                if (width > maxWidth) {
                                    height = Math.round((height * maxWidth) / width);
                                    width = maxWidth;
                                }
                            } else {
                                if (height > maxHeight) {
                                    width = Math.round((width * maxHeight) / height);
                                    height = maxHeight;
                                }
                            }
                        }

                        canvas.width = width;
                        canvas.height = height;

                        const ctx = canvas.getContext('2d');
                        // Используем быстрое сглаживание для максимальной скорости
                        ctx.imageSmoothingEnabled = true;
                        ctx.imageSmoothingQuality = 'low';
                        ctx.drawImage(img, 0, 0, width, height);

                        // Конвертируем в Blob с качеством
                        canvas.toBlob(function(blob) {
                            if (blob) {
                                // Если сжатый файл больше оригинала, используем оригинал
                                if (blob.size >= file.size) {
                                    resolve(file);
                                } else {
                                    // Создаем новый File объект с оригинальным именем
                                    const compressedFile = new File([blob], file.name, {
                                        type: 'image/jpeg',
                                        lastModified: Date.now()
                                    });
                                    resolve(compressedFile);
                                }
                            } else {
                                reject(new Error('Ошибка сжатия изображения'));
                            }
                        }, 'image/jpeg', quality);
                    };
                    img.onerror = function() {
                        reject(new Error('Ошибка загрузки изображения'));
                    };
                    img.src = e.target.result;
                };
                reader.onerror = function() {
                    reject(new Error('Ошибка чтения файла'));
                };
                reader.readAsDataURL(file);
            });
        }

        // Обработчик отправки формы с фотографиями
        const photoForm = document.getElementById('photoUploadForm');
        if (photoForm) {
            photoForm.addEventListener('submit', async function(e) {
                e.preventDefault();

                const fileInput = document.getElementById('photos');
                const uploadBtn = document.getElementById('uploadBtn');
                const statusDiv = document.getElementById('compressionStatus');

                if (!fileInput.files || fileInput.files.length === 0) {
                    return;
                }

                // Отключаем кнопку и показываем статус
                uploadBtn.disabled = true;
                uploadBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Обработка...';
                statusDiv.style.display = 'block';
                const compressionText = document.getElementById('compressionText');
                const compressionProgress = document.getElementById('compressionProgress');
                const progressBar = compressionProgress.querySelector('.progress-bar');

                try {
                    const files = Array.from(fileInput.files);
                    const totalFiles = files.length;

                    // Показываем прогресс-бар
                    compressionProgress.style.display = 'block';
                    compressionText.textContent = `Подготовка ${totalFiles} файлов...`;

                    // Функция для параллельной обработки с ограничением
                    async function processFilesInBatches(files, batchSize = 3) {
                        const results = [];
                        let processed = 0;

                        for (let i = 0; i < files.length; i += batchSize) {
                            const batch = files.slice(i, i + batchSize);

                            // Обрабатываем батч параллельно
                            const batchPromises = batch.map(async (file, index) => {
                                // Проверяем, является ли файл изображением
                                if (!file.type.startsWith('image/')) {
                                    return file;
                                }

                                try {
                                    const compressedFile = await compressImage(file);
                                    processed++;
                                    // Обновляем прогресс
                                    const progress = Math.round((processed / totalFiles) * 100);
                                    progressBar.style.width = progress + '%';
                                    compressionText.textContent = `Обработка ${processed} из ${totalFiles}...`;
                                    return compressedFile;
                                } catch (error) {
                                    console.error('Ошибка сжатия файла ' + file.name + ':', error);
                                    processed++;
                                    const progress = Math.round((processed / totalFiles) * 100);
                                    progressBar.style.width = progress + '%';
                                    compressionText.textContent = `Обработка ${processed} из ${totalFiles}...`;
                                    // Если не удалось сжать, используем оригинальный файл
                                    return file;
                                }
                            });

                            const batchResults = await Promise.all(batchPromises);
                            results.push(...batchResults);
                        }

                        return results;
                    }

                    // Обрабатываем файлы параллельно батчами
                    const compressedFiles = await processFilesInBatches(files, 3);

                    // Обновляем статус перед отправкой
                    compressionText.textContent = 'Отправка на сервер...';
                    progressBar.style.width = '100%';

                    // Создаем новую FormData с сжатыми файлами
                    const formData = new FormData();
                    compressedFiles.forEach((file) => {
                        formData.append('photos[]', file);
                    });

                    // Отправляем сжатые файлы
                    const response = await fetch(photoForm.action, {
                        method: 'POST',
                        body: formData
                    });

                    if (response.ok) {
                        // Перезагружаем страницу для отображения новых фотографий
                        window.location.reload();
                    } else {
                        alert('Ошибка при загрузке фотографий. Попробуйте еще раз.');
                        uploadBtn.disabled = false;
                        uploadBtn.innerHTML = '<i class="bi bi-upload"></i> Загрузить';
                        statusDiv.style.display = 'none';
                    }
                } catch (error) {
                    console.error('Ошибка:', error);
                    alert('Произошла ошибка при обработке фотографий. Попробуйте еще раз.');
                    uploadBtn.disabled = false;
                    uploadBtn.innerHTML = '<i class="bi bi-upload"></i> Загрузить';
                    statusDiv.style.display = 'none';
                }
            });
        }
    });
</script>

<?php
$content = ob_get_clean();
$title = 'Личный кабинет';
include __DIR__ . '/../layout.php';
?>