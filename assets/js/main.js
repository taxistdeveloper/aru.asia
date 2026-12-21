/**
 * ОСНОВНОЙ JAVASCRIPT ФАЙЛ
 *
 * Здесь общие функции для всего приложения
 */

// Время из БД уже в часовом поясе приложения (Asia/Almaty).
// Не используем new Date("YYYY-MM-DD HH:MM:SS") — браузер берёт свой пояс
// и на iOS такая строка часто не парсится.
(function initChatTimeHelpers() {
    var MONTHS = ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля',
        'августа', 'сентября', 'октября', 'ноября', 'декабря'];

    function parseServerDateTime(value) {
        if (!value) return null;
        var m = String(value).trim().match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?)?/);
        if (!m) return null;
        return {
            dateKey: m[1] + '-' + m[2] + '-' + m[3],
            time: (m[4] || '00') + ':' + (m[5] || '00'),
            year: parseInt(m[1], 10),
            month: parseInt(m[2], 10),
            day: parseInt(m[3], 10)
        };
    }

    window.formatServerTime = function(createdAt) {
        var parsed = parseServerDateTime(createdAt);
        return parsed ? parsed.time : '';
    };

    window.getServerDateKey = function(createdAt) {
        var parsed = parseServerDateTime(createdAt);
        return parsed ? parsed.dateKey : '';
    };

    window.formatChatDateLabel = function(createdAt) {
        var parsed = parseServerDateTime(createdAt);
        if (!parsed) return '';
        var today = window.APP_TODAY || '';
        var yesterday = window.APP_YESTERDAY || '';
        if (parsed.dateKey === today) return 'Сегодня';
        if (parsed.dateKey === yesterday) return 'Вчера';
        var label = parsed.day + ' ' + MONTHS[parsed.month - 1];
        var todayYear = today ? parseInt(today.slice(0, 4), 10) : (new Date()).getFullYear();
        if (parsed.year !== todayYear) label += ' ' + parsed.year;
        return label;
    };

    window.ensureChatDateSeparator = function(container, createdAt) {
        if (!container) return;
        var key = window.getServerDateKey(createdAt);
        if (!key) return;

        var empty = container.querySelector('.wa-empty-state');
        if (empty) empty.remove();

        var lastDateKey = null;
        var children = Array.from(container.children);
        for (var i = children.length - 1; i >= 0; i--) {
            if (children[i].classList.contains('wa-date-sep')) {
                lastDateKey = children[i].getAttribute('data-date-key');
                break;
            }
        }
        if (lastDateKey === key) return;

        var sep = document.createElement('div');
        sep.className = 'wa-date-sep';
        sep.setAttribute('data-date-key', key);
        sep.innerHTML = '<span>' + window.formatChatDateLabel(createdAt) + '</span>';
        container.appendChild(sep);
    };
})();

// Обход бага встроенного PhotoPickerDialog в Chrome/Chromium на Android (серые квадраты вместо превью).
// Если у <input type="file"> указан accept только для изображений, Chrome открывает свой
// встроенный пикер, у которого на части Android-устройств (особенно MIUI/HyperOS) падает
// декодер миниатюр. На Android снимаем accept, чтобы открывалась системная галерея/файлы,
// и проверяем формат выбранных файлов на клиенте (iOS и ПК не затрагиваются).
(function initAndroidImagePickerFix() {
    var MIME_TO_EXTENSIONS = {
        'image/jpeg': ['jpg', 'jpeg'],
        'image/jpg': ['jpg', 'jpeg'],
        'image/pjpeg': ['jpg', 'jpeg'],
        'image/png': ['png'],
        'image/gif': ['gif'],
        'image/webp': ['webp'],
        'image/bmp': ['bmp'],
        'image/heic': ['heic'],
        'image/heif': ['heif'],
        'image/avif': ['avif']
    };
    var GENERIC_IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'heic', 'heif', 'avif'];

    function parseAcceptTokens(accept) {
        if (!accept) return [];
        return String(accept)
            .split(',')
            .map(function(token) { return token.trim().toLowerCase(); })
            .filter(Boolean);
    }

    function isImageOnlyAccept(accept) {
        var tokens = parseAcceptTokens(accept);
        if (tokens.length === 0) return false;
        return tokens.every(function(token) {
            if (token.indexOf('image/') === 0) return true;
            if (token.charAt(0) === '.') {
                return GENERIC_IMAGE_EXTENSIONS.indexOf(token.slice(1)) !== -1;
            }
            return false;
        });
    }

    function getFileExtension(name) {
        if (!name) return '';
        var match = String(name).toLowerCase().match(/\.([a-z0-9]+)$/);
        return match ? match[1] : '';
    }

    function isAcceptedImageFile(file, accept) {
        if (!file) return false;
        var tokens = parseAcceptTokens(accept);
        if (tokens.length === 0) return true;

        var rawType = (file.type || '').toLowerCase().trim();
        var hasReliableMime = rawType !== '' && rawType !== 'application/octet-stream';
        var ext = getFileExtension(file.name);

        for (var i = 0; i < tokens.length; i++) {
            var token = tokens[i];
            if (token === 'image/*') {
                if (hasReliableMime) {
                    if (rawType.indexOf('image/') === 0) return true;
                } else if (ext && GENERIC_IMAGE_EXTENSIONS.indexOf(ext) !== -1) {
                    return true;
                }
            } else if (token.indexOf('image/') === 0) {
                var allowedExts = MIME_TO_EXTENSIONS[token] || [];
                if (hasReliableMime) {
                    if (rawType === token) return true;
                    if ((token === 'image/jpeg' || token === 'image/jpg') && (rawType === 'image/jpeg' || rawType === 'image/pjpeg' || rawType === 'image/jpg')) {
                        return true;
                    }
                } else if (ext && allowedExts.indexOf(ext) !== -1) {
                    return true;
                }
            } else if (token.charAt(0) === '.') {
                if (ext && ('.' + ext) === token) return true;
            }
        }
        return false;
    }

    function formatAllowedHint(accept) {
        var tokens = parseAcceptTokens(accept);
        if (tokens.indexOf('image/*') !== -1) {
            return 'JPG, PNG, GIF или WebP';
        }
        var labels = [];
        var add = function(label) {
            if (labels.indexOf(label) === -1) labels.push(label);
        };
        tokens.forEach(function(token) {
            if (token === 'image/jpeg' || token === 'image/jpg' || token === '.jpg' || token === '.jpeg') add('JPG');
            else if (token === 'image/png' || token === '.png') add('PNG');
            else if (token === 'image/gif' || token === '.gif') add('GIF');
            else if (token === 'image/webp' || token === '.webp') add('WebP');
        });
        if (labels.length === 0) return 'JPG, PNG, GIF или WebP';
        if (labels.length === 1) return labels[0];
        return labels.slice(0, -1).join(', ') + ' или ' + labels[labels.length - 1];
    }

    function notifyInvalidFile(message, type) {
        if (typeof window.showToast === 'function') {
            window.showToast(message, type || 'danger', 5000);
        } else {
            window.alert(message);
        }
    }

    window.isAcceptedImageFile = isAcceptedImageFile;

    var isAndroid = /Android/i.test(navigator.userAgent || '');
    if (!isAndroid) return;

    function patchInput(input) {
        if (!input || input.tagName !== 'INPUT' || input.type !== 'file') return;
        if (input.hasAttribute('capture') || input.hasAttribute('data-keep-android-picker')) return;
        if (input.dataset.originalAccept) return;

        var accept = input.getAttribute('accept');
        if (!isImageOnlyAccept(accept)) return;

        input.dataset.originalAccept = accept;
        input.removeAttribute('accept');
    }

    function patchAllInputs() {
        var inputs = document.querySelectorAll('input[type="file"][accept]');
        for (var i = 0; i < inputs.length; i++) {
            patchInput(inputs[i]);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', patchAllInputs);
    } else {
        patchAllInputs();
    }

    // Страховка для динамически добавленных input[type="file"] до открытия системного диалога
    document.addEventListener('click', function(e) {
        var target = e.target;
        if (target && target.tagName === 'INPUT' && target.type === 'file') {
            patchInput(target);
        } else if (target && target.closest) {
            var label = target.closest('label[for]');
            if (label) {
                var forId = label.getAttribute('for');
                if (forId) {
                    patchInput(document.getElementById(forId));
                }
            }
        }
    }, true);

    // Клиентская проверка формата в capture-фазе до обработчиков отдельных страниц
    document.addEventListener('change', function(e) {
        var input = e.target;
        if (!input || input.tagName !== 'INPUT' || input.type !== 'file') return;

        var originalAccept = input.dataset.originalAccept;
        if (!originalAccept || !input.files || input.files.length === 0) return;

        var files = Array.from(input.files);
        var validFiles = [];
        var invalidFiles = [];

        for (var i = 0; i < files.length; i++) {
            if (isAcceptedImageFile(files[i], originalAccept)) {
                validFiles.push(files[i]);
            } else {
                invalidFiles.push(files[i]);
            }
        }

        if (invalidFiles.length === 0) return;

        var formatsHint = formatAllowedHint(originalAccept);

        if (!input.multiple || validFiles.length === 0) {
            input.value = '';
            e.stopImmediatePropagation();
            notifyInvalidFile('Пожалуйста, выберите изображение в формате ' + formatsHint, 'danger');
            return;
        }

        // Для множественной загрузки оставляем только валидные фото и предупреждаем о пропущенных
        try {
            var dt = new DataTransfer();
            for (var j = 0; j < validFiles.length; j++) {
                dt.items.add(validFiles[j]);
            }
            input.files = dt.files;
            notifyInvalidFile(
                'Пропущено файлов неподходящего формата: ' + invalidFiles.length + '. Поддерживаются ' + formatsHint,
                'warning'
            );
        } catch (err) {
            input.value = '';
            e.stopImmediatePropagation();
            notifyInvalidFile('Можно загружать только изображения (' + formatsHint + ')', 'danger');
        }
    }, true);
})();

