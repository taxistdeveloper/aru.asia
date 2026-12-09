/**
 * ЗАЩИТА ОТ СКРИНШОТОВ И ДИНАМИЧЕСКИЙ ВОДЯНОЙ ЗНАК (ПОЛНЫЙ САЙТ)
 *
 * Реализовано на уровне браузера / PWA:
 * 1. Динамический полупрозрачный водяной знак поверх всего экрана (ID/имя + время)
 *    с автовосстановлением при попытке скрыть или удалить через DevTools.
 * 2. Мгновенная защитная шторка (#aru-screenshot-shield) при:
 *    - нажатии PrintScreen, Cmd/Ctrl+P, Cmd/Ctrl+S, Ctrl/Meta+Shift+S, macOS Cmd+Shift(+3/4/5)
 *    - потере фокуса окна на ПК (Ножницы / сторонние скриншотеры) и скрытии вкладки
 *    - попытке очистки буфера обмена после PrintScreen
 * 3. Запрет контекстного меню, перетаскивания изображений и выделения текста
 *    (кроме полей ввода input / textarea / contenteditable).
 * 4. Скрытие контента при печати (@media print в style.css).
 */
(function initAruScreenProtection() {
    'use strict';

    var cfg = window.ARU_WATERMARK;
    if (!cfg || !cfg.enabled) {
        return;
    }

    var WATERMARK_ENABLED = cfg.watermark !== false;
    var SHIELD_ENABLED = cfg.antiScreenshot !== false;
    var BASE_LABEL = String(cfg.label || 'aru.asia').trim();
    var SITE_LABEL = String(cfg.site || 'aru.asia').trim();

    var WATERMARK_ID = 'aru-screen-watermark';
    var SHIELD_ID = 'aru-screenshot-shield';

    if (BASE_LABEL.length > 28) {
        BASE_LABEL = BASE_LABEL.slice(0, 27) + '…';
    }

    var isMutating = false;
    var currentTile = null;
    var wmElObserver = null;
    var shieldEl = null;
    var shieldHideTimer = null;
    var shieldLockedByShortcut = false;
    var isTouchDevice = (
        ('ontouchstart' in window) ||
        (navigator.maxTouchPoints && navigator.maxTouchPoints > 0)
    );

    function pad2(n) {
        return n < 10 ? '0' + n : String(n);
    }

    function formatNow() {
        var d = new Date();
        return (
            pad2(d.getDate()) + '.' +
            pad2(d.getMonth() + 1) + '.' +
            d.getFullYear() + ' ' +
            pad2(d.getHours()) + ':' +
            pad2(d.getMinutes())
        );
    }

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

    function applyImportantStyles(el, styles) {
        Object.keys(styles).forEach(function(prop) {
            el.style.setProperty(prop, styles[prop], 'important');
        });
    }

    // ==================== 1. ДИНАМИЧЕСКИЙ ВОДЯНОЙ ЗНАК ====================

    function buildTile() {
        var isSmallScreen = window.innerWidth < 576;
        var width = isSmallScreen ? 210 : 270;
        var height = isSmallScreen ? 150 : 185;
        var dpr = Math.min(window.devicePixelRatio || 1, 2);

        var canvas = document.createElement('canvas');
        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(height * dpr);

        var ctx = canvas.getContext('2d');
        if (!ctx) return null;

        ctx.scale(dpr, dpr);
        ctx.translate(width / 2, height / 2);
        ctx.rotate((-26 * Math.PI) / 180);
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';

        var line1 = BASE_LABEL;
        var line2 = SITE_LABEL + ' • ' + formatNow();

        var primaryFont = '600 12.5px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';
        var secondaryFont = '500 10.5px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';

        ctx.lineJoin = 'round';
        ctx.lineWidth = 2.2;
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.25)';
        ctx.fillStyle = 'rgba(24, 28, 56, 0.13)';

        ctx.font = primaryFont;
        ctx.strokeText(line1, 0, -8);
        ctx.fillText(line1, 0, -8);

        ctx.font = secondaryFont;
        ctx.strokeText(line2, 0, 9);
        ctx.fillText(line2, 0, 9);

        try {
            return {
                url: canvas.toDataURL('image/png'),
                width: width,
                height: height
            };
        } catch (e) {
            return null;
        }
    }

    function applyWatermarkStyle(el, tile) {
        applyImportantStyles(el, {
            'position': 'fixed',
            'top': '0',
            'left': '0',
            'right': '0',
            'bottom': '0',
            'width': '100%',
            'height': '100%',
            'pointer-events': 'none',
            'user-select': 'none',
            '-webkit-user-select': 'none',
            'z-index': '99998',
            'display': 'block',
            'visibility': 'visible',
            'opacity': '1',
            'background-color': 'transparent',
            'background-repeat': 'repeat',
            'background-position': '0 0',
            'background-image': 'url("' + tile.url + '")',
            'background-size': tile.width + 'px ' + tile.height + 'px',
            'transform': 'none',
            'clip-path': 'none',
            'filter': 'none'
        });
    }

    function watchWatermarkElement(el) {
        if (typeof MutationObserver === 'undefined' || !el) return;
        if (wmElObserver) {
            wmElObserver.disconnect();
        }
        wmElObserver = new MutationObserver(function() {
            if (isMutating) return;
            verifyWatermarkIntegrity();
        });
        wmElObserver.observe(el, {
            attributes: true,
            attributeFilter: ['style', 'class', 'hidden']
        });
    }

    function ensureWatermark() {
        if (!WATERMARK_ENABLED || !document.body) return;
        if (!currentTile) {
            currentTile = buildTile();
        }
        if (!currentTile) return;

        isMutating = true;
        try {
            var el = document.getElementById(WATERMARK_ID);
            var created = false;
            if (!el) {
                el = document.createElement('div');
                el.id = WATERMARK_ID;
                el.className = WATERMARK_ID;
                el.setAttribute('aria-hidden', 'true');
                document.body.appendChild(el);
                created = true;
            } else if (el.parentElement !== document.body) {
                document.body.appendChild(el);
                created = true;
            }
            applyWatermarkStyle(el, currentTile);
            if (created || !wmElObserver) {
                watchWatermarkElement(el);
            }
        } finally {
            isMutating = false;
        }
    }

    function verifyWatermarkIntegrity() {
        if (!WATERMARK_ENABLED) return;
        var el = document.getElementById(WATERMARK_ID);
        if (!el || el.parentElement !== document.body) {
            ensureWatermark();
            return;
        }
        var cs = window.getComputedStyle(el);
        if (
            cs.display === 'none' ||
            cs.visibility === 'hidden' ||
            parseFloat(cs.opacity) < 0.8 ||
            cs.backgroundImage === 'none' ||
            cs.position !== 'fixed'
        ) {
            ensureWatermark();
        }
    }

    function refreshWatermarkTile() {
        if (!WATERMARK_ENABLED) return;
        currentTile = buildTile();
        ensureWatermark();
    }

    // ==================== 2. ЗАЩИТНАЯ ШТОРКА ОТ СКРИНШОТОВ ====================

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
                '</div>';
            document.body.appendChild(el);
            shieldEl = el;
        } finally {
            isMutating = false;
        }
        return shieldEl;
    }

    function showShield(autoHideMs, subtitleText) {
        if (!SHIELD_ENABLED) return;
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

    function initAntiScreenshotListeners() {
        if (!SHIELD_ENABLED) return;

        ensureShieldElement();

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
                // Заранее закрываем экран при зажатии Cmd+Shift на macOS (кроме выделения стрелками/редактирования в полях ввода)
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

        // Потеря фокуса / переключение вкладки (Ножницы Windows, сторонние программы, превью задач)
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                showShield(0, 'Вернитесь на страницу, чтобы продолжить');
            } else if (!shieldLockedByShortcut) {
                hideShield();
            }
        });

        window.addEventListener('pagehide', function() {
            showShield(0, 'Вернитесь на страницу, чтобы продолжить');
        });

        // На десктопе скрываем экран при потере фокуса окна (защита от Ножниц/Lightshot/OBS)
        if (!isTouchDevice) {
            window.addEventListener('blur', function() {
                showShield(0, 'Вернитесь в окно приложения, чтобы продолжить');
            });

            window.addEventListener('focus', function() {
                if (!document.hidden && !shieldLockedByShortcut) {
                    hideShield();
                }
            });

            // Если пользователь кликнул или повёл мышью по активному окну — снимаем шторку
            window.addEventListener('pointerdown', function() {
                if (!document.hidden && document.hasFocus() && !shieldLockedByShortcut) {
                    hideShield();
                }
            }, { passive: true });
        }

        // Доп. страховка при попытке печати через меню браузера
        window.addEventListener('beforeprint', function() {
            showShield(0, 'Печать и сохранение страниц запрещены');
        });
        window.addEventListener('afterprint', function() {
            hideShield(true);
        });

        // ==================== 3. ЗАПРЕТ ПРАВОГО КЛИКА И ПЕРЕТАСКИВАНИЯ ====================

        document.addEventListener('contextmenu', function(e) {
            if (isEditableTarget(e.target)) return;
            e.preventDefault();
        }, true);

        document.addEventListener('dragstart', function(e) {
            if (isEditableTarget(e.target)) return;
            e.preventDefault();
        }, true);

        document.addEventListener('copy', function(e) {
            // Разрешаем копирование из полей ввода и программное копирование (например, реферальная ссылка)
            if (isEditableTarget(e.target) || isEditableTarget(document.activeElement)) {
                return;
            }
            var sel = window.getSelection ? String(window.getSelection()) : '';
            if (sel && sel.trim().length > 0) {
                e.preventDefault();
            }
        }, true);
    }

    // ==================== ЗАПУСК ====================

    function start() {
        if (!document.body) return;

        if (WATERMARK_ENABLED) {
            currentTile = buildTile();
            ensureWatermark();

            if (typeof MutationObserver !== 'undefined') {
                var bodyObserver = new MutationObserver(function() {
                    if (isMutating) return;
                    if (!document.getElementById(WATERMARK_ID)) {
                        ensureWatermark();
                    }
                    if (SHIELD_ENABLED && !document.getElementById(SHIELD_ID)) {
                        shieldEl = null;
                        ensureShieldElement();
                    }
                });
                bodyObserver.observe(document.body, { childList: true });
            }

            setInterval(verifyWatermarkIntegrity, 3000);
            setInterval(refreshWatermarkTile, 60000);

            var resizeTimer = null;
            window.addEventListener('resize', function() {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(refreshWatermarkTile, 250);
            });
        }

        if (SHIELD_ENABLED) {
            initAntiScreenshotListeners();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
