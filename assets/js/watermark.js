/**
 * ЗАЩИТА ОТ СКРИНШОТОВ И КОПИРОВАНИЯ (ПОЛНЫЙ САЙТ)
 *
 * Реализовано на уровне браузера / PWA:
 * 1. Мгновенная защитная шторка (#aru-screenshot-shield) при:
 *    - нажатии PrintScreen, Cmd/Ctrl+P, Cmd/Ctrl+S, Ctrl/Meta+Shift+S, macOS Cmd+Shift(+3/4/5)
 *    - потере фокуса окна и скрытии вкладки — только на ПК (Ножницы / сторонние скриншотеры)
 *    - попытке очистки буфера обмена после PrintScreen
 * 2. Запрет контекстного меню, перетаскивания изображений и выделения текста
 *    (кроме полей ввода input / textarea / select / contenteditable).
 * 3. Скрытие контента при печати (@media print в style.css).
 */
(function initAruScreenProtection() {
    'use strict';

    var cfg = window.ARU_WATERMARK;
    if (!cfg || !cfg.enabled || cfg.antiScreenshot === false) {
        return;
    }

    var SHIELD_ID = 'aru-screenshot-shield';
    var HOME_URL = String(cfg.homeUrl || (typeof BASE_URL !== 'undefined' ? BASE_URL : '/'));
    var isMutating = false;
    var shieldEl = null;
    var shieldHideTimer = null;
    var focusHideTimer = null;
    var shieldLockedByShortcut = false;
    var isNavigatingHome = false;
    var isTouchDevice = (
        ('ontouchstart' in window) ||
        (navigator.maxTouchPoints && navigator.maxTouchPoints > 0)
    );
    // Телефоны и планшеты (но не ноутбуки с сенсорным экраном и мышью)
    var isMobileDevice = isTouchDevice && (
        typeof window.matchMedia !== 'function' ||
        window.matchMedia('(hover: none) and (pointer: coarse)').matches
    );

    function isEditableTarget(el) {
        if (!el || el.nodeType !== 1) return false;
        var tag = el.tagName;
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') {
            return true;
        }
        if (el.isContentEditable) return true;
        if (typeof el.closest === 'function') {
            return !!el.closest('input, textarea, select, [contenteditable="true"], .allow-select');
        }
        return false;
    }

    function ensureShieldElement() {
        if (!document.body) return null;
        if (shieldEl && document.body.contains(shieldEl)) {
            return shieldEl;
        }
        var existing = document.getElementById(SHIELD_ID);
        if (existing) {
            shieldEl = existing;
            return shieldEl;
        }
        isMutating = true;
        try {
            var el = document.createElement('div');
            el.id = SHIELD_ID;
            el.className = SHIELD_ID;
            el.setAttribute('role', 'alert');
            el.setAttribute('aria-live', 'assertive');
            el.innerHTML =
                '<div class="aru-shield-card">' +
                    '<div class="aru-shield-icon"><i class="bi bi-shield-lock-fill"></i></div>' +
                    '<div class="aru-shield-title">Скриншоты и запись экрана запрещены</div>' +
                    '<div class="aru-shield-subtitle">Вернитесь на страницу, чтобы продолжить</div>' +
                    '<a class="aru-shield-home-btn" href="#">' +
                        '<i class="bi bi-house-door"></i> Главная' +
                    '</a>' +
                '</div>';
            var homeBtn = el.querySelector('.aru-shield-home-btn');
            if (homeBtn) {
                homeBtn.setAttribute('href', HOME_URL);
                var markHomeNav = function(e) {
                    e.stopPropagation();
                    isNavigatingHome = true;
                    if (focusHideTimer) {
                        clearTimeout(focusHideTimer);
                        focusHideTimer = null;
                    }
                };
                homeBtn.addEventListener('touchstart', markHomeNav, { passive: true });
                homeBtn.addEventListener('pointerdown', markHomeNav);
                // Жест прерван (прокрутка, системный жест) — перехода не будет, снимаем шторку
                homeBtn.addEventListener('pointercancel', function() {
                    isNavigatingHome = false;
                    if (!document.hidden) hideShield();
                });
                homeBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    isNavigatingHome = true;
                    hideShield(true);
                    window.location.href = HOME_URL;
                });
            }
            document.body.appendChild(el);
            shieldEl = el;
        } finally {
            isMutating = false;
        }
        return shieldEl;
    }

    function showShield(autoHideMs, subtitleText) {
        var el = ensureShieldElement();
        if (!el) return;

        if (subtitleText) {
            var sub = el.querySelector('.aru-shield-subtitle');
            if (sub) sub.textContent = subtitleText;
        }

        if (shieldHideTimer) {
            clearTimeout(shieldHideTimer);
            shieldHideTimer = null;
        }

        el.classList.add('is-visible');
        document.documentElement.classList.add('aru-screen-blocked');

        if (typeof autoHideMs === 'number' && autoHideMs > 0) {
            shieldLockedByShortcut = true;
            shieldHideTimer = setTimeout(function() {
                shieldLockedByShortcut = false;
                if (!document.hidden && (isTouchDevice || document.hasFocus())) {
                    hideShield();
                }
            }, autoHideMs);
        }
    }

    function hideShield(force) {
        if (!force && shieldLockedByShortcut) return;
        if (shieldHideTimer) {
            clearTimeout(shieldHideTimer);
            shieldHideTimer = null;
        }
        shieldLockedByShortcut = false;
        if (shieldEl) {
            shieldEl.classList.remove('is-visible');
        }
        document.documentElement.classList.remove('aru-screen-blocked');
    }

    function tryClearClipboard() {
        try {
            if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                navigator.clipboard.writeText('').catch(function() { /* ignore */ });
            }
        } catch (e) { /* ignore */ }
    }

    function start() {
        if (!document.body) return;

        ensureShieldElement();

        if (typeof MutationObserver !== 'undefined') {
            var bodyObserver = new MutationObserver(function() {
                if (isMutating) return;
                if (!document.getElementById(SHIELD_ID)) {
                    shieldEl = null;
                    ensureShieldElement();
                }
            });
            bodyObserver.observe(document.body, { childList: true });
        }

        // Перехват клавиш скриншота, печати и сохранения
        window.addEventListener('keydown', function(e) {
            var key = e.key || '';
            var lower = key.toLowerCase();
            var code = e.keyCode || e.which || 0;
            var ctrlOrMeta = e.ctrlKey || e.metaKey;

            // PrintScreen
            if (key === 'PrintScreen' || code === 44) {
                e.preventDefault();
                showShield(2500, 'Создание скриншотов на сайте запрещено');
                tryClearClipboard();
                return;
            }

            // macOS: Cmd+Shift+3/4/5/6 и Windows: Win/Meta+Shift+S
            if (e.metaKey && e.shiftKey) {
                if (lower === '3' || lower === '4' || lower === '5' || lower === '6' || lower === 's') {
                    e.preventDefault();
                    showShield(2500, 'Создание скриншотов на сайте запрещено');
                    tryClearClipboard();
                    return;
                }
                if (!isEditableTarget(e.target) && (key === 'Shift' || key === 'Meta')) {
                    showShield(2000, 'Создание скриншотов на сайте запрещено');
                    return;
                }
            }

            // Ctrl+Shift+S (скриншот браузера / сохранение)
            if (e.ctrlKey && e.shiftKey && lower === 's') {
                e.preventDefault();
                showShield(2200, 'Создание скриншотов на сайте запрещено');
                return;
            }

            // Ctrl/Cmd + P (печать) и Ctrl/Cmd + S (сохранение страницы)
            if (ctrlOrMeta && !e.altKey && (lower === 'p' || lower === 's')) {
                e.preventDefault();
                showShield(1800, 'Печать и сохранение страниц запрещены');
                return;
            }
        }, true);

        // PrintScreen на Windows часто приходит только на keyup
        window.addEventListener('keyup', function(e) {
            var key = e.key || '';
            var code = e.keyCode || e.which || 0;
            if (key === 'PrintScreen' || code === 44) {
                showShield(2500, 'Создание скриншотов на сайте запрещено');
                tryClearClipboard();
            }
        }, true);

        function scheduleFocusHide() {
            if (focusHideTimer) {
                clearTimeout(focusHideTimer);
            }
            focusHideTimer = setTimeout(function() {
                focusHideTimer = null;
                if (!isNavigatingHome && !document.hidden && !shieldLockedByShortcut) {
                    hideShield();
                }
            }, 250);
        }

        // Переключение вкладки / сворачивание окна
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                // На мобильных скриншот не скрывает страницу, а шторка, включённая при
                // сворачивании, мелькала при каждом возврате в приложение.
                if (isMobileDevice) {
                    return;
                }
                if (focusHideTimer) {
                    clearTimeout(focusHideTimer);
                    focusHideTimer = null;
                }
                showShield(0, 'Вернитесь на страницу, чтобы продолжить');
            } else if (!shieldLockedByShortcut) {
                isNavigatingHome = false;
                scheduleFocusHide();
            }
        });

        window.addEventListener('pageshow', function() {
            isNavigatingHome = false;
            hideShield(true);
        });

        window.addEventListener('blur', function() {
            // На мобильных blur приходит от клавиатуры, уведомлений, системных окон и iframe,
            // а парный focus — не всегда, и шторка зависала.
            if (isMobileDevice) {
                return;
            }
            if (focusHideTimer) {
                clearTimeout(focusHideTimer);
                focusHideTimer = null;
            }
            showShield(0, 'Вернитесь на страницу, чтобы продолжить');
        });

        window.addEventListener('focus', function() {
            if (!document.hidden && !shieldLockedByShortcut) {
                isNavigatingHome = false;
                scheduleFocusHide();
            }
        });

        window.addEventListener('pointerdown', function(e) {
            if (e.target && typeof e.target.closest === 'function' && e.target.closest('.aru-shield-home-btn')) {
                return;
            }
            if (!document.hidden && !shieldLockedByShortcut) {
                hideShield();
            }
        }, { passive: true });

        // Доп. страховка при попытке печати через меню браузера
        window.addEventListener('beforeprint', function() {
            showShield(0, 'Печать и сохранение страниц запрещены');
        });
        window.addEventListener('afterprint', function() {
            hideShield(true);
        });

        // Запрет правого клика, перетаскивания и копирования текста (кроме полей ввода)
        document.addEventListener('contextmenu', function(e) {
            if (isEditableTarget(e.target)) return;
            e.preventDefault();
        }, true);

        document.addEventListener('dragstart', function(e) {
            if (isEditableTarget(e.target)) return;
            e.preventDefault();
        }, true);

        document.addEventListener('copy', function(e) {
            if (isEditableTarget(e.target) || isEditableTarget(document.activeElement)) {
                return;
            }
            var sel = window.getSelection ? String(window.getSelection()) : '';
            if (sel && sel.trim().length > 0) {
                e.preventDefault();
            }
        }, true);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