// Heartbeat: пока вкладка открыта — пользователь онлайн
(function initPresenceHeartbeat() {
    if (typeof IS_LOGGED_IN === 'undefined' || !IS_LOGGED_IN) return;
    if (typeof BASE_URL === 'undefined') return;

    function pingPresence() {
        if (document.hidden) return;
        fetch(BASE_URL + 'api/presence', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-store'
        }).catch(function() { /* ignore */ });
    }

    pingPresence();
    setInterval(pingPresence, 60000);

    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) {
            pingPresence();
        }
    });
})();

// Регистрация Service Worker для PWA
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function() {
        const swPath = typeof BASE_URL !== 'undefined' ? BASE_URL + 'service-worker.js' : '/aru-app/service-worker.js';
        // updateViaCache: 'none' — иначе на проде браузер может долго отдавать старый SW из HTTP-кэша
        navigator.serviceWorker.register(swPath, { updateViaCache: 'none' })
            .then(function(registration) {
                console.log('Service Worker зарегистрирован:', registration.scope);

                // Проверяем обновления service worker каждые 60 секунд
                setInterval(function() {
                    registration.update();
                }, 60000);

                // Обработка обновления service worker
                registration.addEventListener('updatefound', function() {
                    const newWorker = registration.installing;
                    console.log('Найдена новая версия Service Worker');

                    newWorker.addEventListener('statechange', function() {
                        if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                            // Новая версия установлена, перезагружаем страницу для активации
                            console.log('Новая версия Service Worker установлена. Перезагрузка страницы...');
                            window.location.reload();
                        }
                    });
                });
            })
            .catch(function(error) {
                console.error('Ошибка регистрации Service Worker:', error);
            });
    });
}

/**
 * Функция для ручного обновления Service Worker
 * Можно вызвать из консоли браузера: updateServiceWorker()
 */
window.updateServiceWorker = async function() {
    if ('serviceWorker' in navigator) {
        try {
            const registrations = await navigator.serviceWorker.getRegistrations();
            for (let registration of registrations) {
                await registration.unregister();
                console.log('Service Worker отменен');
            }

            // Перезагружаем страницу для повторной регистрации
            console.log('Перезагрузка страницы для обновления Service Worker...');
            window.location.reload();
        } catch (error) {
            console.error('Ошибка при обновлении Service Worker:', error);
        }
    } else {
        console.log('Service Worker не поддерживается в этом браузере');
    }
};

// Инициализация приложения
document.addEventListener('DOMContentLoaded', function() {
    console.log('Tanisu App загружен');

    // Прокрутка к последнему сообщению в чате
    const messagesContainer = document.querySelector('.card-body[style*="overflow-y"]');
    if (messagesContainer) {
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

});

// PWA: после загрузки страницы и (по возможности) активации Service Worker —
// иначе Chrome может не успеть выдать beforeinstallprompt до клика «Установить».
window.addEventListener('load', function() {
    const runPwaInit = function() {
        if (typeof initializePWAInstall === 'function') {
            initializePWAInstall();
        }
    };
    if ('serviceWorker' in navigator) {
        Promise.race([
            navigator.serviceWorker.ready,
            new Promise(function(resolve) {
                setTimeout(resolve, 4000);
            })
        ]).then(runPwaInit).catch(runPwaInit);
    } else {
        runPwaInit();
    }
});

// Функция для получения геолокации
function getCurrentLocation() {
    return new Promise((resolve, reject) => {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                position => resolve({
                    lat: position.coords.latitude,
                    lon: position.coords.longitude
                }),
                error => reject(error)
            );
        } else {
            reject(new Error('Геолокация не поддерживается'));
        }
    });
}

