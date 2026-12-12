<?php

/**
 * ПЛАТФОРМА
 * Показывает фотографии пользователей
 */

// Подключаем базовый шаблон
ob_start();
?>

<div class="mobile-page-container ny-winter-page">
    <!-- Новогодний падающий снег -->
    <canvas id="ny-snow-canvas" class="ny-snow-canvas" aria-hidden="true"></canvas>

    <!-- Пролетающий Дед Мороз на санях с оленем (без текста) -->
    <div class="ny-santa-flight" id="ny-santa-flight" aria-hidden="true">
        <svg viewBox="0 0 220 78" xmlns="http://www.w3.org/2000/svg">
            <!-- Звёздный след -->
            <circle cx="10" cy="48" r="2.2" fill="#fde047" opacity="0.7" />
            <circle cx="22" cy="43" r="1.6" fill="#fef08a" opacity="0.85" />
            <circle cx="33" cy="52" r="2.4" fill="#38bdf8" opacity="0.7" />
            <!-- Мешок с подарками -->
            <ellipse cx="52" cy="36" rx="14" ry="13" fill="#991b1b" />
            <rect x="44" y="25" width="7" height="7" rx="1.5" fill="#fde047" transform="rotate(-12 44 25)" />
            <rect x="53" y="22" width="7" height="7" rx="1.5" fill="#38bdf8" transform="rotate(10 53 22)" />
            <!-- Дед Мороз в санях -->
            <path d="M62 28 C62 18 76 18 78 28 L80 44 L60 44 Z" fill="#dc2626" />
            <circle cx="70" cy="18" r="7" fill="#fed7aa" />
            <path d="M63 20 Q70 31 77 20 Q74 26 70 27 Q66 26 63 20 Z" fill="#ffffff" />
            <path d="M62 15 Q70 3 79 14 L77 16 L63 16 Z" fill="#dc2626" />
            <rect x="62" y="14" width="17" height="3.5" rx="1.7" fill="#ffffff" />
            <circle cx="79" cy="10" r="2.6" fill="#ffffff" />
            <!-- Сани -->
            <path d="M36 42 L88 42 Q94 42 92 52 L42 52 Q36 52 36 42 Z" fill="#b91c1c" stroke="#fbbf24" stroke-width="2" />
            <path d="M30 58 Q64 62 100 54 Q106 52 108 46" fill="none" stroke="#fde047" stroke-width="3" stroke-linecap="round" />
            <line x1="48" y1="52" x2="48" y2="58" stroke="#fde047" stroke-width="2" />
            <line x1="80" y1="52" x2="80" y2="57" stroke="#fde047" stroke-width="2" />
            <!-- Упряжь -->
            <path d="M92 44 Q122 46 150 38" fill="none" stroke="#fde047" stroke-width="1.6" stroke-dasharray="3 2" />
            <!-- Олень -->
            <ellipse cx="164" cy="40" rx="15" ry="9" fill="#92400e" />
            <path d="M174 35 L182 22 L192 24 L184 36 Z" fill="#92400e" />
            <circle cx="190" cy="24" r="6" fill="#b45309" />
            <!-- Нос Рудольфа -->
            <circle class="ny-rudolph-nose" cx="196" cy="25" r="2.8" fill="#ef4444" />
            <!-- Рога -->
            <path d="M186 19 L182 8 M184 13 L179 11 M189 18 L192 7 M190 12 L195 10" stroke="#fde68a" stroke-width="1.8" stroke-linecap="round" />
            <!-- Ноги оленя в прыжке -->
            <path d="M154 46 L142 57 M159 47 L153 60 M172 46 L186 54 M176 44 L194 48" stroke="#78350f" stroke-width="3" stroke-linecap="round" />
        </svg>
    </div>

    <!-- Кнопка "Добавить на экран Домой" (только для телефонов) -->
    <div class="mobile-only pwa-fab">
        <span class="ny-fab-hat" aria-hidden="true"></span>
        <button type="button"
            class="pwa-install-trigger pwa-fab-btn"
            id="pwa-install-trigger-platform"
            aria-label="Добавить на экран Домой"
            title="Добавить на экран Домой">
            <span class="pwa-fab-icon" aria-hidden="true">
                <i class="bi bi-phone"></i>
                <i class="bi bi-plus-lg pwa-fab-plus"></i>
            </span>
            <span class="pwa-fab-label">На экран</span>
        </button>
    </div>

    <!-- Рекламный баннер -->
    <style>
        @keyframes sparkle {

            0%,
            100% {
                opacity: 0.2;
                transform: scale(1);
            }

            50% {
                opacity: 0.5;
                transform: scale(1.2);
            }
        }

        /* Стили для рекламного слайдера */
        .ad-carousel-container {
            margin-bottom: 20px;
            animation: fadeInUp 0.6s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
        }

        /* Премиум рекламный слайдер с мягкими тенями и градиентными бордерами */
        .ad-carousel {
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow:
                0 10px 30px -10px rgba(102, 126, 234, 0.15),
                0 1px 3px rgba(0, 0, 0, 0.05);
            position: relative;
            border: 1px solid rgba(102, 126, 234, 0.15);
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .ad-carousel:hover {
            box-shadow:
                0 20px 40px -15px rgba(102, 126, 234, 0.25),
                0 4px 12px rgba(0, 0, 0, 0.05);
            border-color: rgba(102, 126, 234, 0.35);
        }

        .ad-carousel .carousel-inner {
            border-radius: 16px;
            overflow: hidden;
            margin: 0;
            background: #fff;
        }

        .ad-carousel-item {
            position: relative;
            cursor: pointer;
        }

        .ad-banner-content {
            position: relative;
        }

        .ad-banner-image-wrapper {
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 7;
            height: auto;
            overflow: hidden;
            background: linear-gradient(135deg, #e0e6ed 0%, #f4f6f9 100%);
            box-sizing: border-box;
        }

        .ad-banner-image {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            max-height: none;
            object-fit: contain;
            object-position: center center;
            display: block;
        }

        .ad-banner-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to bottom, rgba(0, 0, 0, 0.2) 0%, rgba(0, 0, 0, 0) 40%, rgba(0, 0, 0, 0.1) 100%);
            pointer-events: none;
            transition: opacity 0.3s ease;
        }

        .ad-banner-badge {
            position: absolute;
            top: 14px;
            right: 14px;
            background: rgba(0, 0, 0, 0.45);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            color: #ffffff;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 6px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 3;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .ad-banner-badge i {
            font-size: 11px;
            color: #fbbf24;
            animation: megaphonePulse 1.5s ease-in-out infinite;
        }

        @keyframes megaphonePulse {

            0%,
            100% {
                transform: scale(1) rotate(0deg);
            }

            50% {
                transform: scale(1.2) rotate(-10deg);
            }
        }

        /* Рука: позиция через JS (--hand-left / --hand-top) по центру текста ссылки */
        .ad-click-indicator {
            position: absolute;
            left: var(--hand-left, 0);
            top: var(--hand-top, 0);
            z-index: 10;
            width: var(--hand-width, 48px);
            height: var(--hand-height, 64px);
            pointer-events: none;
        }

        .ad-click-indicator__motion {
            position: relative;
            width: 100%;
            height: 100%;
            transform-origin: var(--hand-origin-x, 50%) var(--hand-origin-y, 20%);
        }

        .ad-click-indicator.is-playing .ad-click-indicator__motion {
            animation: handTapFromBottom 2.5s ease-in-out 1 forwards;
        }

        .ad-click-indicator__hand {
            display: block;
            width: 100%;
            height: 100%;
            position: relative;
            z-index: 1;
            object-fit: contain;
            object-position: center bottom;
            filter: drop-shadow(0 2px 8px rgba(0, 0, 0, 0.25));
            user-select: none;
            pointer-events: none;
        }

        /* Волна нажатия (на <img> псевдоэлементы не работают — отдельный span) */
        .ad-click-indicator__ripple {
            position: absolute;
            left: var(--ripple-left, 50%);
            top: var(--ripple-top, 20%);
            width: 14px;
            height: 14px;
            margin: -7px 0 0 -7px;
            border-radius: 50%;
            z-index: 2;
            pointer-events: none;
            box-shadow:
                0 0 0 0 rgba(102, 126, 234, 0.65),
                0 0 0 0 rgba(102, 126, 234, 0.45),
                0 0 0 0 rgba(102, 126, 234, 0.25);
        }

        .ad-click-indicator.is-playing .ad-click-indicator__ripple {
            animation: rippleWaveCta 2.5s ease-in-out 1 forwards;
        }

        /* Подсветка ссылки в момент «клика» */
        .ad-banner-cta.is-hand-pressing .ad-banner-cta-label {
            display: inline-block;
            animation: ctaTapPress 2.5s ease-in-out 1 forwards;
        }

        @keyframes ctaTapPress {

            0%,
            32% {
                transform: scale(1);
                color: #6b7280;
            }

            38% {
                transform: scale(0.96);
                color: #667eea;
            }

            46% {
                transform: scale(1);
                color: #667eea;
            }

            58%,
            100% {
                transform: scale(1);
                color: #6b7280;
            }
        }

        @keyframes rippleWaveCta {

            0%,
            34% {
                box-shadow:
                    0 0 0 0 rgba(102, 126, 234, 0),
                    0 0 0 0 rgba(102, 126, 234, 0),
                    0 0 0 0 rgba(102, 126, 234, 0);
            }

            38% {
                box-shadow:
                    0 0 0 6px rgba(102, 126, 234, 0.55),
                    0 0 0 14px rgba(102, 126, 234, 0.35),
                    0 0 0 22px rgba(102, 126, 234, 0.15);
            }

            52% {
                box-shadow:
                    0 0 0 32px rgba(102, 126, 234, 0),
                    0 0 0 48px rgba(102, 126, 234, 0),
                    0 0 0 64px rgba(102, 126, 234, 0);
            }

            100% {
                box-shadow:
                    0 0 0 0 rgba(102, 126, 234, 0),
                    0 0 0 0 rgba(102, 126, 234, 0),
                    0 0 0 0 rgba(102, 126, 234, 0);
            }
        }

        @keyframes handTapFromBottom {
            0% {
                transform: translateY(var(--hand-travel-y, 34px));
                opacity: 0;
            }

            24% {
                transform: translateY(var(--hand-press-y, -26px));
                opacity: 1;
            }

            36% {
                transform: translateY(calc(var(--hand-press-y, -26px) - 8px)) scale(0.94);
                opacity: 1;
            }

            46% {
                transform: translateY(var(--hand-press-y, -26px)) scale(1);
                opacity: 1;
            }

            70% {
                transform: translateY(var(--hand-press-y, -26px));
                opacity: 1;
            }

            100% {
                transform: translateY(var(--hand-travel-y, 34px));
                opacity: 0;
            }
        }

        .carousel-item:not(.active) .ad-click-indicator,
        .ad-click-indicator.is-done {
            visibility: hidden;
        }

        .ad-banner-placeholder {
            width: 100%;
            height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #e0e6ed 0%, #f4f6f9 100%);
            color: #94a3b8;
            border-radius: 16px;
        }

        .ad-banner-placeholder i {
            font-size: 48px;
        }

        .ad-banner-footer {
            position: relative;
            min-height: 52px;
            box-sizing: border-box;
            padding: 10px 18px 12px;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-top: 1px solid rgba(102, 126, 234, 0.1);
            transition: background-color 0.3s ease;
            overflow: visible;
        }

        .ad-carousel-item:hover .ad-banner-footer {
            background-color: #fbfcfe;
        }

        .ad-banner-info-left {
            display: flex;
            flex-direction: column;
            gap: 2px;
            text-align: left;
        }

        .ad-banner-name {
            font-size: 15px;
            font-weight: 700;
            color: #1f2937;
            letter-spacing: -0.2px;
            line-height: 1.2;
            transition: color 0.3s ease;
        }

        .ad-carousel-item:hover .ad-banner-name {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .ad-banner-cta {
            position: relative;
            z-index: 2;
            font-size: 12px;
            font-weight: 500;
            color: #6b7280;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding-right: 8px;
            padding-bottom: 14px;
            overflow: visible;
        }

        .ad-banner-action-btn {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .ad-banner-icon {
            font-size: 24px;
            color: #667eea;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .ad-carousel-item:hover .ad-banner-icon {
            transform: scale(1.15) rotate(5deg);
        }

        /* Улучшенные кнопки навигации (показываются при наведении) */
        .ad-carousel .carousel-control-prev,
        .ad-carousel .carousel-control-next {
            display: flex !important;
            width: 40px;
            height: 40px;
            top: 40%;
            transform: translateY(-50%);
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            margin: 0 12px;
            opacity: 0;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            z-index: 5;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .ad-carousel-container:hover .ad-carousel .carousel-control-prev,
        .ad-carousel-container:hover .ad-carousel .carousel-control-next {
            opacity: 1;
        }

        .ad-carousel .carousel-control-prev:hover,
        .ad-carousel .carousel-control-next:hover {
            background: rgba(255, 255, 255, 0.4);
            transform: translateY(-50%) scale(1.08);
            color: #ffffff;
        }

        .ad-carousel .carousel-control-prev-icon,
        .ad-carousel .carousel-control-next-icon {
            width: 18px;
            height: 18px;
            filter: drop-shadow(0 1px 2px rgba(0, 0, 0, 0.1));
        }

        /* Стили для секции чатов */
        .conversations-section {
            margin-bottom: 24px;
            padding: 0;
            padding-bottom: 20px;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.03) 0%, rgba(118, 75, 162, 0.03) 100%);
            border-radius: 20px;
            border: 1px solid rgba(102, 126, 234, 0.1);
            animation: fadeInUp 0.6s ease-out;
            position: relative;
            overflow: hidden;
        }

        .conversations-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg,
                    #667eea 0%,
                    #764ba2 25%,
                    #f093fb 50%,
                    #4facfe 75%,
                    #00f2fe 100%);
            background-size: 200% 100%;
            animation: gradientMove 3s ease infinite;
        }

        @keyframes gradientMove {

            0%,
            100% {
                background-position: 0% 50%;
            }

            50% {
                background-position: 100% 50%;
            }
        }

        .conversations-section h5 {
            font-size: 20px;
            font-weight: 800;
            color: #1a1a1a;
            margin-bottom: 16px;
            padding: 0 8px;
            display: flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            position: relative;
            z-index: 1;
        }

        .conversations-section h5 i {
            font-size: 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                transform: scale(1);
                opacity: 1;
            }

            50% {
                transform: scale(1.1);
                opacity: 0.8;
            }
        }

        /* Стили для заголовка чатов в стиле date_chat.php */
        .chat-page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 12px 16px;
            border-bottom: 1px solid #e0e0e0;
            flex-shrink: 0;
            position: relative;
            z-index: 100;
            overflow: visible;
            margin: 0 !important;
            width: 100%;
            border-radius: 20px 20px 0 0;
            margin-bottom: 0;
        }

        .chat-page-header .d-flex {
            display: flex !important;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            overflow: visible;
        }

        .chat-page-header h2,
        .chat-page-header h4 {
            margin: 0;
            font-size: 18px;
            color: white;
        }

        .chat-page-header h2 i,
        .chat-page-header h4 i {
            color: white;
            margin-right: 8px;
        }

        .chat-page-header .btn {
            display: inline-flex !important;
            visibility: visible !important;
            opacity: 1 !important;
            z-index: 101;
            position: relative;
            flex-shrink: 0;
        }

        .conversations-list {
            display: flex;
            gap: 12px;
            overflow-x: auto;
            padding: 8px;
            scrollbar-width: thin;
            scrollbar-color: rgba(102, 126, 234, 0.4) rgba(102, 126, 234, 0.1);
            position: relative;
            z-index: 1;
        }

        .conversations-list::-webkit-scrollbar {
            height: 8px;
        }

        .conversations-list::-webkit-scrollbar-track {
            background: rgba(102, 126, 234, 0.1);
            border-radius: 10px;
        }

        .conversations-list::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
        }

        .conversations-list::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, #764ba2 0%, #f093fb 100%);
        }

        .conversation-card {
            min-width: 90px;
            max-width: 90px;
            background: #ffffff;
            border-radius: 20px;
            overflow: visible;
            box-shadow:
                0 4px 20px rgba(0, 0, 0, 0.08),
                0 2px 8px rgba(0, 0, 0, 0.04),
                0 0 0 2px rgba(102, 126, 234, 0.1);
            transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            border: 2px solid transparent;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
            position: relative;
            animation: fadeInScale 0.5s ease-out backwards;
        }

        .conversation-card:nth-child(1) {
            animation-delay: 0.1s;
        }

        .conversation-card:nth-child(2) {
            animation-delay: 0.15s;
        }

        .conversation-card:nth-child(3) {
            animation-delay: 0.2s;
        }

        .conversation-card:nth-child(4) {
            animation-delay: 0.25s;
        }

        .conversation-card:nth-child(5) {
            animation-delay: 0.3s;
        }

        @keyframes fadeInScale {
            from {
                opacity: 0;
                transform: scale(0.8) translateY(20px);
            }

            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        .conversation-card::before {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            border-radius: 22px;
            opacity: 0;
            transition: opacity 0.4s ease;
            z-index: -1;
        }

        .conversation-card:hover {
            transform: translateY(-8px) scale(1.08);
            box-shadow:
                0 12px 40px rgba(102, 126, 234, 0.25),
                0 6px 20px rgba(0, 0, 0, 0.12),
                0 0 0 2px rgba(102, 126, 234, 0.3);
            border-color: rgba(102, 126, 234, 0.4);
            text-decoration: none;
            color: inherit;
        }

        .conversation-card:hover::before {
            opacity: 0.2;
        }

        .conversation-card:active {
            transform: translateY(-4px) scale(1.04);
        }

        .conversation-photo-wrapper {
            width: 100%;
            height: 90px;
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 18px 18px 0 0;
        }

        .conversation-photo-wrapper::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to bottom,
                    rgba(102, 126, 234, 0) 0%,
                    rgba(102, 126, 234, 0) 70%,
                    rgba(102, 126, 234, 0.1) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .conversation-card:hover .conversation-photo-wrapper::after {
            opacity: 1;
        }

        .conversation-photo-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            transition: transform 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
            filter: brightness(1) saturate(1);
        }

        .conversation-card:hover .conversation-photo-wrapper img {
            transform: scale(1.15);
            filter: brightness(1.05) saturate(1.2);
        }

        .conversation-photo-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg,
                    #f8f9fa 0%,
                    #e9ecef 30%,
                    #f8f9fa 60%,
                    #e9ecef 100%);
            background-size: 200% 200%;
            animation: gradientShift 4s ease infinite;
        }

        @keyframes gradientShift {

            0%,
            100% {
                background-position: 0% 50%;
            }

            50% {
                background-position: 100% 50%;
            }
        }

        .conversation-photo-placeholder i {
            font-size: 36px;
            color: #ced4da;
            position: relative;
            z-index: 1;
        }

        .conversation-info {
            padding: 10px 8px;
            text-align: center;
            background: linear-gradient(to bottom, rgba(255, 255, 255, 0.98) 0%, #ffffff 100%);
            border-radius: 0 0 18px 18px;
            border-top: 1px solid rgba(102, 126, 234, 0.1);
            position: relative;
        }

        .conversation-info::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent 0%, rgba(102, 126, 234, 0.3) 50%, transparent 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .conversation-card:hover .conversation-info::before {
            opacity: 1;
        }

        .conversation-name {
            font-size: 12px;
            font-weight: 700;
            color: #1a1a1a;
            margin: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            line-height: 1.3;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -0.2px;
            transition: all 0.3s ease;
        }

        .conversation-card:hover .conversation-name {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .conversation-unread-badge {
            position: absolute;
            top: 6px;
            right: 6px;
            background: linear-gradient(135deg, #ff4757 0%, #ff6348 100%);
            color: white;
            border-radius: 50%;
            min-width: 22px;
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            font-weight: 800;
            box-shadow:
                0 4px 12px rgba(255, 71, 87, 0.5),
                0 2px 6px rgba(255, 71, 87, 0.3),
                0 0 0 3px rgba(255, 255, 255, 0.9);
            border: 2px solid white;
            z-index: 10;
            animation: badgePulse 2s ease-in-out infinite;
            padding: 0 6px;
        }

        .conversation-unread-badge::before {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            background: linear-gradient(135deg, #ff4757 0%, #ff6348 100%);
            border-radius: 50%;
            opacity: 0.3;
            animation: ripple 2s ease-out infinite;
            z-index: -1;
        }

        @keyframes badgePulse {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.1);
            }
        }

        @keyframes ripple {
            0% {
                transform: scale(1);
                opacity: 0.3;
            }

            100% {
                transform: scale(1.5);
                opacity: 0;
            }
        }

        /* ============================================
           НОВОГОДНЕЕ НАСТРОЕНИЕ (Зимняя тема, без текста)
           ============================================ */
        .ny-winter-page {
            position: relative;
            padding-top: 46px;
            background:
                radial-gradient(circle at 12% 6%, rgba(129, 140, 248, 0.22) 0%, transparent 40%),
                radial-gradient(circle at 88% 10%, rgba(251, 191, 36, 0.16) 0%, transparent 35%),
                radial-gradient(circle at 50% 35%, rgba(56, 189, 248, 0.1) 0%, transparent 50%),
                linear-gradient(180deg, #eef2ff 0%, #f8fafc 45%, #f5f3ff 100%);
        }

        .ny-snow-canvas {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 1100;
        }

        /* Пышная еловая гирлянда с шарами и огоньками */
        .ny-garland-wrap {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 54px;
            pointer-events: none;
            z-index: 6;
            overflow: hidden;
        }

        .ny-garland-svg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 44px;
            display: block;
            filter: drop-shadow(0 3px 6px rgba(15, 23, 42, 0.18));
        }

        .ny-garland {
            position: relative;
            width: 100%;
            height: 46px;
            display: flex;
            justify-content: space-around;
            align-items: flex-start;
            padding: 0 10px;
        }

        .ny-bulb {
            position: relative;
            top: 12px;
            width: 9px;
            height: 12px;
            border-radius: 50% 50% 55% 55%;
            animation: nyBulbTwinkle 2s ease-in-out infinite;
        }

        .ny-bulb:nth-child(even) {
            top: 18px;
        }

        .ny-bulb::before {
            content: '';
            position: absolute;
            top: -3px;
            left: 50%;
            transform: translateX(-50%);
            width: 4px;
            height: 3px;
            border-radius: 2px 2px 0 0;
            background: #475569;
        }

        .ny-bulb--gold {
            background: #fde047;
            box-shadow: 0 0 12px 3px rgba(253, 224, 71, 0.85);
            animation-delay: 0s;
        }

        .ny-bulb--ruby {
            background: #fb7185;
            box-shadow: 0 0 12px 3px rgba(251, 113, 133, 0.85);
            animation-delay: 0.45s;
        }

        .ny-bulb--ice {
            background: #38bdf8;
            box-shadow: 0 0 12px 3px rgba(56, 189, 248, 0.85);
            animation-delay: 0.9s;
        }

        .ny-bulb--mint {
            background: #34d399;
            box-shadow: 0 0 12px 3px rgba(52, 211, 153, 0.85);
            animation-delay: 1.35s;
        }

        .ny-bauble {
            position: relative;
            top: 14px;
            width: 15px;
            height: 15px;
            border-radius: 50%;
            transform-origin: top center;
            animation: nyBaubleSwing 3.8s ease-in-out infinite;
            box-shadow:
                inset -3px -3px 5px rgba(0, 0, 0, 0.28),
                inset 3px 3px 4px rgba(255, 255, 255, 0.55),
                0 4px 10px rgba(15, 23, 42, 0.25);
        }

        .ny-bauble::before {
            content: '';
            position: absolute;
            top: -5px;
            left: 50%;
            transform: translateX(-50%);
            width: 5px;
            height: 5px;
            border-radius: 2px;
            background: linear-gradient(135deg, #fde047, #ca8a04);
        }

        .ny-bauble--red {
            background: radial-gradient(circle at 32% 30%, #fda4af, #e11d48 65%, #9f1239 100%);
            animation-delay: 0s;
        }

        .ny-bauble--gold {
            background: radial-gradient(circle at 32% 30%, #fef08a, #eab308 65%, #a16207 100%);
            animation-delay: 0.8s;
        }

        .ny-bauble--blue {
            background: radial-gradient(circle at 32% 30%, #bae6fd, #0284c7 65%, #075985 100%);
            animation-delay: 1.6s;
        }

        @keyframes nyBulbTwinkle {
            0%, 100% {
                opacity: 1;
                transform: scale(1);
            }
            50% {
                opacity: 0.42;
                transform: scale(0.86);
            }
        }

        @keyframes nyBaubleSwing {
            0%, 100% {
                transform: rotate(-4deg);
            }
            50% {
                transform: rotate(4deg);
            }
        }

        /* Декоративный новогодний разделитель со сценкой (Дед Мороз, ёлка, снеговик) */
        .ny-divider {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin: 14px 0 6px;
        }

        .ny-divider-line {
            flex: 1;
            height: 1px;
            pointer-events: none;
            background: linear-gradient(90deg, transparent, rgba(129, 140, 248, 0.5), rgba(251, 191, 36, 0.65), rgba(129, 140, 248, 0.5), transparent);
        }

        .ny-scene-badge {
            display: inline-flex;
            align-items: flex-end;
            justify-content: center;
            padding: 6px 16px 4px;
            border-radius: 999px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.92) 0%, rgba(238, 242, 255, 0.92) 100%);
            border: 1px solid rgba(199, 210, 254, 0.85);
            box-shadow:
                0 6px 18px rgba(79, 70, 229, 0.14),
                inset 0 1px 0 rgba(255, 255, 255, 0.9);
            cursor: pointer;
            transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
            -webkit-tap-highlight-color: transparent;
        }

        .ny-scene-badge:hover {
            transform: translateY(-2px) scale(1.04);
        }

        .ny-scene-badge:active {
            transform: scale(0.96);
        }

        .ny-scene-svg {
            display: block;
            width: 156px;
            height: 46px;
            overflow: visible;
        }

        .ny-scene-santa {
            transform-box: fill-box;
            transform-origin: bottom center;
            animation: nySantaBob 2.6s ease-in-out infinite;
        }

        .ny-scene-hand {
            transform-box: fill-box;
            transform-origin: 20% 80%;
            animation: nySantaWave 1.8s ease-in-out infinite;
        }

        .ny-scene-star {
            transform-box: fill-box;
            transform-origin: center;
            animation: nyStarPulse 2.4s ease-in-out infinite;
        }

        .ny-scene-snowman {
            transform-box: fill-box;
            transform-origin: bottom center;
            animation: nySantaBob 3.1s ease-in-out 0.4s infinite;
        }

        @keyframes nySantaBob {
            0%, 100% {
                transform: translateY(0) rotate(0deg);
            }
            50% {
                transform: translateY(-1.5px) rotate(-1.5deg);
            }
        }

        @keyframes nySantaWave {
            0%, 100% {
                transform: rotate(0deg);
            }
            50% {
                transform: rotate(-18deg);
            }
        }

        @keyframes nyStarPulse {
            0%, 100% {
                transform: scale(1) rotate(0deg);
                filter: drop-shadow(0 0 2px rgba(251, 191, 36, 0.5));
            }
            50% {
                transform: scale(1.18) rotate(12deg);
                filter: drop-shadow(0 0 6px rgba(251, 191, 36, 0.95));
            }
        }

        /* Сосульки под гирляндой */
        .ny-icicles {
            position: absolute;
            top: 2px;
            left: 0;
            width: 100%;
            height: 20px;
            pointer-events: none;
            opacity: 0.72;
        }

        /* Пролетающий Дед Мороз на санях с оленем */
        .ny-santa-flight {
            position: fixed;
            top: 72px;
            left: -180px;
            width: 146px;
            height: 54px;
            z-index: 1090;
            pointer-events: auto;
            cursor: pointer;
            filter: drop-shadow(0 6px 12px rgba(30, 27, 75, 0.25));
            animation: nySantaFlyAcross 22s linear infinite;
            will-change: transform;
        }

        .ny-santa-flight svg {
            width: 100%;
            height: 100%;
            display: block;
            overflow: visible;
        }

        .ny-rudolph-nose {
            animation: nyNoseGlow 1s ease-in-out infinite;
        }

        @keyframes nyNoseGlow {
            0%, 100% {
                opacity: 1;
                transform: scale(1);
            }
            50% {
                opacity: 0.55;
                transform: scale(0.85);
            }
        }

        @keyframes nySantaFlyAcross {
            0% {
                transform: translate3d(-40px, 14px, 0) rotate(-3deg);
                opacity: 0;
            }
            4% {
                opacity: 1;
            }
            20% {
                transform: translate3d(28vw, -8px, 0) rotate(2deg);
            }
            40% {
                transform: translate3d(58vw, 12px, 0) rotate(-2deg);
            }
            60% {
                transform: translate3d(88vw, -10px, 0) rotate(2deg);
            }
            74% {
                transform: translate3d(calc(100vw + 190px), 6px, 0) rotate(-1deg);
                opacity: 1;
            }
            75%, 100% {
                transform: translate3d(calc(100vw + 220px), 6px, 0);
                opacity: 0;
            }
        }

        /* Снежный край на рекламном слайдере */
        .ny-carousel-frost {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 14px;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.75) 0%, rgba(224, 242, 254, 0.22) 60%, transparent 100%);
            border-radius: 16px 16px 0 0;
            pointer-events: none;
            z-index: 4;
        }

        /* Зимний декор карточек и баннеров */
        .ny-card-snow-cap {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 10px;
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.86) 0%, rgba(224, 242, 254, 0.25) 65%, transparent 100%);
            pointer-events: none;
            z-index: 2;
        }

        .ny-card-flake {
            position: absolute;
            top: 8px;
            right: 8px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.84);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            border: 1px solid rgba(191, 219, 254, 0.95);
            box-shadow: 0 2px 10px rgba(79, 70, 229, 0.18);
            color: #4f46e5;
            font-size: 12px;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            z-index: 2;
            opacity: 0.92;
            transition: transform 0.35s ease, opacity 0.35s ease;
        }

        .user-card:hover .ny-card-flake {
            transform: rotate(45deg) scale(1.12);
            opacity: 1;
        }

        .ny-winter-page .ad-carousel {
            border-color: rgba(165, 180, 252, 0.45);
            box-shadow:
                0 12px 34px -10px rgba(79, 70, 229, 0.22),
                0 0 0 1px rgba(255, 255, 255, 0.85),
                0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .ny-winter-page .user-card {
            box-shadow:
                0 4px 16px rgba(79, 70, 229, 0.1),
                0 1px 4px rgba(0, 0, 0, 0.04),
                0 0 0 1px rgba(199, 210, 254, 0.45);
        }

        .ny-winter-page .user-card--online {
            box-shadow:
                0 4px 16px rgba(34, 197, 94, 0.3),
                0 0 0 3px rgba(34, 197, 94, 0.2);
        }

        /* Мини-колпак Санты на кнопке PWA */
        .ny-fab-hat {
            position: absolute;
            top: -11px;
            right: 8px;
            width: 0;
            height: 0;
            border-left: 9px solid transparent;
            border-right: 9px solid transparent;
            border-bottom: 16px solid #dc2626;
            transform: rotate(16deg);
            filter: drop-shadow(0 2px 3px rgba(0, 0, 0, 0.22));
            pointer-events: none;
            z-index: 3;
        }

        .ny-fab-hat::before {
            content: '';
            position: absolute;
            top: 13px;
            left: -11px;
            width: 22px;
            height: 5px;
            border-radius: 999px;
            background: #ffffff;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.15);
        }

        .ny-fab-hat::after {
            content: '';
            position: absolute;
            top: -4px;
            left: -3px;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #ffffff;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.15);
        }

        @media (prefers-reduced-motion: reduce) {
            .ny-bulb,
            .ny-bauble,
            .ny-scene-star,
            .ny-scene-santa,
            .ny-scene-hand,
            .ny-scene-snowman,
            .ny-santa-flight,
            .ny-rudolph-nose {
                animation: none !important;
            }
            .ny-santa-flight {
                display: none !important;
            }
        }

        /* Общие стили карточек - одинаковые для всех устройств */
        .user-photo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            grid-auto-rows: 1fr;
            gap: 12px;
            margin-top: 20px;
            padding: 0;
        }

        .user-card {
            background: #ffffff;
            border-radius: 18px;
            overflow: hidden;
            box-shadow:
                0 3px 12px rgba(0, 0, 0, 0.08),
                0 1px 4px rgba(0, 0, 0, 0.04),
                0 0 0 1px rgba(0, 0, 0, 0.02);
            transition: all 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
            border: 2px solid transparent;
            position: relative;
            cursor: pointer;
            animation: fadeInUp 0.6s ease-out;
            animation-fill-mode: both;
            display: flex;
            flex-direction: column;
            height: 100%;
            width: 100%;
            min-height: 300px;
        }

        .user-card--no-photo {
            border: 2px dashed rgba(102, 126, 234, 0.28);
        }

        .user-card--online {
            border: 3px solid #22c55e;
            box-shadow:
                0 3px 12px rgba(34, 197, 94, 0.28),
                0 0 0 3px rgba(34, 197, 94, 0.18);
        }

        .user-card--online::after {
            opacity: 1;
            background: linear-gradient(90deg,
                    #22c55e 0%,
                    #16a34a 50%,
                    #22c55e 100%);
        }

        .user-card--online.user-card--no-photo {
            border: 3px solid #22c55e;
        }

        .user-card--online:hover,
        .user-card--online:active {
            border-color: #16a34a;
            box-shadow:
                0 12px 35px rgba(34, 197, 94, 0.32),
                0 0 0 3px rgba(34, 197, 94, 0.22);
        }

        .user-card-last-seen {
            display: block;
            margin-top: 4px;
            font-size: 11px;
            font-weight: 500;
            color: #9ca3af;
            line-height: 1.2;
        }

        /* На мобильных статус «был … назад» скрыт */
        @media (max-width: 767px) {
            .user-card-last-seen {
                display: none;
            }
        }

        .user-card:nth-child(1) {
            animation-delay: 0.05s;
        }

        .user-card:nth-child(2) {
            animation-delay: 0.1s;
        }

        .user-card:nth-child(3) {
            animation-delay: 0.15s;
        }

        .user-card:nth-child(4) {
            animation-delay: 0.2s;
        }

        .user-card:nth-child(5) {
            animation-delay: 0.25s;
        }

        .user-card:nth-child(6) {
            animation-delay: 0.3s;
        }

        .user-card:nth-child(7) {
            animation-delay: 0.35s;
        }

        .user-card:nth-child(8) {
            animation-delay: 0.4s;
        }

        .user-card:nth-child(n+9) {
            animation-delay: 0.45s;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px) scale(0.98);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .user-card::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg,
                    #667eea 0%,
                    #764ba2 25%,
                    #f093fb 50%,
                    #4facfe 75%,
                    #00f2fe 100%);
            background-size: 200% 100%;
            opacity: 0;
            transition: opacity 0.5s ease;
            z-index: 3;
            animation: gradientMove 3s ease infinite;
        }

        @keyframes gradientMove {

            0%,
            100% {
                background-position: 0% 50%;
            }

            50% {
                background-position: 100% 50%;
            }
        }

        .user-card:active::after,
        .user-card:hover::after {
            opacity: 1;
        }

        .user-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg,
                    rgba(102, 126, 234, 0.08) 0%,
                    rgba(118, 75, 162, 0.08) 50%,
                    rgba(240, 147, 251, 0.08) 100%);
            opacity: 0;
            transition: opacity 0.5s ease;
            z-index: 1;
            pointer-events: none;
        }

        .user-card:active,
        .user-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow:
                0 12px 35px rgba(102, 126, 234, 0.2),
                0 6px 15px rgba(0, 0, 0, 0.1),
                0 0 0 1px rgba(102, 126, 234, 0.1);
            border-color: rgba(102, 126, 234, 0.3);
        }

        .user-card:active::before,
        .user-card:hover::before {
            opacity: 1;
        }

        .user-card img {
            width: 100%;
            height: 220px;
            object-fit: cover;
            object-position: center;
            transition: transform 0.7s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
            z-index: 0;
            filter: brightness(1) saturate(1);
            flex-shrink: 0;
            display: block;
        }

        .user-card-media {
            position: relative;
            flex-shrink: 0;
        }

        .user-card:active img,
        .user-card:hover img {
            transform: scale(1.1);
            filter: brightness(1.05) saturate(1.1);
        }

        .user-card-placeholder {
            height: 220px;
            min-height: 220px;
            max-height: 220px;
            background: linear-gradient(135deg,
                    #f8f9fa 0%,
                    #e9ecef 30%,
                    #f8f9fa 60%,
                    #e9ecef 100%);
            background-size: 200% 200%;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            animation: gradientShift 4s ease infinite;
            flex-shrink: 0;
        }

        @keyframes gradientShift {

            0%,
            100% {
                background-position: 0% 50%;
            }

            50% {
                background-position: 100% 50%;
            }
        }

        .user-card-placeholder::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg,
                    transparent 30%,
                    rgba(255, 255, 255, 0.7) 50%,
                    transparent 70%);
            animation: shimmer 2.5s infinite;
        }

        @keyframes shimmer {
            0% {
                transform: translateX(-100%) translateY(-100%) rotate(45deg);
            }

            100% {
                transform: translateX(100%) translateY(100%) rotate(45deg);
            }
        }

        .user-card-placeholder-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            position: relative;
            z-index: 1;
        }

        .user-card>div {
            padding: 14px 12px;
            background: linear-gradient(to bottom,
                    rgba(255, 255, 255, 0.98) 0%,
                    #ffffff 100%);
            position: relative;
            z-index: 2;
            border-top: 1px solid rgba(0, 0, 0, 0.04);
            height: auto;
            min-height: 78px;
            max-height: none;
            display: flex;
            flex-direction: column;
            justify-content: center;
            flex-shrink: 0;
        }

        .user-card strong {
            font-size: 15px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 6px;
            display: block;
            line-height: 1.3;
            letter-spacing: -0.3px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .user-card:active strong,
        .user-card:hover strong {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .user-card small {
            font-size: 13px;
            color: #6c757d;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .user-card small::before {
            content: '🎂';
            font-size: 14px;
            filter: grayscale(0.2);
        }

        /* Ссылка карточки - занимает всю высоту */
        .user-card-link {
            text-decoration: none;
            color: inherit;
            display: flex;
            height: 100%;
        }

        .user-card-link:hover {
            text-decoration: none;
            color: inherit;
        }

        /* ============================================
           СТИЛИ ДЛЯ МОБИЛЬНОЙ ВЕРСИИ (max-width: 767px)
           ============================================ */
        @media (max-width: 767px) {

            /* Рекламный слайдер для мобильных — та же ширина, что у сетки профилей */
            .ad-carousel-container {
                margin-bottom: 16px;
                padding: 0;
            }

            .ad-carousel {
                border-radius: 16px;
            }

            .ad-carousel .carousel-inner {
                margin: 0;
                border-radius: 16px;
            }

            .ad-banner-image-wrapper {
                aspect-ratio: 16 / 8;
                height: auto;
            }

            .ad-banner-image {
                position: absolute;
                inset: 0;
                width: 100%;
                height: 100%;
                object-fit: contain;
                object-position: center center;
            }

            .ad-banner-placeholder {
                height: 160px;
            }

            .ad-banner-footer {
                padding: 10px 14px 10px;
            }

            .ad-banner-cta {
                padding-bottom: 12px;
            }

            .ad-banner-name {
                font-size: 14px;
            }

            /* На мобильных скрываем стрелки, оставляем только свайпы и индикаторы */
            .ad-carousel .carousel-control-prev,
            .ad-carousel .carousel-control-next {
                display: none !important;
            }

            .ad-banner-badge {
                top: 8px;
                right: 8px;
                padding: 5px 10px;
                font-size: 11px;
            }

            .ad-click-indicator {
                --hand-width: 42px;
                --hand-height: 58px;
            }

            .chat-page-header {
                padding: 10px 12px;
                border-radius: 16px 16px 0 0;
            }

            .chat-page-header h2,
            .chat-page-header h4 {
                font-size: 16px;
            }

            .chat-page-header h2 i,
            .chat-page-header h4 i {
                font-size: 18px;
            }

            .user-card-link {
                display: block;
                height: auto;
            }

            .user-photo-grid {
                /* Всегда 2 колонки на мобилках */
                grid-template-columns: repeat(2, minmax(0, 1fr));
                grid-auto-rows: auto;
                gap: 12px;
                padding: 0;
                /* Адаптивные высоты карточки */
                --card-image-height: clamp(150px, 32vw, 210px);
                --card-info-min-height: clamp(56px, 12vw, 70px);
            }

            .user-card {
                border-radius: 16px;
                box-shadow:
                    0 4px 14px rgba(0, 0, 0, 0.1),
                    0 2px 6px rgba(0, 0, 0, 0.06),
                    0 0 0 1px rgba(102, 126, 234, 0.05);
                height: auto;
                min-height: calc(var(--card-image-height) + var(--card-info-min-height));
            }

            .user-card--online {
                box-shadow:
                    0 4px 14px rgba(34, 197, 94, 0.28),
                    0 0 0 3px rgba(34, 197, 94, 0.2);
            }

            .user-card img {
                height: var(--card-image-height);
            }

            .user-card-placeholder {
                height: var(--card-image-height);
                min-height: var(--card-image-height);
                max-height: var(--card-image-height);
            }

            .user-card-placeholder i {
                font-size: 48px;
            }

            .user-card>div {
                padding: 12px 10px;
                height: auto;
                min-height: var(--card-info-min-height);
                max-height: none;
            }

            .user-card strong {
                font-size: 14px;
                margin-bottom: 4px;
            }

            .user-card small {
                font-size: 12px;
            }

            .user-card small::before {
                font-size: 13px;
            }

            .user-card:active {
                transform: translateY(-4px) scale(1.01);
                box-shadow:
                    0 10px 25px rgba(102, 126, 234, 0.2),
                    0 5px 12px rgba(0, 0, 0, 0.1),
                    0 0 0 1px rgba(102, 126, 234, 0.15);
            }

            .user-card:active img {
                transform: scale(1.08);
            }
        }

        /* Очень маленькие телефоны: делаем карточки чуть уже/компактнее */
        @media (max-width: 360px) {
            .ad-carousel-container {
                padding: 0;
            }

            .ad-banner-image-wrapper {
                aspect-ratio: 16 / 8;
                height: auto;
            }

            .ad-banner-image {
                position: absolute;
                inset: 0;
                width: 100%;
                height: 100%;
                object-fit: contain;
                object-position: center center;
            }

            .ad-banner-placeholder {
                height: 140px;
            }

            .ad-banner-badge {
                padding: 4px 8px;
                font-size: 10px;
            }

            .ad-click-indicator {
                --hand-width: 38px;
                --hand-height: 52px;
            }

            .user-photo-grid {
                gap: 10px;
                padding: 0;
                --card-image-height: clamp(140px, 40vw, 190px);
            }
        }

        /* Большие телефоны / маленькие планшеты (всё ещё "мобилка" по дизайну) */
        @media (min-width: 576px) and (max-width: 767px) {
            .user-photo-grid {
                gap: 14px;
                padding: 0;
                --card-image-height: clamp(160px, 24vw, 220px);
            }
        }

        /* ============================================
           СТИЛИ ДЛЯ ПК ВЕРСИИ (min-width: 768px)
           ============================================ */
        @media (min-width: 768px) {
            .mobile-page-container {
                background: #f8f9fa;
                background-image:
                    linear-gradient(135deg, rgba(99, 102, 241, 0.03) 0%, transparent 50%),
                    linear-gradient(225deg, rgba(236, 72, 153, 0.03) 0%, transparent 50%);
                min-height: calc(100vh - 80px);
                padding: 60px 40px;
            }

            .mobile-page-container.ny-winter-page {
                background:
                    radial-gradient(circle at 12% 8%, rgba(129, 140, 248, 0.24) 0%, transparent 40%),
                    radial-gradient(circle at 88% 12%, rgba(251, 191, 36, 0.16) 0%, transparent 35%),
                    radial-gradient(circle at 50% 45%, rgba(56, 189, 248, 0.1) 0%, transparent 48%),
                    linear-gradient(180deg, #eef2ff 0%, #f8fafc 50%, #f5f3ff 100%);
                border-radius: 28px;
                padding-top: 66px;
            }

            .ny-garland-wrap {
                border-radius: 28px 28px 0 0;
            }

            /* Рекламный слайдер для ПК */
            .ad-carousel-container {
                margin-bottom: 30px;
            }

            .ad-carousel {
                border-radius: 16px;
            }

            .ad-carousel .carousel-inner {
                margin: 0;
                border-radius: 16px;
            }

            .ad-banner-image-wrapper {
                aspect-ratio: 16 / 7;
                height: auto;
            }

            .ad-banner-image {
                position: absolute;
                inset: 0;
                width: 100%;
                height: 100%;
                object-fit: contain;
                object-position: center center;
            }

            .ad-banner-placeholder {
                height: 200px;
            }

            .ad-banner-footer {
                padding: 14px 18px;
            }

            /* Сетка карточек для ПК - одинаковые размеры */
            .user-photo-grid {
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
                grid-auto-rows: 300px;
                gap: 16px;
                margin-top: 40px;
                padding: 0;
            }

            .user-card {
                min-height: 300px;
                height: 300px;
            }

            .user-card img {
                height: 220px;
            }

            .user-card-placeholder {
                height: 220px;
                min-height: 220px;
                max-height: 220px;
            }

            .user-card>div {
                height: 70px;
                min-height: 70px;
                max-height: 70px;
            }

            /* Секция чатов для ПК */
            .conversations-section {
                margin-bottom: 40px;
                padding: 0;
                padding-bottom: 30px;
                border-radius: 24px;
            }

            .conversations-list {
                padding: 16px 24px;
            }

            .chat-page-header {
                padding: 18px 24px;
                border-radius: 24px 24px 0 0;
            }

            .chat-page-header h2 {
                font-size: 26px;
            }

            .chat-page-header h4 {
                font-size: 22px;
            }

            .chat-page-header h2 i,
            .chat-page-header h4 i {
                font-size: 28px;
            }

            .conversations-list {
                gap: 20px;
                padding: 16px 0;
            }

            .conversation-card {
                min-width: 120px;
                max-width: 120px;
                border-radius: 24px;
            }

            .conversation-card::before {
                border-radius: 26px;
            }

            .conversation-photo-wrapper {
                height: 120px;
                border-radius: 22px 22px 0 0;
            }

            .conversation-photo-placeholder i {
                font-size: 48px;
            }

            .conversation-info {
                padding: 14px 10px;
                border-radius: 0 0 22px 22px;
            }

            .conversation-name {
                font-size: 13px;
            }

            .conversation-unread-badge {
                min-width: 26px;
                height: 26px;
                font-size: 11px;
                top: 8px;
                right: 8px;
                padding: 0 7px;
            }

            /* Алерты для ПК - светлый стиль */
            .alert {
                border-radius: 12px;
                padding: 24px 32px;
                font-size: 16px;
                margin-bottom: 30px;
                border: 1px solid rgba(0, 0, 0, 0.08);
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
            }

            .alert-danger {
                background: #fee2e2;
                color: #991b1b;
                border-color: #fecaca;
            }

            .alert-success {
                background: #d1fae5;
                color: #065f46;
                border-color: #a7f3d0;
            }

            .alert-info {
                background: #dbeafe;
                color: #1e40af;
                border-color: #bfdbfe;
            }

            .alert-warning {
                background: #fef3c7;
                color: #92400e;
                border-color: #fde68a;
            }

            /* Анимация появления карточек */
            .user-card {
                animation: fadeInUp 0.6s ease-out;
                animation-fill-mode: both;
            }

            .user-card:nth-child(1) {
                animation-delay: 0.05s;
            }

            .user-card:nth-child(2) {
                animation-delay: 0.1s;
            }

            .user-card:nth-child(3) {
                animation-delay: 0.15s;
            }

            .user-card:nth-child(4) {
                animation-delay: 0.2s;
            }

            .user-card:nth-child(5) {
                animation-delay: 0.25s;
            }

            .user-card:nth-child(6) {
                animation-delay: 0.3s;
            }

            .user-card:nth-child(7) {
                animation-delay: 0.35s;
            }

            .user-card:nth-child(8) {
                animation-delay: 0.4s;
            }

            .user-card:nth-child(n+9) {
                animation-delay: 0.45s;
            }

            @keyframes fadeInUp {
                from {
                    opacity: 0;
                    transform: translateY(30px) scale(0.98);
                }

                to {
                    opacity: 1;
                    transform: translateY(0) scale(1);
                }
            }


            /* Пустое состояние для ПК */
            .alert-info p {
                font-size: 18px;
                margin: 0;
                text-align: center;
                padding: 20px 0;
                font-weight: 500;
            }

            /* Дополнительные эффекты для ссылок карточек */
            .user-card-link {
                text-decoration: none;
                color: inherit;
                display: block;
            }

            .user-card-link:hover {
                text-decoration: none;
                color: inherit;
            }
        }

        /* Плавающая кнопка PWA (мобилки) */
        .pwa-fab {
            position: fixed;
            right: 12px;
            bottom: calc(92px + env(safe-area-inset-bottom, 0px));
            z-index: 1200;
        }

        .pwa-fab-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 44px;
            padding: 0 14px 0 8px;
            border: 1px solid rgba(255, 255, 255, 0.35);
            border-radius: 14px;
            background: linear-gradient(145deg, #5b6fe8 0%, #6b4f9e 100%);
            box-shadow: 0 8px 22px rgba(91, 111, 232, 0.32);
            color: #fff;
            position: relative;
            overflow: hidden;
            transition: transform 0.18s ease, box-shadow 0.18s ease;
            -webkit-tap-highlight-color: transparent;
            animation: pwa-fab-float 3.2s ease-in-out infinite;
        }

        .pwa-fab-btn::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(115deg,
                    transparent 0%,
                    rgba(255, 255, 255, 0.18) 42%,
                    transparent 68%);
            transform: translateX(-120%);
            animation: pwa-fab-shine 4.5s ease-in-out infinite;
            pointer-events: none;
        }

        .pwa-fab-icon {
            position: relative;
            width: 30px;
            height: 30px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.18);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .pwa-fab-icon > .bi-phone {
            font-size: 16px;
            line-height: 1;
            color: #fff;
        }

        .pwa-fab-plus {
            position: absolute;
            right: -3px;
            bottom: -3px;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: #fff;
            color: #5b6fe8 !important;
            font-size: 9px !important;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.18);
        }

        .pwa-fab-label {
            position: relative;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: -0.2px;
            white-space: nowrap;
            line-height: 1;
        }

        .pwa-fab-btn:hover,
        .pwa-fab-btn:focus-visible {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(91, 111, 232, 0.4);
            outline: none;
        }

        .pwa-fab-btn:active {
            transform: translateY(0) scale(0.97);
            animation: none;
        }

        @keyframes pwa-fab-float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-3px); }
        }

        @keyframes pwa-fab-shine {
            0%, 70% { transform: translateX(-120%); }
            85% { transform: translateX(120%); }
            100% { transform: translateX(120%); }
        }

        @media (max-width: 360px) {
            .pwa-fab {
                right: 10px;
                bottom: calc(86px + env(safe-area-inset-bottom, 0px));
            }

            .pwa-fab-btn {
                height: 40px;
                padding: 0 12px 0 6px;
                gap: 6px;
            }

            .pwa-fab-icon {
                width: 28px;
                height: 28px;
            }

            .pwa-fab-label {
                font-size: 12px;
            }
        }
    </style>

    <!-- Пышная новогодняя гирлянда и сосульки (без текста) -->
    <div class="ny-garland-wrap" aria-hidden="true">
        <svg class="ny-icicles" viewBox="0 0 1200 22" preserveAspectRatio="none">
            <polygon points="18,0 24,15 30,0 58,0 62,11 66,0 108,0 114,18 120,0 172,0 176,12 180,0 232,0 238,16 244,0 296,0 301,10 306,0 356,0 362,17 368,0 416,0 420,11 424,0 478,0 484,15 490,0 546,0 550,10 554,0 606,0 612,18 618,0 672,0 676,12 680,0 732,0 738,16 744,0 798,0 802,11 806,0 860,0 866,17 872,0 924,0 928,12 932,0 986,0 992,16 998,0 1052,0 1056,11 1060,0 1114,0 1120,18 1126,0 1172,0 1176,12 1180,0"
                fill="rgba(224, 242, 254, 0.85)" stroke="rgba(186, 230, 253, 0.9)" stroke-width="0.8" />
        </svg>
        <svg class="ny-garland-svg" viewBox="0 0 1200 44" preserveAspectRatio="none">
            <path d="M0,4 Q75,30 150,4 T300,4 T450,4 T600,4 T750,4 T900,4 T1050,4 T1200,4"
                fill="none" stroke="#166534" stroke-width="6" stroke-linecap="round" />
            <path d="M0,4 Q75,30 150,4 T300,4 T450,4 T600,4 T750,4 T900,4 T1050,4 T1200,4"
                fill="none" stroke="#22c55e" stroke-width="2.5" stroke-dasharray="4 7" opacity="0.7" />
            <path d="M0,8 Q75,34 150,8 T300,8 T450,8 T600,8 T750,8 T900,8 T1050,8 T1200,8"
                fill="none" stroke="#facc15" stroke-width="1.2" opacity="0.65" />
        </svg>
        <div class="ny-garland">
            <span class="ny-bulb ny-bulb--gold"></span>
            <span class="ny-bauble ny-bauble--red"></span>
            <span class="ny-bulb ny-bulb--ice"></span>
            <span class="ny-bulb ny-bulb--mint"></span>
            <span class="ny-bauble ny-bauble--gold"></span>
            <span class="ny-bulb ny-bulb--ruby"></span>
            <span class="ny-bulb ny-bulb--gold"></span>
            <span class="ny-bauble ny-bauble--blue"></span>
            <span class="ny-bulb ny-bulb--mint"></span>
            <span class="ny-bulb ny-bulb--ice"></span>
            <span class="ny-bauble ny-bauble--red"></span>
            <span class="ny-bulb ny-bulb--gold"></span>
        </div>
    </div>

    <!-- Рекламный слайдер -->
    <?php if (!empty($ads) && is_array($ads) && count($ads) > 0): ?>
        <?php
        // Фильтруем только баннеры с изображениями
        $validAds = array_values(array_filter($ads, function ($ad) {
            return !empty($ad['image_path']);
        }));
        ?>
        <?php if (count($validAds) > 0): ?>
            <div class="ad-carousel-container">
                <div id="adCarousel" class="carousel slide ad-carousel" data-bs-ride="carousel" data-bs-interval="3000">
                    <div class="ny-carousel-frost" aria-hidden="true"></div>
                    <!-- Слайды -->
                    <div class="carousel-inner">
                        <?php foreach ($validAds as $index => $ad): ?>
                            <?php
                            $imagePath = $ad['image_path'];
                            $imageUrl = BASE_URL . UPLOAD_DIR . 'ads/' . $imagePath;
                            $clickUrl = !empty($ad['click_url']) ? Helper::escape($ad['click_url']) : '#';
                            $imageAlt = !empty($ad['advertiser_name']) ? Helper::escape($ad['advertiser_name']) : 'Баннер';
                            ?>
                            <div class="carousel-item ad-carousel-item<?= $index === 0 ? ' active' : '' ?>" data-ad-index="<?= $index ?>">
                                <?php if ($clickUrl !== '#'): ?>
                                    <a href="<?= $clickUrl ?>" target="_blank" rel="noopener noreferrer" class="d-block text-decoration-none">
                                    <?php endif; ?>
                                    <div class="ad-banner-content">
                                        <div class="ad-banner-image-wrapper">
                                            <img src="<?= $imageUrl ?>"
                                                alt="<?= $imageAlt ?>"
                                                class="ad-banner-image"
                                                loading="<?= $index === 0 ? 'eager' : 'lazy' ?>"
                                                onerror="this.parentElement.innerHTML='<div class=\'ad-banner-placeholder\'><i class=\'bi bi-image\'></i></div>';">
                                            <div class="ad-banner-overlay"></div>

                                        </div>

                                        <?php if ($clickUrl !== '#'): ?>
                                        <div class="ad-banner-footer">
                                            <div class="ad-banner-info-left">
                                                <span class="ad-banner-cta">
                                                    <span class="ad-banner-cta-label">Перейти на сайт</span>
                                                    <i class="bi bi-chevron-right" style="font-size: 9px; vertical-align: middle;"></i>
                                                    <div class="ad-click-indicator" aria-hidden="true">
                                                        <div class="ad-click-indicator__motion">
                                                            <span class="ad-click-indicator__ripple"></span>
                                                            <img class="ad-click-indicator__hand" src="<?= BASE_URL ?>assets/images/hand-tap.png" alt="" width="48" height="64" decoding="async">
                                                        </div>
                                                    </div>
                                                </span>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($clickUrl !== '#'): ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if (count($validAds) > 1): ?>
                        <!-- Кнопки навигации -->
                        <button class="carousel-control-prev" type="button" data-bs-target="#adCarousel" data-bs-slide="prev">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Предыдущий</span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#adCarousel" data-bs-slide="next">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Следующий</span>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if (isset($isBlocked) && $isBlocked): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <h5 class="alert-heading">
                <i class="bi bi-exclamation-triangle-fill"></i> Ваш профиль заблокирован
            </h5>
            <p class="mb-2"><strong>Вы заблокированы администратором.</strong></p>
            <?php if (!empty($adminRemark)): ?>
                <div class="alert alert-warning mb-2 mt-3">
                    <?php
                    $fieldNames = [
                        'full_name' => 'ФИО (Полное имя)',
                        'about' => 'О себе',
                        'photo' => 'Фотография'
                    ];
                    $fieldName = isset($remarkType) && isset($fieldNames[$remarkType]) ? $fieldNames[$remarkType] : null;
                    ?>
                    <?php if ($fieldName): ?>
                        <strong>Замечание по полю: <span class="text-danger"><?= Helper::escape($fieldName) ?></span></strong>
                    <?php else: ?>
                        <strong>Замечание администратора:</strong>
                    <?php endif; ?>
                    <p class="mb-0 mt-2"><?= nl2br(Helper::escape($adminRemark)) ?></p>
                </div>
            <?php endif; ?>
            <p class="mb-0">
                <strong>Пожалуйста, исправьте указанные замечания и обратитесь к администратору для разблокировки профиля.</strong>
            </p>
            <hr>
            <p class="mb-0">
                <a href="<?= BASE_URL ?>profile/edit" class="btn btn-warning btn-sm">
                    <i class="bi bi-pencil"></i> Перейти к редактированию профиля
                </a>
            </p>
        </div>
    <?php endif; ?>

    <?php if (isset($logoutMessage)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-heart-fill"></i> <?= Helper::escape($logoutMessage) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>



    <?php if (empty($users)): ?>
        <div class="alert alert-info">
            <p>Пока нет зарегистрированных пользователей</p>
        </div>
    <?php else: ?>
        <?php
        $malePlaceholderSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 320"><defs><linearGradient id="bgM" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#dbeafe"/><stop offset="55%" stop-color="#93c5fd"/><stop offset="100%" stop-color="#60a5fa"/></linearGradient></defs><rect width="320" height="320" fill="url(#bgM)"/><circle cx="160" cy="118" r="52" fill="#1d4ed8"/><path d="M72 298c8-58 44-92 88-92s80 34 88 92H72z" fill="#1e40af"/><circle cx="146" cy="112" r="5" fill="#dbeafe"/><circle cx="174" cy="112" r="5" fill="#dbeafe"/><path d="M144 132c10 8 22 8 32 0" fill="none" stroke="#dbeafe" stroke-width="4" stroke-linecap="round"/></svg>';
        $femalePlaceholderSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 320"><defs><linearGradient id="bgF" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#fce7f3"/><stop offset="55%" stop-color="#f9a8d4"/><stop offset="100%" stop-color="#f472b6"/></linearGradient></defs><rect width="320" height="320" fill="url(#bgF)"/><circle cx="160" cy="114" r="50" fill="#be185d"/><path d="M160 184l86 114H74l86-114z" fill="#9d174d"/><circle cx="146" cy="110" r="5" fill="#fce7f3"/><circle cx="174" cy="110" r="5" fill="#fce7f3"/><path d="M144 130c10 8 22 8 32 0" fill="none" stroke="#fce7f3" stroke-width="4" stroke-linecap="round"/></svg>';
        ?>
        <div class="ny-divider">
            <span class="ny-divider-line" aria-hidden="true"></span>
            <div class="ny-scene-badge" id="ny-scene-badge" aria-hidden="true">
                <svg class="ny-scene-svg" viewBox="0 0 200 58" xmlns="http://www.w3.org/2000/svg">
                    <!-- Снежный сугроб -->
                    <ellipse cx="100" cy="53" rx="92" ry="5" fill="#e0f2fe" />

                    <!-- Подарки слева -->
                    <rect x="14" y="38" width="14" height="13" rx="2" fill="#e11d48" />
                    <rect x="19" y="38" width="4" height="13" fill="#fde047" />
                    <rect x="14" y="43" width="14" height="3" fill="#fde047" />
                    <rect x="30" y="41" width="11" height="10" rx="2" fill="#2563eb" />
                    <rect x="34" y="41" width="3" height="10" fill="#f8fafc" />

                    <!-- Нарядная ёлочка -->
                    <rect x="57" y="44" width="6" height="8" rx="1" fill="#78350f" />
                    <polygon points="60,12 42,32 78,32" fill="#15803d" />
                    <polygon points="60,21 38,44 82,44" fill="#166534" />
                    <circle cx="54" cy="27" r="2.2" fill="#fb7185" />
                    <circle cx="66" cy="29" r="2.2" fill="#fde047" />
                    <circle cx="49" cy="39" r="2.3" fill="#38bdf8" />
                    <circle cx="62" cy="36" r="2.3" fill="#fde047" />
                    <circle cx="72" cy="40" r="2.2" fill="#fb7185" />
                    <polygon class="ny-scene-star" points="60,3 62.2,8.5 68,8.8 63.4,12.4 65,18 60,14.8 55,18 56.6,12.4 52,8.8 57.8,8.5" fill="#facc15" />

                    <!-- Дед Мороз в центре -->
                    <g class="ny-scene-santa">
                        <!-- Мешок за спиной -->
                        <ellipse cx="90" cy="41" rx="7" ry="9" fill="#991b1b" />
                        <!-- Шуба -->
                        <path d="M95 27 C93 27 89 48 89 51 L115 51 C115 48 111 27 109 27 Z" fill="#dc2626" />
                        <!-- Белая полоса шубы и ремень -->
                        <rect x="100.5" y="29" width="3" height="22" fill="#ffffff" />
                        <rect x="92" y="38" width="20" height="3" rx="1" fill="#1e293b" />
                        <rect x="100" y="37.5" width="4" height="4" rx="0.8" fill="#facc15" />
                        <!-- Рука машет -->
                        <g class="ny-scene-hand">
                            <path d="M110 31 L119 23" stroke="#dc2626" stroke-width="4.5" stroke-linecap="round" />
                            <circle cx="120" cy="22" r="2.6" fill="#ffffff" />
                        </g>
                        <!-- Левая рука с посохом -->
                        <path d="M94 31 L87 38" stroke="#dc2626" stroke-width="4.2" stroke-linecap="round" />
                        <line x1="85" y1="22" x2="85" y2="52" stroke="#eab308" stroke-width="2" stroke-linecap="round" />
                        <circle cx="85" cy="21" r="2.2" fill="#fde047" />
                        <!-- Голова, борода и колпак -->
                        <circle cx="102" cy="19" r="6.5" fill="#fed7aa" />
                        <circle cx="99.8" cy="17.8" r="0.9" fill="#1e293b" />
                        <circle cx="104.2" cy="17.8" r="0.9" fill="#1e293b" />
                        <circle cx="102" cy="19.8" r="1.2" fill="#fb7185" />
                        <path d="M95 20 Q102 33 109 20 Q105 26 102 27 Q99 26 95 20 Z" fill="#ffffff" />
                        <path d="M95 15 Q102 3 111 13 L109 16 L95 16 Z" fill="#dc2626" />
                        <rect x="94.5" y="14" width="15" height="3.2" rx="1.6" fill="#ffffff" />
                        <circle cx="112" cy="11" r="2.3" fill="#ffffff" />
                    </g>

                    <!-- Снеговик справа -->
                    <g class="ny-scene-snowman">
                        <circle cx="144" cy="43" r="9" fill="#ffffff" stroke="#cbd5e1" stroke-width="0.9" />
                        <circle cx="144" cy="30" r="6.8" fill="#ffffff" stroke="#cbd5e1" stroke-width="0.9" />
                        <circle cx="144" cy="20" r="5" fill="#ffffff" stroke="#cbd5e1" stroke-width="0.9" />
                        <!-- Шарф -->
                        <rect x="138" y="23.5" width="12" height="3.2" rx="1.5" fill="#3b82f6" />
                        <path d="M147 26 L151 32" stroke="#3b82f6" stroke-width="2.5" stroke-linecap="round" />
                        <!-- Ведёрко-шляпа -->
                        <polygon points="139.5,15.5 148.5,15.5 147,9 141,9" fill="#475569" />
                        <!-- Глаза, пуговицы, нос-морковка -->
                        <circle cx="142.3" cy="19" r="0.8" fill="#1e293b" />
                        <circle cx="145.7" cy="19" r="0.8" fill="#1e293b" />
                        <polygon points="144,20.2 149.5,21.2 144,22" fill="#f97316" />
                        <circle cx="144" cy="30" r="1" fill="#1e293b" />
                        <circle cx="144" cy="33.5" r="1" fill="#1e293b" />
                    </g>

                    <!-- Подарки справа -->
                    <rect x="164" y="39" width="13" height="12" rx="2" fill="#10b981" />
                    <rect x="169" y="39" width="3" height="12" fill="#fde047" />
                    <rect x="179" y="42" width="10" height="9" rx="2" fill="#f59e0b" />
                </svg>
            </div>
            <span class="ny-divider-line" aria-hidden="true"></span>
        </div>
        <div class="user-photo-grid">
            <?php
            $showPresence = !empty($showPresence);
            foreach ($users as $user):
                $hasMainPhoto = !empty($user['main_photo']) && trim((string) $user['main_photo']) !== '';
                $isFemale = ($user['gender'] ?? '') === 'female';
                $hasVisited = User::hasVisitedSite($user);
                $isOnline = User::isOnline($user);
                $lastSeenText = $hasVisited ? User::formatLastSeen($user) : '';
                $showStatus = $showPresence;
                $placeholderSvg = $isFemale ? $femalePlaceholderSvg : $malePlaceholderSvg;
                $placeholderImage = 'data:image/svg+xml;utf8,' . rawurlencode($placeholderSvg);
                $userCardClasses = 'user-card';
                if (!$hasMainPhoto) {
                    $userCardClasses .= ' user-card--no-photo';
                }
                if ($isOnline) {
                    $userCardClasses .= ' user-card--online';
                }
                ?>
                <a href="<?= BASE_URL ?>profile/view?id=<?= $user['id'] ?>" class="user-card-link">
                    <div class="<?= $userCardClasses ?>">
                        <div class="user-card-media">
                            <span class="ny-card-snow-cap" aria-hidden="true"></span>
                            <span class="ny-card-flake" aria-hidden="true">❄</span>
                            <?php if ($hasMainPhoto): ?>
                                <img src="<?= BASE_URL . UPLOAD_DIR . 'photos/' . rawurlencode($user['main_photo']) ?>"
                                    alt="<?= !empty($user['full_name']) ? Helper::escape($user['full_name']) : 'Фото пользователя' ?>"
                                    class="img-fluid"
                                    loading="lazy">
                            <?php else: ?>
                                <div class="user-card-placeholder">
                                    <img src="<?= htmlspecialchars($placeholderImage, ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= $isFemale ? 'Заглушка: девушка' : 'Заглушка: мужчина' ?>"
                                        class="user-card-placeholder-image"
                                        loading="lazy"
                                        decoding="async">
                                </div>
                            <?php endif; ?>
                        </div>
                        <div>
                            <?php if (!empty($user['full_name'])): ?>
                                <strong><?= Helper::escape($user['full_name']) ?></strong>
                            <?php endif; ?>
                            <?php if ($showStatus && $lastSeenText !== ''): ?>
                                <span class="user-card-last-seen"><?= Helper::escape($lastSeenText) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($user['age'])): ?>
                                <small><?= $user['age'] ?> лет</small>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
    // Улучшение работы рекламного слайдера
    document.addEventListener('DOMContentLoaded', function() {
        const adCarousel = document.getElementById('adCarousel');
        if (adCarousel) {
            const carouselItems = adCarousel.querySelectorAll('.ad-carousel-item');
            const totalAds = carouselItems.length;
            const rotationInterval = 3000; // 3 секунды в миллисекундах

            if (totalAds > 0) {
                // Функция для расчета текущего активного индекса
                function calculateActiveIndex() {
                    const now = Date.now();
                    const savedTimestamp = localStorage.getItem('adCarouselTimestamp');
                    const savedIndex = localStorage.getItem('adCarouselActiveIndex');

                    if (!savedTimestamp || !savedIndex) {
                        // Первое посещение - начинаем с индекса 0
                        localStorage.setItem('adCarouselTimestamp', now.toString());
                        localStorage.setItem('adCarouselActiveIndex', '0');
                        return 0;
                    }

                    const timeDiff = now - parseInt(savedTimestamp);
                    const intervalsPassed = Math.floor(timeDiff / rotationInterval);
                    const lastIndex = parseInt(savedIndex);
                    const currentIndex = (lastIndex + intervalsPassed) % totalAds;

                    // Обновляем сохраненные данные
                    localStorage.setItem('adCarouselTimestamp', (parseInt(savedTimestamp) + intervalsPassed * rotationInterval).toString());
                    localStorage.setItem('adCarouselActiveIndex', currentIndex.toString());

                    return currentIndex;
                }

                // Устанавливаем активный слайд
                const activeIndex = calculateActiveIndex();
                carouselItems.forEach((item, index) => {
                    if (index === activeIndex) {
                        item.classList.add('active');
                    } else {
                        item.classList.remove('active');
                    }
                });

                // Инициализируем карусель
                const carousel = new bootstrap.Carousel(adCarousel, {
                    interval: rotationInterval,
                    ride: 'carousel',
                    wrap: true,
                    pause: 'hover'
                });

                // Анимация руки: палец точно на «Перейти на сайт» (кончик из PNG + object-fit)
                const handAnimMs = 2500;
                const HAND_PRESS_Y = -26;
                const HAND_TRAVEL_Y = 34;
                const handImageUrl = '<?= BASE_URL ?>assets/images/hand-tap.png';
                let handImageMetrics = null;

                function measureHandTipFromImage(img) {
                    const w = img.naturalWidth;
                    const h = img.naturalHeight;
                    if (!w || !h) return null;

                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d', { willReadFrequently: true });
                    ctx.drawImage(img, 0, 0);
                    const data = ctx.getImageData(0, 0, w, h).data;

                    let tipX = w / 2;
                    let tipY = h;
                    const xStart = Math.floor(w * 0.32);
                    const xEnd = Math.ceil(w * 0.68);

                    for (let y = 0; y < h; y++) {
                        for (let x = xStart; x < xEnd; x++) {
                            const alpha = data[(y * w + x) * 4 + 3];
                            if (alpha > 48 && y < tipY) {
                                tipY = y;
                                tipX = x;
                            }
                        }
                    }

                    return { imgW: w, imgH: h, tipX: tipX / w, tipY: tipY / h };
                }

                function getFingerOffsetInBox(boxW, boxH, metrics) {
                    const scale = Math.min(boxW / metrics.imgW, boxH / metrics.imgH);
                    const renderW = metrics.imgW * scale;
                    const renderH = metrics.imgH * scale;
                    const offsetX = (boxW - renderW) / 2;
                    const offsetY = boxH - renderH;
                    return {
                        x: offsetX + metrics.tipX * renderW,
                        y: offsetY + metrics.tipY * renderH
                    };
                }

                function alignHandToCta(slide) {
                    if (!handImageMetrics) return;

                    const cta = slide.querySelector('.ad-banner-cta');
                    const label = slide.querySelector('.ad-banner-cta-label');
                    const indicator = slide.querySelector('.ad-click-indicator');
                    if (!cta || !label || !indicator) return;

                    const handW = indicator.offsetWidth || 54;
                    const handH = indicator.offsetHeight || 76;
                    const finger = getFingerOffsetInBox(handW, handH, handImageMetrics);

                    const labelRect = label.getBoundingClientRect();
                    const ctaRect = cta.getBoundingClientRect();

                    const targetX = (labelRect.left + labelRect.right) / 2 - ctaRect.left;
                    const targetY = labelRect.bottom - ctaRect.top - 2;

                    const left = targetX - finger.x;
                    const top = targetY - finger.y - HAND_PRESS_Y;

                    const originX = (finger.x / handW) * 100;
                    const originY = (finger.y / handH) * 100;

                    indicator.style.setProperty('--hand-left', left.toFixed(1) + 'px');
                    indicator.style.setProperty('--hand-top', top.toFixed(1) + 'px');
                    indicator.style.setProperty('--hand-width', handW + 'px');
                    indicator.style.setProperty('--hand-height', handH + 'px');
                    indicator.style.setProperty('--hand-origin-x', originX.toFixed(2) + '%');
                    indicator.style.setProperty('--hand-origin-y', originY.toFixed(2) + '%');
                    indicator.style.setProperty('--hand-press-y', HAND_PRESS_Y + 'px');
                    indicator.style.setProperty('--hand-travel-y', HAND_TRAVEL_Y + 'px');
                    indicator.style.setProperty('--ripple-left', finger.x.toFixed(1) + 'px');
                    indicator.style.setProperty('--ripple-top', finger.y.toFixed(1) + 'px');

                }

                function alignAllHands() {
                    carouselItems.forEach(function(slide) {
                        if (slide.classList.contains('active')) {
                            alignHandToCta(slide);
                        }
                    });
                }

                function playHandTapOnce(slide) {
                    const indicator = slide && slide.querySelector('.ad-click-indicator');
                    const cta = slide && slide.querySelector('.ad-banner-cta');
                    if (!indicator || !handImageMetrics) return;

                    alignHandToCta(slide);

                    if (cta) {
                        cta.classList.remove('is-hand-pressing');
                    }
                    indicator.classList.remove('is-done', 'is-playing');
                    void indicator.offsetHeight;
                    indicator.classList.add('is-playing');
                    if (cta) {
                        cta.classList.add('is-hand-pressing');
                    }

                    clearTimeout(indicator._handDoneTimer);
                    indicator._handDoneTimer = setTimeout(function() {
                        indicator.classList.remove('is-playing');
                        indicator.classList.add('is-done');
                        if (cta) {
                            cta.classList.remove('is-hand-pressing');
                        }
                    }, handAnimMs);
                }

                function resetHandIndicators() {
                    carouselItems.forEach(function(slide) {
                        const indicator = slide.querySelector('.ad-click-indicator');
                        const cta = slide.querySelector('.ad-banner-cta');
                        if (indicator) {
                            indicator.classList.add('is-done');
                            indicator.classList.remove('is-playing');
                            clearTimeout(indicator._handDoneTimer);
                        }
                        if (cta) {
                            cta.classList.remove('is-hand-pressing');
                        }
                    });
                }

                function playHandOnActiveSlide() {
                    resetHandIndicators();
                    const activeSlide = adCarousel.querySelector('.carousel-item.active');
                    if (activeSlide) {
                        playHandTapOnce(activeSlide);
                    }
                }

                function initHandAlignment() {
                    alignAllHands();
                    requestAnimationFrame(function() {
                        alignAllHands();
                        playHandOnActiveSlide();
                    });
                }

                const handProbe = new Image();
                handProbe.onload = function() {
                    handImageMetrics = measureHandTipFromImage(handProbe);
                    if (handImageMetrics) {
                        initHandAlignment();
                    }
                };
                handProbe.onerror = function() {
                    handImageMetrics = { imgW: 400, imgH: 600, tipX: 0.5, tipY: 0.18 };
                    initHandAlignment();
                };
                handProbe.src = handImageUrl;

                let handResizeTimer;
                window.addEventListener('resize', function() {
                    clearTimeout(handResizeTimer);
                    handResizeTimer = setTimeout(function() {
                        if (!handImageMetrics) return;
                        alignAllHands();
                        const activeSlide = adCarousel.querySelector('.carousel-item.active');
                        if (activeSlide) {
                            playHandTapOnce(activeSlide);
                        }
                    }, 150);
                });

                // Сохраняем текущее состояние при смене слайда
                adCarousel.addEventListener('slid.bs.carousel', function() {
                    const currentActive = adCarousel.querySelector('.carousel-item.active');
                    if (currentActive) {
                        const currentIndex = Array.from(carouselItems).indexOf(currentActive);
                        const now = Date.now();
                        localStorage.setItem('adCarouselActiveIndex', currentIndex.toString());
                        localStorage.setItem('adCarouselTimestamp', now.toString());
                    }
                    requestAnimationFrame(function() {
                        alignHandToCta(currentActive);
                        playHandOnActiveSlide();
                    });
                });

                // Пауза при наведении мыши
                adCarousel.addEventListener('mouseenter', function() {
                    carousel.pause();
                });

                adCarousel.addEventListener('mouseleave', function() {
                    carousel.cycle();
                });

                // Обработка клика по слайду (если есть ссылка)
                carouselItems.forEach(function(item) {
                    const link = item.querySelector('a');
                    if (link) {
                        item.style.cursor = 'pointer';
                        item.addEventListener('click', function(e) {
                            // Если клик не по кнопкам навигации
                            if (!e.target.closest('.carousel-control-prev') &&
                                !e.target.closest('.carousel-control-next')) {
                                // Переход по ссылке уже обрабатывается тегом <a>
                            }
                        });
                    }
                });
            }
        }

        // Новогодний снег, резные снежинки, золотые искры и салюты при нажатии (без текста)
        const snowCanvas = document.getElementById('ny-snow-canvas');
        if (snowCanvas && snowCanvas.getContext) {
            const ctx = snowCanvas.getContext('2d');
            const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            let lastTs = 0;
            let width = 0;
            let height = 0;
            let dpr = 1;
            let flakes = [];
            let goldSparks = [];
            let bursts = [];
            let nextAutoFireworkAt = 1.6;
            let elapsedTime = 0;

            function resizeCanvas() {
                dpr = Math.min(window.devicePixelRatio || 1, 2);
                width = window.innerWidth;
                height = window.innerHeight;
                snowCanvas.width = Math.floor(width * dpr);
                snowCanvas.height = Math.floor(height * dpr);
                ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            }

            function createFlake(randomY) {
                const isCrystal = Math.random() < 0.28;
                const radius = isCrystal ? (4 + Math.random() * 3.5) : (1.3 + Math.random() * 2.6);
                return {
                    x: Math.random() * width,
                    y: randomY ? Math.random() * height : -16,
                    r: radius,
                    vy: (isCrystal ? 18 : 24) + radius * 7 + Math.random() * 14,
                    vx: (Math.random() - 0.5) * 14,
                    swayAmp: 0.4 + Math.random() * 0.9,
                    swayPhase: Math.random() * Math.PI * 2,
                    rot: Math.random() * Math.PI * 2,
                    rotSpeed: (Math.random() - 0.5) * 0.9,
                    alpha: isCrystal ? (0.55 + Math.random() * 0.35) : (0.35 + Math.random() * 0.5),
                    crystal: isCrystal
                };
            }

            function createGoldSpark(randomY) {
                return {
                    x: Math.random() * width,
                    y: randomY ? Math.random() * height : height + 10,
                    r: 1.2 + Math.random() * 2,
                    vy: -(12 + Math.random() * 18),
                    vx: (Math.random() - 0.5) * 12,
                    phase: Math.random() * Math.PI * 2,
                    alpha: 0.35 + Math.random() * 0.45
                };
            }

            function initParticles() {
                const flakeCount = width < 768 ? 42 : 74;
                const sparkCount = width < 768 ? 14 : 24;
                flakes = [];
                goldSparks = [];
                for (let i = 0; i < flakeCount; i++) {
                    flakes.push(createFlake(true));
                }
                for (let i = 0; i < sparkCount; i++) {
                    goldSparks.push(createGoldSpark(true));
                }
            }

            function spawnFirework(x, y, count, maxAlpha) {
                const colors = ['#fde047', '#fb7185', '#38bdf8', '#34d399', '#c084fc', '#ffffff'];
                for (let i = 0; i < count; i++) {
                    const angle = (Math.PI * 2 * i) / count + (Math.random() - 0.5) * 0.35;
                    const speed = 55 + Math.random() * 125;
                    bursts.push({
                        x: x,
                        y: y,
                        vx: Math.cos(angle) * speed,
                        vy: Math.sin(angle) * speed - 25,
                        r: 1.6 + Math.random() * 2.2,
                        life: 0,
                        maxLife: 0.75 + Math.random() * 0.45,
                        maxAlpha: maxAlpha,
                        color: colors[i % colors.length]
                    });
                }
            }

            function drawCrystalFlake(f) {
                ctx.save();
                ctx.translate(f.x, f.y);
                ctx.rotate(f.rot);
                ctx.globalAlpha = f.alpha;
                ctx.strokeStyle = 'rgba(255, 255, 255, 0.95)';
                ctx.shadowColor = 'rgba(147, 197, 253, 0.85)';
                ctx.shadowBlur = 6;
                ctx.lineWidth = 1.05;
                ctx.lineCap = 'round';
                const arm = f.r;
                for (let a = 0; a < 6; a++) {
                    ctx.rotate(Math.PI / 3);
                    ctx.beginPath();
                    ctx.moveTo(0, 0);
                    ctx.lineTo(0, -arm);
                    ctx.moveTo(0, -arm * 0.58);
                    ctx.lineTo(-arm * 0.26, -arm * 0.78);
                    ctx.moveTo(0, -arm * 0.58);
                    ctx.lineTo(arm * 0.26, -arm * 0.78);
                    ctx.stroke();
                }
                ctx.restore();
            }

            function renderFrame(ts) {
                if (!lastTs) lastTs = ts;
                const dt = Math.min((ts - lastTs) / 1000, 0.05);
                lastTs = ts;
                elapsedTime += dt;

                ctx.clearRect(0, 0, width, height);

                if (elapsedTime >= nextAutoFireworkAt) {
                    spawnFirework(
                        width * (0.15 + Math.random() * 0.7),
                        height * (0.12 + Math.random() * 0.22),
                        18,
                        0.65
                    );
                    nextAutoFireworkAt = elapsedTime + 4.2 + Math.random() * 2.8;
                }

                for (let i = 0; i < flakes.length; i++) {
                    const f = flakes[i];
                    f.swayPhase += dt * 1.4;
                    f.rot += f.rotSpeed * dt;
                    f.x += (f.vx + Math.sin(f.swayPhase) * f.swayAmp * 16) * dt;
                    f.y += f.vy * dt;

                    if (f.y > height + 16) {
                        flakes[i] = createFlake(false);
                        continue;
                    }
                    if (f.x < -16) f.x = width + 16;
                    if (f.x > width + 16) f.x = -16;

                    if (f.crystal) {
                        drawCrystalFlake(f);
                    } else {
                        ctx.save();
                        ctx.globalAlpha = f.alpha;
                        ctx.fillStyle = '#ffffff';
                        ctx.shadowColor = 'rgba(186, 230, 253, 0.9)';
                        ctx.shadowBlur = f.r * 2.2;
                        ctx.beginPath();
                        ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
                        ctx.fill();
                        ctx.restore();
                    }
                }

                for (let k = 0; k < goldSparks.length; k++) {
                    const g = goldSparks[k];
                    g.phase += dt * 3.2;
                    g.x += (g.vx + Math.sin(g.phase) * 8) * dt;
                    g.y += g.vy * dt;
                    if (g.y < -12) {
                        goldSparks[k] = createGoldSpark(false);
                        continue;
                    }
                    const twinkle = 0.55 + 0.45 * Math.sin(g.phase * 1.5);
                    ctx.save();
                    ctx.globalAlpha = g.alpha * twinkle;
                    ctx.fillStyle = '#fde047';
                    ctx.shadowColor = 'rgba(250, 204, 21, 0.95)';
                    ctx.shadowBlur = 8;
                    ctx.beginPath();
                    ctx.arc(g.x, g.y, g.r, 0, Math.PI * 2);
                    ctx.fill();
                    ctx.restore();
                }

                for (let j = bursts.length - 1; j >= 0; j--) {
                    const b = bursts[j];
                    b.life += dt;
                    if (b.life >= b.maxLife) {
                        bursts.splice(j, 1);
                        continue;
                    }
                    b.vy += 180 * dt;
                    b.x += b.vx * dt;
                    b.y += b.vy * dt;
                    const progress = 1 - b.life / b.maxLife;
                    ctx.save();
                    ctx.globalAlpha = progress * b.maxAlpha;
                    ctx.fillStyle = b.color;
                    ctx.shadowColor = b.color;
                    ctx.shadowBlur = 8;
                    ctx.beginPath();
                    ctx.arc(b.x, b.y, b.r * progress, 0, Math.PI * 2);
                    ctx.fill();
                    ctx.restore();
                }

                requestAnimationFrame(renderFrame);
            }

            resizeCanvas();
            initParticles();
            if (!prefersReducedMotion) {
                requestAnimationFrame(renderFrame);
                document.addEventListener('pointerdown', function(e) {
                    spawnFirework(e.clientX, e.clientY, 14, 0.9);
                }, { passive: true });

                const santaFlightEl = document.getElementById('ny-santa-flight');
                if (santaFlightEl) {
                    santaFlightEl.addEventListener('click', function(e) {
                        e.stopPropagation();
                        spawnFirework(e.clientX, e.clientY, 30, 1);
                    });
                }

                const sceneBadgeEl = document.getElementById('ny-scene-badge');
                if (sceneBadgeEl) {
                    sceneBadgeEl.addEventListener('click', function(e) {
                        e.stopPropagation();
                        const r = sceneBadgeEl.getBoundingClientRect();
                        spawnFirework(r.left + r.width / 2, r.top + r.height / 2, 28, 1);
                    });
                }
            }

            window.addEventListener('resize', function() {
                resizeCanvas();
                initParticles();
            });
        }
    });
</script>

<?php
$content = ob_get_clean();
$title = 'Главная страница';
include __DIR__ . '/../layout.php';
?>