// Валидация форм
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (form && !form.checkValidity()) {
        form.classList.add('was-validated');
        return false;
    }
    return true;
}

// Система уведомлений о новых сообщениях
(function() {
    let lastCheckTime = new Date().toISOString();
    let checkInterval = null;
    let lastKnownUnreadCount = 0;
    let lastKnownUnreadEventsCount = null; // null = ещё не инициализировано (не пушим при первой загрузке)
    let lastNotifiedEventMessageId = null;

    function isOpenEventChat(eventId) {
        if (!eventId) return false;
        try {
            const params = new URLSearchParams(window.location.search);
            const openId = params.get('event_id');
            const path = window.location.pathname || '';
            return path.indexOf('/messages/event') !== -1 && String(openId) === String(eventId);
        } catch (e) {
            return false;
        }
    }

    function showEventMessagePush(latest) {
        if (!latest || !latest.event_id) return;
        if (isOpenEventChat(latest.event_id)) return;
        if (latest.id && String(latest.id) === String(lastNotifiedEventMessageId)) return;
        if (!('Notification' in window) || Notification.permission !== 'granted') return;

        lastNotifiedEventMessageId = latest.id || null;

        const eventTitle = latest.event_title || 'мероприятии';
        const fromName = latest.from_name || 'Пользователь';
        const messageText = (latest.message || '').toString();
        const body = fromName + ': ' + (messageText.length > 100 ? messageText.slice(0, 100) + '…' : messageText);
        const tag = 'event_message_' + latest.event_id + '_' + (latest.from_user_id || '0');
        const url = (typeof BASE_URL !== 'undefined' ? BASE_URL : '/') + 'messages/event?event_id=' + latest.event_id;
        const notificationData = {
            type: 'event_message',
            event_id: latest.event_id,
            from_user_id: latest.from_user_id,
            notification_tag: tag,
            url: url
        };

        const options = {
            body: body,
            tag: tag,
            renotify: true,
            data: notificationData,
            icon: (typeof BASE_URL !== 'undefined' ? BASE_URL : '/') + 'assets/images/icon-192x192.png'
        };

        if ('serviceWorker' in navigator && navigator.serviceWorker.ready) {
            navigator.serviceWorker.ready.then(function(registration) {
                return registration.showNotification('Сообщение: ' + eventTitle, options);
            }).catch(function() {
                try { new Notification('Сообщение: ' + eventTitle, options); } catch (e) { /* ignore */ }
            });
        } else {
            try { new Notification('Сообщение: ' + eventTitle, options); } catch (e) { /* ignore */ }
        }
    }

    // Проверка новых сообщений
    function checkNewMessages() {
        // Проверяем только если пользователь авторизован
        if (typeof BASE_URL === 'undefined') return;

        // Для бейджа всегда берём полное число непрочитанных (без last_check)
        fetch(BASE_URL + 'messages/unread')
            .then(response => response.json())
            .then(data => {
                const count = data.count || 0;
                const hadNewSinceLastPoll = count > lastKnownUnreadCount;
                lastKnownUnreadCount = count;
                updateMessagesBadge(count);

                // Если есть новые сообщения и мы на странице сообщений, обновляем список
                if (hadNewSinceLastPoll && count > 0 && window.location.pathname.includes('messages')) {
                    updateMessagesList();
                }

                // Если мы на странице свиданий/мероприятий или в списке «Мои чаты» — обновляем badge чатов
                const path = window.location.pathname || '';
                if (path.includes('dates') || path.includes('events') || path.includes('dates-list') || path.includes('events-list')) {
                    updateDatesEventsBadges();
                }

                // Обновляем время последней проверки (для подгрузки новых сообщений в открытый чат)
                lastCheckTime = new Date().toISOString();

                // Обновляем синие/серые галочки прочтения в открытом чате
                updateReadReceipts();
            })
            .catch(error => {
                console.error('Ошибка при проверке новых сообщений:', error);
            });

        // Обновляем badge для свиданий в нижней навигации
        fetch(BASE_URL + 'messages/unread-dates-total')
            .then(response => response.json())
            .then(data => {
                const count = data.count || 0;
                updateDatesBadge(count);
            })
            .catch(error => {
                console.error('Ошибка при проверке непрочитанных сообщений из свиданий:', error);
            });

        // Обновляем badge для мероприятий + push + «Мои чаты»
        fetch(BASE_URL + 'messages/unread-events-total')
            .then(response => response.json())
            .then(data => {
                const count = data.count || 0;
                const hadNewEvents = lastKnownUnreadEventsCount !== null && count > lastKnownUnreadEventsCount;
                lastKnownUnreadEventsCount = count;
                updateEventsBadge(count);

                if (hadNewEvents && count > 0) {
                    if (data.latest) {
                        showEventMessagePush(data.latest);
                    }
                    // Сразу обновить бейджи в списке «Мои чаты» / на карточках
                    const path = window.location.pathname || '';
                    if (path.includes('events') || path.includes('events-list')) {
                        updateDatesEventsBadges();
                    }
                }
            })
            .catch(error => {
                console.error('Ошибка при проверке непрочитанных сообщений из мероприятий:', error);
            });
    }

    // Обновление badge для свиданий и мероприятий на страницах dates и events
    function updateDatesEventsBadges() {
        // Получаем все ссылки на чаты со свиданиями
        const dateChatLinks = document.querySelectorAll('a[href*="messages/date?date_id="]');
        dateChatLinks.forEach(link => {
            const urlParams = new URLSearchParams(link.getAttribute('href').split('?')[1]);
            const dateId = urlParams.get('date_id');
            if (dateId) {
                fetch(BASE_URL + 'messages/unread-date?date_id=' + dateId + '&last_check=' + encodeURIComponent(lastCheckTime))
                    .then(response => response.json())
                    .then(data => {
                        const count = data.count || 0;
                        updateChatLinkBadge(link, count);
                    })
                    .catch(error => {
                        console.error('Ошибка при проверке непрочитанных сообщений для свидания:', error);
                    });
            }
        });

        // Получаем все ссылки на чаты с мероприятиями
        const eventChatLinks = document.querySelectorAll('a[href*="messages/event?event_id="]');
        eventChatLinks.forEach(link => {
            const urlParams = new URLSearchParams(link.getAttribute('href').split('?')[1]);
            const eventId = urlParams.get('event_id');
            if (eventId) {
                fetch(BASE_URL + 'messages/unread-event?event_id=' + eventId + '&last_check=' + encodeURIComponent(lastCheckTime))
                    .then(response => response.json())
                    .then(data => {
                        const count = data.count || 0;
                        updateChatLinkBadge(link, count);
                    })
                    .catch(error => {
                        console.error('Ошибка при проверке непрочитанных сообщений для мероприятия:', error);
                    });
            }
        });
    }

    // Обновление badge на ссылке чата
    function updateChatLinkBadge(link, count) {
        if (!link) return;

        const isModernChatCard = !!link.closest('.chat-card-modern');
        const isEventModalBtn = link.classList.contains('event-modal-btn-chat');
        const isDateModalBtn = link.classList.contains('date-modal-btn-chat');
        const isDialogItem = !!link.closest('.chat-dialog-item-wrapper') || link.classList.contains('chat-dialog-item');
        const isDropdownItem = !!link.closest('.chats-dropdown') || link.classList.contains('chats-dropdown-item');

        // Убираем чужие Bootstrap-бейджи (дубли от старого JS / кеша SW)
        link.querySelectorAll('span.position-absolute.badge, span.badge.rounded-pill.bg-danger').forEach(function(el) {
            if (
                el.classList.contains('chat-unread-badge-modern') ||
                el.classList.contains('event-modal-badge') ||
                el.classList.contains('date-modal-badge') ||
                el.classList.contains('chat-dialog-unread-badge') ||
                el.classList.contains('chats-dropdown-unread-badge')
            ) {
                return;
            }
            el.remove();
        });

        let badge =
            link.querySelector('.chat-unread-badge-modern') ||
            link.querySelector('.event-modal-badge') ||
            link.querySelector('.date-modal-badge') ||
            link.querySelector('.chat-dialog-unread-badge') ||
            link.querySelector('.chats-dropdown-unread-badge');

        if (count > 0) {
            if (!badge) {
                badge = document.createElement('span');
                if (isModernChatCard) {
                    badge.className = 'chat-unread-badge-modern';
                    const meta = link.querySelector('.chat-meta-modern');
                    (meta || link).appendChild(badge);
                } else if (isEventModalBtn) {
                    badge.className = 'event-modal-badge';
                    link.appendChild(badge);
                } else if (isDateModalBtn) {
                    badge.className = 'date-modal-badge';
                    link.appendChild(badge);
                } else if (isDialogItem) {
                    badge.className = 'chat-dialog-unread-badge';
                    const avatar = link.querySelector('.chat-dialog-avatar');
                    if (avatar) {
                        avatar.appendChild(badge);
                    } else {
                        link.appendChild(badge);
                    }
                } else if (isDropdownItem) {
                    badge.className = 'chats-dropdown-unread-badge';
                    link.appendChild(badge);
                } else {
                    // Неизвестный тип ссылки — не клеим Bootstrap absolute-бейдж
                    return;
                }
            }
            badge.textContent = count > 99 ? '99+' : String(count);
            badge.style.display = '';

            const timeEl = link.querySelector('.chat-time-modern');
            if (timeEl) timeEl.classList.add('has-unread');
        } else {
            if (badge) {
                badge.remove();
            }
            const timeEl = link.querySelector('.chat-time-modern');
            if (timeEl) timeEl.classList.remove('has-unread');
        }
    }

    // Функция для сохранения состояния бейджа в localStorage
    function saveBadgeState(count, isVisible) {
        if (typeof Storage !== 'undefined') {
            localStorage.setItem('messagesBadgeCount', count.toString());
            localStorage.setItem('messagesBadgeVisible', isVisible ? 'true' : 'false');
        }
    }

    // Функция для восстановления состояния бейджа из localStorage
    function restoreBadgeState() {
        if (typeof Storage !== 'undefined') {
            const savedCount = localStorage.getItem('messagesBadgeCount');
            const isManuallyHidden = localStorage.getItem('messagesBadgeManuallyHidden') === 'true';

            // Восстанавливаем бейдж только если он не был скрыт вручную и есть сохраненное значение
            if (!isManuallyHidden && savedCount) {
                const count = parseInt(savedCount, 10);
                if (count > 0) {
                    const badgeMobile = document.getElementById('messages-badge');
                    const badgeDesktop = document.getElementById('messages-badge-desktop');
                    const badgeText = count > 99 ? '99+' : count.toString();

                    console.log('Восстанавливаю бейдж:', { count, badgeMobile: !!badgeMobile, badgeDesktop: !!badgeDesktop });

                    if (badgeMobile) {
                        badgeMobile.textContent = badgeText;
                        badgeMobile.style.display = 'block';
                        badgeMobile.style.visibility = 'visible';
                        badgeMobile.style.opacity = '1';
                    } else {
                        console.warn('Элемент messages-badge не найден в DOM');
                    }
                    if (badgeDesktop) {
                        badgeDesktop.textContent = badgeText;
                        badgeDesktop.style.display = 'block';
                        badgeDesktop.style.visibility = 'visible';
                        badgeDesktop.style.opacity = '1';
                    } else {
                        console.warn('Элемент messages-badge-desktop не найден в DOM');
                    }
                    return count;
                }
            }
        }
        return 0;
    }

    // Обновление badge с количеством непрочитанных сообщений
    // count с сервера — источник истины: 0 = скрыть, >0 = показать
    function updateMessagesBadge(count) {
        const badgeMobile = document.getElementById('messages-badge');
        const badgeDesktop = document.getElementById('messages-badge-desktop');

        let isManuallyHidden = localStorage.getItem('messagesBadgeManuallyHidden') === 'true';
        const savedCount = localStorage.getItem('messagesBadgeCount');
        const lastCount = savedCount ? parseInt(savedCount, 10) : 0;

        // Новые непрочитанные снова показывают бейдж (только если число выросло)
        if (count > 0 && count > lastCount) {
            isManuallyHidden = false;
            localStorage.setItem('messagesBadgeManuallyHidden', 'false');
        }

        // Все прочитано — сразу убираем бейдж и сбрасываем кэш
        if (count === 0) {
            if (badgeMobile) badgeMobile.style.display = 'none';
            if (badgeDesktop) badgeDesktop.style.display = 'none';
            saveBadgeState(0, false);
            localStorage.setItem('messagesBadgeManuallyHidden', 'false');
            return;
        }

        const shouldShow = !isManuallyHidden;
        const badgeText = count > 99 ? '99+' : count.toString();

        if (shouldShow) {
            if (badgeMobile) {
                badgeMobile.textContent = badgeText;
                badgeMobile.style.display = 'block';
                badgeMobile.style.visibility = 'visible';
                badgeMobile.style.opacity = '1';
            }
            if (badgeDesktop) {
                badgeDesktop.textContent = badgeText;
                badgeDesktop.style.display = 'block';
                badgeDesktop.style.visibility = 'visible';
                badgeDesktop.style.opacity = '1';
            }
            saveBadgeState(count, true);
        } else {
            if (badgeMobile) badgeMobile.style.display = 'none';
            if (badgeDesktop) badgeDesktop.style.display = 'none';
            saveBadgeState(count, false);
        }
    }

    // Закрыть системные push по диалогу (и общий тег), когда пользователь открыл чат
    function closeDialogPushNotifications(otherUserId) {
        if (!('serviceWorker' in navigator) || !navigator.serviceWorker.ready) return;

        navigator.serviceWorker.ready.then(function(registration) {
            const tags = ['aru-notification'];
            if (otherUserId) {
                tags.push('message_' + otherUserId);
            }

            tags.forEach(function(tag) {
                registration.getNotifications({ tag: tag }).then(function(notifications) {
                    notifications.forEach(function(notification) {
                        notification.close();
                    });
                });
            });

            // На случай кастомных notification_tag — закрываем все message-* от этого пользователя
            if (otherUserId) {
                registration.getNotifications().then(function(notifications) {
                    notifications.forEach(function(notification) {
                        const data = notification.data || {};
                        if (data.type === 'message' && String(data.from_user_id) === String(otherUserId)) {
                            notification.close();
                        }
                    });
                });
            }
        }).catch(function() { /* ignore */ });
    }

    // Закрыть push по чату мероприятия, когда пользователь открыл этот чат
    function closeEventPushNotifications(eventId) {
        if (!eventId) return;
        if (!('serviceWorker' in navigator) || !navigator.serviceWorker.ready) return;

        navigator.serviceWorker.ready.then(function(registration) {
            registration.getNotifications().then(function(notifications) {
                notifications.forEach(function(notification) {
                    const data = notification.data || {};
                    if (data.type === 'event_message' && String(data.event_id) === String(eventId)) {
                        notification.close();
                    }
                });
            });
        }).catch(function() { /* ignore */ });
    }

    // Экспорт: обновить бейдж сразу после прочтения диалога
    window.refreshMessagesBadge = function() {
        if (typeof BASE_URL === 'undefined') return;
        fetch(BASE_URL + 'messages/unread')
            .then(function(response) { return response.json(); })
            .then(function(data) {
                const count = data.count || 0;
                lastKnownUnreadCount = count;
                updateMessagesBadge(count);
            })
            .catch(function() { /* ignore */ });
    };

    // Скрытие бейджа при клике на ссылку уведомлений
    function hideMessagesBadge() {
        const badgeMobile = document.getElementById('messages-badge');
        const badgeDesktop = document.getElementById('messages-badge-desktop');
        if (badgeMobile) badgeMobile.style.display = 'none';
        if (badgeDesktop) badgeDesktop.style.display = 'none';

        // Сохраняем флаг, что бейдж был скрыт вручную
        localStorage.setItem('messagesBadgeManuallyHidden', 'true');
        localStorage.setItem('messagesBadgeVisible', 'false');
    }

    // Обновление badge для свиданий в нижней навигации
    function updateDatesBadge(count) {
        const badgeDates = document.getElementById('dates-badge');

        if (count > 0) {
            if (badgeDates) {
                badgeDates.textContent = count > 99 ? '99+' : count;
                badgeDates.style.display = 'block';
            }
        } else {
            if (badgeDates) badgeDates.style.display = 'none';
        }
    }

    // Обновление badge для мероприятий в нижней навигации + «Мои чаты»
    function updateEventsBadge(count) {
        const badgeEvents = document.getElementById('events-badge');

        if (count > 0) {
            if (badgeEvents) {
                badgeEvents.textContent = count > 99 ? '99+' : count;
                badgeEvents.style.display = 'block';
            }
        } else {
            if (badgeEvents) badgeEvents.style.display = 'none';
        }

        // Кнопка «Мои чаты» на странице мероприятий
        updateMyEventChatsButtonBadge(count);
    }

    // Бейдж на кнопке «Мои чаты» (events → messages/events-list)
    function updateMyEventChatsButtonBadge(count) {
        const btn = document.querySelector('a.btn-my-chats[href*="messages/events-list"]');
        if (!btn) return;

        let badge = btn.querySelector('.chats-badge');
        if (count > 0) {
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'chats-badge';
                btn.appendChild(badge);
            }
            badge.textContent = count > 99 ? '99+' : String(count);
            badge.style.display = '';
        } else if (badge) {
            badge.remove();
        }
    }

    // Обновление списка сообщений без перезагрузки страницы
    function updateMessagesList() {
        const selectedUserId = window.selectedUserId || new URLSearchParams(window.location.search).get('user_id');
        if (!selectedUserId) return;

        fetch(BASE_URL + 'messages/new?last_check=' + encodeURIComponent(lastCheckTime))
            .then(response => response.json())
            .then(data => {
                const messages = data.messages || [];
                if (messages.length > 0) {
                    // Добавляем новые сообщения в список
                    const messagesContainer = document.getElementById('messages-container') ||
                                             document.querySelector('.card-body[style*="overflow-y"]');
                    if (messagesContainer) {
                        let hasNewMessages = false;
                        messages.forEach(msg => {
                            // Проверяем, не добавлено ли уже это сообщение
                            const existingMsg = messagesContainer.querySelector(`[data-message-id="${msg.id}"]`);
                            if (!existingMsg) {
                                // Добавляем только сообщения из текущего диалога
                                if (msg.from_user_id == selectedUserId || msg.to_user_id == selectedUserId) {
                                    window.addMessageToChat(messagesContainer, msg);
                                    hasNewMessages = true;
                                }
                            }
                        });
                        // Прокручиваем вниз если есть новые сообщения
                        if (hasNewMessages) {
                            messagesContainer.scrollTop = messagesContainer.scrollHeight;
                            // Собеседник смотрит чат — помечаем входящие прочитанными
                            markOpenChatAsRead();
                        }
                    }
                }
            })
            .catch(error => {
                console.error('Ошибка при обновлении списка сообщений:', error);
            });
    }

    function markOpenChatAsRead() {
        if (typeof BASE_URL === 'undefined') return;

        const params = new URLSearchParams(window.location.search);
        const otherUserId = window.selectedUserId || params.get('user_id');
        const dateId = window.dateId || params.get('date_id');
        const eventId = window.eventId || params.get('event_id');

        if (!otherUserId && !eventId) return;

        const body = new URLSearchParams();
        if (otherUserId) body.set('other_user_id', otherUserId);
        if (dateId) body.set('date_id', dateId);
        if (eventId) body.set('event_id', eventId);

        fetch(BASE_URL + 'messages/mark-read', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: body.toString()
        }).catch(function() { /* ignore */ });
    }

    // Серые → синие галочки, когда собеседник открыл чат
    function updateReadReceipts() {
        if (typeof BASE_URL === 'undefined') return;

        const params = new URLSearchParams(window.location.search);
        const otherUserId = window.selectedUserId || params.get('user_id');
        const dateId = window.dateId || params.get('date_id');
        const eventId = window.eventId || params.get('event_id');

        if (!otherUserId && !eventId) return;

        const query = new URLSearchParams();
        if (otherUserId) query.set('other_user_id', otherUserId);
        if (dateId) query.set('date_id', dateId);
        if (eventId) query.set('event_id', eventId);

        fetch(BASE_URL + 'messages/read-receipts?' + query.toString())
            .then(function(response) { return response.json(); })
            .then(function(data) {
                const ids = data.ids || [];
                if (!ids.length) return;

                ids.forEach(function(id) {
                    const item = document.querySelector('[data-message-id="' + id + '"]');
                    if (!item) return;
                    const checks = item.querySelector('.wa-checks');
                    if (checks && !checks.classList.contains('read')) {
                        checks.classList.add('read');
                        checks.setAttribute('title', 'Прочитано');
                    }
                });
            })
            .catch(function() { /* ignore */ });
    }

    // Fallback: только если страница чата сама не задала addMessageToChat
    if (typeof window.addMessageToChat !== 'function') {
        window.addMessageToChat = function(container, msg) {
            const isOwnMessage = msg.from_user_id == (window.currentUserId || 0);
            const messageDiv = document.createElement('div');
            messageDiv.className = 'message-item ' + (isOwnMessage ? 'text-end' : 'text-start');
            messageDiv.setAttribute('data-message-id', msg.id);

            if (typeof window.ensureChatDateSeparator === 'function') {
                window.ensureChatDateSeparator(container, msg.created_at);
            }
            const timeStr = (typeof window.formatServerTime === 'function')
                ? window.formatServerTime(msg.created_at)
                : String(msg.created_at || '').replace('T', ' ').substring(11, 16);

            const empty = container.querySelector('.wa-empty-state, .text-muted.text-center');
            if (empty) empty.remove();

            const senderName = msg.from_full_name || msg.from_email || '';
            const senderHtml = (!isOwnMessage && senderName)
                ? `<div class="message-sender">${escapeHtml(senderName)}</div>`
                : '';
            const checksHtml = isOwnMessage
                ? (() => {
                    const isMsgRead = !!(msg.is_read == 1 || msg.is_read === true || msg.is_read === '1');
                    return `<span class="wa-checks${isMsgRead ? ' read' : ''}" title="${isMsgRead ? 'Прочитано' : 'Доставлено'}"><i class="bi bi-check2-all"></i></span>`;
                })()
                : '';
            const safeMessage = escapeHtml(msg.message || '').replace(/\n/g, '<br>');

            messageDiv.innerHTML = `
                <div class="message-bubble ${isOwnMessage ? 'own' : 'other'}">
                    ${senderHtml}
                    <div class="message-content">${safeMessage}</div>
                    <div class="message-meta">
                        <span class="message-time">${timeStr}</span>
                        ${checksHtml}
                    </div>
                </div>
            `;

            container.appendChild(messageDiv);
        };
    }

    // Экранирование HTML
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Запрос разрешения на уведомления
    function requestNotificationPermission() {
        if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission();
        }
    }

    // Инициализация при загрузке страницы
    document.addEventListener('DOMContentLoaded', function() {
        // Проверяем наличие BASE_URL
        if (typeof BASE_URL === 'undefined') return;

        // Запрашиваем разрешение на уведомления
        requestNotificationPermission();

        // Восстанавливаем состояние бейджа из localStorage при загрузке страницы
        restoreBadgeState();

        // Открыт конкретный диалог — сообщения уже помечены прочитанными на сервере
        const pageParams = new URLSearchParams(window.location.search);
        const openDialogUserId = pageParams.get('user_id');
        const openEventId = pageParams.get('event_id');
        const isMessagesPage = window.location.pathname.includes('messages');
        if (isMessagesPage && openDialogUserId) {
            // Клик по ссылке диалога мог выставить manuallyHidden — сбрасываем,
            // чтобы бейдж отражал оставшиеся непрочитанные после прочтения
            localStorage.setItem('messagesBadgeManuallyHidden', 'false');
            closeDialogPushNotifications(openDialogUserId);
            if (typeof window.refreshMessagesBadge === 'function') {
                window.refreshMessagesBadge();
            }
        }
        if (isMessagesPage && openEventId && window.location.pathname.indexOf('/messages/event') !== -1) {
            closeEventPushNotifications(openEventId);
        }

        // Добавляем обработчики клика на ссылки уведомлений для скрытия бейджа
        // Бейдж скрывается только при клике на «Уведомления» (список), не при входе в диалог
        const messagesLinks = document.querySelectorAll('a[href*="messages"]');
        messagesLinks.forEach(function(link) {
            link.addEventListener('click', function() {
                try {
                    const href = link.getAttribute('href') || '';
                    const url = new URL(href, window.location.origin);
                    // Вход в конкретный диалог / чат — не прячем «насовсем», сервер обновит счётчик
                    if (url.searchParams.has('user_id') || url.searchParams.has('date_id') || url.searchParams.has('event_id')) {
                        return;
                    }
                    if (url.pathname.indexOf('/messages/date') !== -1 || url.pathname.indexOf('/messages/event') !== -1) {
                        return;
                    }
                } catch (e) { /* ignore */ }
                hideMessagesBadge();
            });
        });

        // Первая проверка сразу
        checkNewMessages();

        // Проверяем каждые 2 секунды — чтобы бейдж на «Мероприятия» и «Мои чаты» появлялся сразу
        checkInterval = setInterval(checkNewMessages, 2000);

        // Останавливаем проверку когда страница неактивна
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                if (checkInterval) {
                    clearInterval(checkInterval);
                    checkInterval = null;
                }
            } else {
                if (!checkInterval) {
                    checkNewMessages();
                    checkInterval = setInterval(checkNewMessages, 2000);
                }
            }
        });
    });

    // Очистка при выгрузке страницы
    window.addEventListener('beforeunload', function() {
        if (checkInterval) {
            clearInterval(checkInterval);
        }
    });
})();

/**
 * PWA INSTALL FUNCTIONALITY
 * Обработка установки приложения на главный экран
 */
(function() {
    let deferredPrompt = null;
    const installButton = document.getElementById('pwa-install-button');
    const installBanner = document.getElementById('pwa-install-banner');
    const DISMISS_KEY = 'pwa-install-dismissed';
    const BANNER_KEY = 'pwa-banner-shown';
    const INSTALLED_KEY = 'pwa-installed';

    function isMobileDevice() {
        return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent) ||
               (window.innerWidth <= 768);
    }

    function isInstallDismissed() {
        return localStorage.getItem(DISMISS_KEY) === 'true';
    }

    function isRunningAsPWA() {
        if (window.matchMedia('(display-mode: standalone)').matches) {
            return true;
        }
        if (window.navigator.standalone) {
            return true;
        }
        if (document.referrer.includes('android-app://')) {
            return true;
        }
        return false;
    }

    function isPWAInstalled() {
        if (localStorage.getItem(INSTALLED_KEY) === 'true') {
            return true;
        }
        return isRunningAsPWA();
    }

    function hideInstallBanner() {
        if (installBanner) {
            installBanner.style.display = 'none';
        }
    }

    // Кнопка на /info всегда видна, пока сайт не открыт как установленное приложение
    function setPersistentInstallUIVisible() {
        const show = !isRunningAsPWA();
        document.querySelectorAll('.pwa-install-persistent').forEach(function(el) {
            el.style.display = show ? '' : 'none';
        });
    }

    function setInstallUIVisible(isVisible) {
        if (installButton) {
            installButton.style.display = isVisible ? 'inline-flex' : 'none';
        }
        // Баннер / FAB — промо; persistent-кнопка на info не трогаем
        document.querySelectorAll('.pwa-install-trigger:not(.pwa-install-persistent)').forEach(function(el) {
            el.style.display = isVisible ? '' : 'none';
        });
        // Плавающая кнопка на platform — скрываем весь блок
        document.querySelectorAll('.pwa-fab').forEach(function(el) {
            el.style.display = isVisible ? '' : 'none';
        });
        setPersistentInstallUIVisible();
    }

    function dismissInstallPrompts() {
        localStorage.setItem(DISMISS_KEY, 'true');
        localStorage.setItem(BANNER_KEY, 'true');
        hideInstallBanner();
        setInstallUIVisible(false);
    }

    function markInstalled() {
        localStorage.setItem(INSTALLED_KEY, 'true');
        localStorage.setItem(DISMISS_KEY, 'true');
        localStorage.setItem(BANNER_KEY, 'true');
        hideInstallBanner();
        setInstallUIVisible(false);
        deferredPrompt = null;
    }

    function getDeviceType() {
        const ua = navigator.userAgent || '';
        const isIOS = /iPad|iPhone|iPod/.test(ua) ||
            (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        const isAndroid = /Android/.test(ua);
        const isChrome = /Chrome|CriOS|EdgA|EdgiOS/.test(ua) && !/OPR|Opera/.test(ua);
        const isSafari = /Safari/.test(ua) && !/Chrome|CriOS|FxiOS|EdgiOS|OPiOS/.test(ua);
        const isFirefox = /Firefox|FxiOS/.test(ua);
        // Встроенные браузеры Instagram / Telegram / VK / Facebook — пункта «на экран» часто нет
        const isInAppBrowser = /FBAN|FBAV|Instagram|Line\/|Twitter|TikTok|BytedanceWebview|MicroMessenger|VKAndroidApp|Viber|WhatsApp|Telegram|Snapchat|; wv\)/i.test(ua);
        return { isIOS, isAndroid, isChrome, isSafari, isFirefox, isInAppBrowser };
    }

    window.addEventListener('beforeinstallprompt', function(e) {
        e.preventDefault();
        deferredPrompt = e;

        if (!isPWAInstalled() && !isInstallDismissed() && isMobileDevice()) {
            setInstallUIVisible(true);
        }
    });

    async function installPWA() {
        // Только если сайт уже открыт как приложение — не показываем инструкцию снова
        if (isRunningAsPWA()) {
            markInstalled();
            return;
        }

        const device = getDeviceType();
        const bannerButton = document.getElementById('pwa-install-banner-button');
        const originalText = bannerButton ? bannerButton.innerHTML : '';

        // iOS и in-app: только ручная инструкция
        if (device.isIOS || device.isInAppBrowser || !deferredPrompt) {
            if (bannerButton) {
                bannerButton.disabled = false;
                bannerButton.innerHTML = originalText;
            }
            showInstallInstructions();
            return;
        }

        try {
            await deferredPrompt.prompt();
            const { outcome } = await deferredPrompt.userChoice;

            if (outcome === 'accepted') {
                markInstalled();
                if (bannerButton) {
                    bannerButton.innerHTML = '<i class="bi bi-check-circle me-2"></i>Готово';
                    bannerButton.classList.add('btn-success');
                    bannerButton.classList.remove('btn-light');
                    bannerButton.disabled = true;
                }
            } else if (bannerButton) {
                bannerButton.disabled = false;
                bannerButton.innerHTML = originalText;
            }
        } catch (error) {
            console.error('Ошибка при создании ярлыка:', error);
            if (bannerButton) {
                bannerButton.disabled = false;
                bannerButton.innerHTML = originalText;
            }
            showInstallInstructions();
        }

        deferredPrompt = null;
    }

    document.addEventListener('click', function(e) {
        const target = e.target && e.target.closest &&
            e.target.closest('.pwa-install-trigger, #pwa-install-banner-button, #pwa-install-button');
        if (!target) {
            return;
        }
        e.preventDefault();
        installPWA();
    });

    const closeBannerButton = document.getElementById('pwa-install-close');
    if (closeBannerButton) {
        closeBannerButton.addEventListener('click', function() {
            dismissInstallPrompts();
        });
    }

    window.addEventListener('appinstalled', function() {
        markInstalled();
    });

    function modalFooterHtml() {
        return `
            <div class="modal-footer flex-column align-items-stretch gap-2">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal" id="pwa-modal-done">
                    Уже на экране
                </button>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" id="pwa-modal-dismiss">
                    Больше не показывать
                </button>
                <button type="button" class="btn btn-link text-muted btn-sm" data-bs-dismiss="modal">
                    Закрыть
                </button>
            </div>
        `;
    }

    function buildInstructionBody(device) {
        if (device.isInAppBrowser) {
            return `
                <div class="alert alert-warning mb-3">
                    <strong>Сейчас сайт открыт внутри другого приложения</strong>
                    (Telegram, Instagram и т.п.). В таком меню пункта «на экран» обычно нет.
                </div>
                <ol class="list-group list-group-numbered mb-0">
                    <li class="list-group-item">Нажмите <strong>⋯</strong> или иконку меню вверху</li>
                    <li class="list-group-item">Выберите <strong>«Открыть в браузере»</strong> / <strong>«Open in Chrome»</strong> / <strong>«В Safari»</strong></li>
                    <li class="list-group-item">В обычном браузере снова нажмите кнопку «Добавить на экран» на сайте</li>
                </ol>
            `;
        }

        if (device.isIOS) {
            if (!device.isSafari) {
                return `
                    <div class="alert alert-warning mb-3">
                        На iPhone ярлык можно добавить <strong>только через Safari</strong>.
                        В Chrome / Telegram / Instagram этого пункта в меню нет.
                    </div>
                    <ol class="list-group list-group-numbered mb-0">
                        <li class="list-group-item">Скопируйте адрес сайта из строки браузера</li>
                        <li class="list-group-item">Откройте <strong>Safari</strong> и вставьте адрес</li>
                        <li class="list-group-item">Внизу нажмите <strong>«Поделиться»</strong> <i class="bi bi-box-arrow-up"></i></li>
                        <li class="list-group-item">Прокрутите вниз → <strong>«На экран „Домой“»</strong> → «Добавить»</li>
                    </ol>
                `;
            }
            return `
                <div class="alert alert-info mb-3">
                    <strong>Safari (iPhone / iPad)</strong>
                </div>
                <ol class="list-group list-group-numbered mb-0">
                    <li class="list-group-item">Внизу экрана нажмите <strong>«Поделиться»</strong> <i class="bi bi-box-arrow-up"></i> (квадрат со стрелкой)</li>
                    <li class="list-group-item">Прокрутите список вниз</li>
                    <li class="list-group-item">Нажмите <strong>«На экран „Домой“»</strong> → «Добавить»</li>
                </ol>
                <p class="small text-muted mt-3 mb-0">Важно: ищите именно кнопку «Поделиться» внизу Safari, а не три точки в другом приложении.</p>
            `;
        }

        if (device.isAndroid) {
            if (device.isFirefox) {
                return `
                    <div class="alert alert-info mb-3"><strong>Firefox (Android)</strong></div>
                    <ol class="list-group list-group-numbered mb-0">
                        <li class="list-group-item">Нажмите <strong>три точки</strong> <i class="bi bi-three-dots-vertical"></i></li>
                        <li class="list-group-item"><strong>«Страница»</strong> → <strong>«Добавить на экран Домой»</strong></li>
                        <li class="list-group-item">Подтвердите добавление</li>
                    </ol>
                `;
            }
            return `
                <div class="alert alert-info mb-3"><strong>Chrome / браузер Android</strong></div>
                <ol class="list-group list-group-numbered mb-0">
                    <li class="list-group-item">Нажмите <strong>три точки</strong> <i class="bi bi-three-dots-vertical"></i> справа вверху</li>
                    <li class="list-group-item">Найдите <strong>«Установить приложение»</strong> или <strong>«Добавить на главный экран»</strong>.
                        Иногда пункт спрятан в <strong>«Добавить на гл. экран»</strong> / <strong>«Сохранить и поделиться»</strong> — прокрутите меню вниз.</li>
                    <li class="list-group-item">Подтвердите — ярлык появится на экране телефона</li>
                </ol>
                <p class="small text-muted mt-3 mb-0">Если пункта нет: откройте сайт в обычном Chrome (не из Telegram/Instagram) и обновите страницу.</p>
            `;
        }

        return `
            <div class="alert alert-info mb-3"><strong>Компьютер</strong></div>
            <p class="mb-0">В Chrome: значок установки справа в адресной строке, либо меню ⋮ → «Установить приложение».</p>
        `;
    }

    function showInstallInstructions() {
        const device = getDeviceType();
        const body = buildInstructionBody(device);
        const modalHTML = `
            <div class="modal fade" id="pwa-install-modal" tabindex="-1" aria-labelledby="pwa-install-modal-label" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header bg-primary text-white">
                            <h5 class="modal-title" id="pwa-install-modal-label">
                                <i class="bi bi-phone"></i> Добавить на экран Домой
                            </h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">${body}</div>
                        ${modalFooterHtml()}
                    </div>
                </div>
            </div>
        `;

        const existingModal = document.getElementById('pwa-install-modal');
        if (existingModal) {
            const instance = bootstrap.Modal.getInstance(existingModal);
            if (instance) {
                instance.dispose();
            }
            existingModal.outerHTML = modalHTML;
        } else {
            document.body.insertAdjacentHTML('beforeend', modalHTML);
        }

        const modalEl = document.getElementById('pwa-install-modal');
        const doneBtn = document.getElementById('pwa-modal-done');
        const dismissBtn = document.getElementById('pwa-modal-dismiss');
        if (doneBtn) {
            doneBtn.addEventListener('click', function() {
                markInstalled();
            });
        }
        if (dismissBtn) {
            dismissBtn.addEventListener('click', function() {
                dismissInstallPrompts();
            });
        }

        const modal = new bootstrap.Modal(modalEl);
        modal.show();
    }

    function initializePWAInstall() {
        // Сбрасываем ложный флаг «установлено», если сайт открыт в обычном браузере
        // (часто на проде после «Уже на экране» кнопка пропадала, хотя ярлыка нет)
        if (!isRunningAsPWA() && localStorage.getItem(INSTALLED_KEY) === 'true') {
            localStorage.removeItem(INSTALLED_KEY);
        }

        // На /info кнопку показываем всегда (кроме standalone), даже после «Больше не показывать»
        setPersistentInstallUIVisible();

        if (isRunningAsPWA() || isInstallDismissed()) {
            setInstallUIVisible(false);
            hideInstallBanner();
            return;
        }

        if (isMobileDevice()) {
            setInstallUIVisible(true);
        } else {
            setInstallUIVisible(false);
        }

        setTimeout(function() {
            if (isPWAInstalled() || isInstallDismissed()) {
                hideInstallBanner();
                return;
            }
            if (localStorage.getItem(BANNER_KEY) === 'true') {
                return;
            }
            if (isMobileDevice() && installBanner) {
                installBanner.style.display = 'block';
            }
        }, 10000);
    }

    window.initializePWAInstall = initializePWAInstall;
})();