<?php

/**
 * СОЗДАНИЕ ОБЪЯВЛЕНИЯ О СВИДАНИИ
 */

ob_start();
?>

<style>
    /* Стиль для красивого select заголовка (общий для мобилы и десктопа) */
    .date-create-form .title-select {
        background: linear-gradient(135deg, #fff0f7 0%, #e9d8fd 100%);
        border-radius: 16px;
        border: 2px solid #f687b3;
        padding: 14px 20px;
        font-weight: 600;
        color: #2d3748;
        box-shadow: 0 8px 20px rgba(214, 51, 132, 0.18);
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 12 12'%3E%3Cpath fill='%23d53f8c' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 18px center;
        background-size: 16px;
        padding-right: 48px;
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .date-create-form .title-select:focus {
        border-color: #d53f8c;
        box-shadow: 0 0 0 4px rgba(214, 51, 132, 0.2);
        background: linear-gradient(135deg, #ffffff 0%, #fff5f7 100%);
        outline: none;
    }

    .dating-free-note {
        border: 1px solid #86efac;
        border-radius: 14px;
        background: linear-gradient(135deg, #ecfdf5 0%, #dcfce7 100%);
        color: #14532d;
        box-shadow: 0 8px 20px rgba(34, 197, 94, 0.12);
    }

    .dating-free-note strong {
        color: #166534;
        font-size: 16px;
    }

    .btn-free-date {
        background: linear-gradient(135deg, #10b981 0%, #22c55e 50%, #16a34a 100%) !important;
        border: none !important;
        color: #ffffff !important;
        box-shadow: 0 12px 24px rgba(22, 163, 74, 0.28);
    }

    .btn-free-date:hover {
        transform: translateY(-2px);
        box-shadow: 0 16px 28px rgba(22, 163, 74, 0.34);
        filter: brightness(1.02);
    }

    /* Иконки в заголовках полей — по теме свиданий */
    .date-create-form .form-label i {
        color: #d53f8c;
        margin-right: 6px;
        font-size: 18px;
        vertical-align: -2px;
    }

    /* Мобильная оптимизация формы создания свидания */
    @media (max-width: 767px) {
        .date-create-container {
            margin: 0;
            padding: 16px;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }

        .date-create-container h2 {
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 24px;
            color: #2d3748;
            text-align: center;
            letter-spacing: -0.5px;
            padding-top: 8px;
        }

        .date-create-form .card {
            border-radius: 20px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
            border: none;
            overflow: hidden;
            background: #ffffff;
        }

        .date-create-form .card-body {
            padding: 24px 20px;
        }

        .date-create-form .mb-3 {
            margin-bottom: 24px !important;
        }

        .date-create-form .form-label {
            font-weight: 700;
            font-size: 16px;
            margin-bottom: 10px;
            color: #2d3748;
            display: block;
            letter-spacing: -0.2px;
        }

        .date-create-form .form-label::after {
            content: '';
            display: block;
            width: 40px;
            height: 3px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            border-radius: 2px;
            margin-top: 4px;
        }

        .date-create-form .form-control,
        .date-create-form .form-select {
            font-size: 16px;
            /* Предотвращает зум на iOS */
            padding: 14px 18px;
            border-radius: 12px;
            border: 2px solid #e2e8f0;
            margin-bottom: 0;
            background-color: #f8fafc;
            transition: all 0.3s ease;
            color: #2d3748;
        }

        .date-create-form .form-control:focus,
        .date-create-form .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.15);
            background-color: #ffffff;
            outline: none;
        }

        .date-create-form .form-control::placeholder {
            color: #a0aec0;
            font-size: 15px;
        }

        .date-create-form .form-text {
            font-size: 13px;
            margin-top: 8px;
            margin-bottom: 0;
            display: block;
            color: #718096;
            line-height: 1.5;
            padding-left: 4px;
        }

        .date-create-form .alert {
            border-radius: 12px;
            padding: 14px 18px;
            font-size: 14px;
            margin-bottom: 20px;
            border: none;
            line-height: 1.6;
        }

        .date-create-form .alert-danger {
            background-color: #fed7d7;
            color: #c53030;
        }

        .date-create-form .alert-warning {
            background-color: #feebc8;
            color: #c05621;
        }

        .date-create-form .alert-info {
            background-color: #bee3f8;
            color: #2c5282;
        }

        .date-create-form .alert-success {
            background-color: #c6f6d5;
            color: #22543d;
        }

        .date-create-form .btn {
            font-size: 17px;
            padding: 16px 24px;
            border-radius: 14px;
            font-weight: 700;
            width: 100%;
            margin-top: 12px;
            transition: all 0.3s ease;
            border: none;
            text-transform: none;
            letter-spacing: 0.3px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .date-create-form .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #ffffff;
        }

        .date-create-form .btn-primary:active {
            transform: translateY(2px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        }

        .date-create-form .btn-secondary {
            width: 100%;
            padding: 14px 20px;
            font-size: 16px;
            margin-bottom: 16px;
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: #ffffff;
            font-weight: 600;
            border: none;
            box-shadow: 0 4px 12px rgba(245, 87, 108, 0.3);
        }

        .date-create-form .btn-secondary:active {
            transform: translateY(2px);
            box-shadow: 0 2px 8px rgba(245, 87, 108, 0.4);
        }

        /* Улучшение date/time на мобильных */
        .date-create-form input[type="datetime-local"],
        .date-create-form input[type="date"],
        .date-create-form input[type="time"] {
            min-height: 52px;
            cursor: pointer;
        }

        /* Улучшение иконок */
        .date-create-form .bi {
            margin-right: 8px;
            font-size: 18px;
            vertical-align: middle;
        }

        /* Разделители между секциями */
        .date-create-form .mb-3:not(:last-child) {
            position: relative;
        }

        .date-create-form .mb-3:not(:last-child)::after {
            content: '';
            position: absolute;
            bottom: -12px;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, #e2e8f0, transparent);
        }

        /* Улучшение для ошибок */
        .date-create-container>.alert {
            border-radius: 14px;
            padding: 16px 20px;
            margin-bottom: 20px;
            font-size: 15px;
            box-shadow: 0 4px 12px rgba(197, 48, 48, 0.15);
        }
    }

    /* Десктоп версия */
    @media (min-width: 768px) {
        .date-create-container {
            max-width: 700px;
            margin: 20px auto;
        }

        .date-create-form .card-body {
            padding: 30px;
        }
    }
</style>

<div class="date-create-container mt-4">
    <h2 class="mb-4">Создать объявление о свидании</h2>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger">
            <?= Helper::escape($error) ?>
        </div>
    <?php endif; ?>



    <form method="POST" action="<?= BASE_URL ?>dates/store" class="date-create-form">
        <div class="card">
            <div class="card-body">
                <div class="mb-3">
                    <label for="title" class="form-label">
                        <i class="bi bi-chat-heart-fill"></i>
                        Заголовок свидания *
                    </label>
                    <select class="form-select title-select"
                        id="title"
                        name="title"
                        required>
                        <option value="">✨Выберите тему свидания: игры, спорт, прогулки, кафе и т.д.</option>
                        <option value="ИНТЕРЕСНО: серьёзные отношения">💍 Серьёзные отношения</option>
                        <option value="ИНТЕРЕСНО: новые друзья">🤝 Новые друзья</option>
                        <option value="ИНТЕРЕСНО: общение-флирт">😉 Общение и флирт</option>
                        <option value="ИНТЕРЕСНО: просто повеселится">🎉 Просто повеселиться</option>
                        <option value="ИНТЕРЕСНО: спонтанное приключение">⚡ Спонтанное приключение</option>
                    </select>
                    <small class="form-text text-muted">
                        Выберите, чего хотите: серьёзных отношений, дружбы, флирта или приключений.
                    </small>
                </div>

                <div class="mb-3">
                    <label for="category_id" class="form-label">
                        <i class="bi bi-collection-play-fill"></i>
                        Категория *
                    </label>
                    <?php if (empty($categories)): ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i>
                            Категории еще не добавлены. Обратитесь к менеджеру для добавления категорий.
                        </div>
                    <?php else: ?>
                        <select class="form-select title-select"
                            id="category_id"
                            name="category_id"
                            required>
                            <option value="">✨ Выберите категорию свидания...</option>
                            <?php foreach ($categories as $category): ?>
                                <?php
                                $nameLower = mb_strtolower($category['name']);
                                $icon = '💘'; // по умолчанию — романтическое

                                // Соцсети / контент
                                if (strpos($nameLower, 'youtube') !== false || strpos($nameLower, 'ютуб') !== false) {
                                    $icon = '📺';
                                } elseif (strpos($nameLower, 'tiktok') !== false || strpos($nameLower, 'тикток') !== false) {
                                    $icon = '🎵';
                                } elseif (strpos($nameLower, 'insta') !== false || strpos($nameLower, 'инста') !== false || strpos($nameLower, 'instagram') !== false) {
                                    $icon = '📸';

                                    // Развлечения / медиа
                                } elseif (strpos($nameLower, 'кино') !== false || strpos($nameLower, 'фильм') !== false || strpos($nameLower, 'cinema') !== false) {
                                    $icon = '🎬';
                                } elseif (strpos($nameLower, 'игр') !== false || strpos($nameLower, 'game') !== false || strpos($nameLower, 'кибер') !== false || strpos($nameLower, 'playstation') !== false || strpos($nameLower, 'ps5') !== false || strpos($nameLower, 'xbox') !== false) {
                                    $icon = '🎮';
                                } elseif (strpos($nameLower, 'настолк') !== false || strpos($nameLower, 'board') !== false) {
                                    $icon = '🎲';
                                } elseif (strpos($nameLower, 'караоке') !== false || strpos($nameLower, 'karaoke') !== false || strpos($nameLower, 'музык') !== false || strpos($nameLower, 'концерт') !== false) {
                                    $icon = '🎤';
                                } elseif (strpos($nameLower, 'вечерин') !== false || strpos($nameLower, 'тусов') !== false) {
                                    $icon = '🎉';

                                    // Еда / напитки
                                } elseif (strpos($nameLower, 'кафе') !== false || strpos($nameLower, 'кофе') !== false) {
                                    $icon = '☕';
                                } elseif (strpos($nameLower, 'ресторан') !== false || strpos($nameLower, 'ужин') !== false || strpos($nameLower, 'dinner') !== false) {
                                    $icon = '🍽️';
                                } elseif (strpos($nameLower, 'бар') !== false || strpos($nameLower, 'кальян') !== false || strpos($nameLower, 'cocktail') !== false || strpos($nameLower, 'паб') !== false) {
                                    $icon = '🍹';

                                    // Активный отдых / спорт
                                } elseif (strpos($nameLower, 'спорт') !== false || strpos($nameLower, 'футбол') !== false || strpos($nameLower, 'баскет') !== false || strpos($nameLower, 'тренаж') !== false || strpos($nameLower, 'фитнес') !== false) {
                                    $icon = '🏃‍♂️';
                                } elseif (strpos($nameLower, 'боулинг') !== false) {
                                    $icon = '🎳';

                                    // Прогулки / природа / путешествия
                                } elseif (strpos($nameLower, 'парк') !== false || strpos($nameLower, 'прогулк') !== false || strpos($nameLower, 'природ') !== false || strpos($nameLower, 'пикник') !== false) {
                                    $icon = '🌳';
                                } elseif (strpos($nameLower, 'путешеств') !== false || strpos($nameLower, 'поездк') !== false || strpos($nameLower, 'trip') !== false || strpos($nameLower, 'travel') !== false) {
                                    $icon = '✈️';

                                    // Темы про отношения / знакомства
                                } elseif (strpos($nameLower, 'серьёз') !== false || strpos($nameLower, 'серьез') !== false || strpos($nameLower, 'отношен') !== false) {
                                    $icon = '❤️';
                                } elseif (strpos($nameLower, 'друз') !== false) {
                                    $icon = '🤝';
                                } elseif (strpos($nameLower, 'флирт') !== false || strpos($nameLower, 'общение') !== false) {
                                    $icon = '😉';
                                } elseif (strpos($nameLower, 'приключ') !== false || strpos($nameLower, 'экстрим') !== false || strpos($nameLower, 'спонтан') !== false) {
                                    $icon = '⚡';
                                }
                                ?>
                                <option value="<?= $category['id'] ?>">
                                    <?= $icon ?> <?= Helper::escape($category['name']) ?>
                                    <?php if ($category['description']): ?>
                                        (<?= Helper::escape($category['description']) ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                    <?php endif; ?>
                </div>

                <input type="hidden" id="date_time" name="date_time" value="">

                <div class="mb-3">
                    <label for="date_part" class="form-label">
                        <i class="bi bi-calendar-event-fill"></i>
                        Дата свидания *
                    </label>
                    <input type="date"
                        class="form-control"
                        id="date_part"
                        min="<?= date('Y-m-d') ?>"
                        max="<?= date('Y-m-d', Helper::getMaxPlanningTimestamp()) ?>"
                        aria-describedby="date_time_hint date_part_error"
                        required>
                    <div id="date_part_error" class="invalid-feedback" role="alert">
                        Выберите дату от <?= date('d.m.Y') ?> до <?= date('d.m.Y', Helper::getMaxPlanningTimestamp()) ?> (в пределах <?= Helper::getMaxPlanningDays() ?> дней от сегодня).
                    </div>
                    <small id="date_time_hint" class="form-text text-muted">
                        Укажите дату от сегодня в пределах <?= Helper::getMaxPlanningDays() ?> дней.
                    </small>
                </div>

                <div class="mb-3">
                    <label for="time_part" class="form-label">
                        <i class="bi bi-clock-fill"></i>
                        Время свидания *
                    </label>
                    <input type="time"
                        class="form-control"
                        id="time_part"
                        aria-describedby="time_part_error"
                        required>
                    <div id="time_part_error" class="invalid-feedback" role="alert">
                        Укажите время свидания.
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-free-date">
                    <i class="bi bi-gift"></i> Разместить БЕСПЛАТНО
                </button>
            </div>
        </div>
    </form>
</div>


<script>
    const dateTimeInput = document.getElementById('date_time');
    const datePartInput = document.getElementById('date_part');
    const timePartInput = document.getElementById('time_part');
    const datePartErrorEl = document.getElementById('date_part_error');
    const timePartErrorEl = document.getElementById('time_part_error');
    const dateCreateForm = document.querySelector('.date-create-form');
    const appTimezoneOffsetMinutes = <?= (int) round(date('Z') / 60) ?>;
    const serverRenderTimestampMs = <?= time() * 1000 ?>;
    const clientRenderTimestampMs = Date.now();
    const fallbackMinDate = <?= json_encode(date('Y-m-d')) ?>;
    const maxDateTime = <?= json_encode(Helper::getMaxPlanningDateTimeLocal()) ?>;
    const maxDate = <?= json_encode(date('Y-m-d', Helper::getMaxPlanningTimestamp())) ?>;
    const maxDateDisplay = <?= json_encode(date('d.m.Y', Helper::getMaxPlanningTimestamp())) ?>;
    const maxDateTimeDisplay = <?= json_encode(date('d.m.Y H:i', Helper::getMaxPlanningTimestamp())) ?>;
    const maxPlanningDays = <?= (int) Helper::getMaxPlanningDays() ?>;
    const dateOverflowMsg = 'Нельзя указать дату позже ' + maxDateDisplay + ' (не более ' + maxPlanningDays + ' дней от сегодня).';
    const dateTimeOverflowMsg = 'Нельзя указать дату и время позже ' + maxDateTimeDisplay + ' (не более ' + maxPlanningDays + ' дней от сегодня).';
    const dateTimeUnderflowMsg = 'Нельзя указать прошедшее время для сегодняшней даты.';
    const dateRequiredMsg = 'Укажите дату свидания.';
    const timeRequiredMsg = 'Укажите время свидания.';

    function getCurrentAppDateTimeParts() {
        const elapsedMs = Date.now() - clientRenderTimestampMs;
        const appNow = new Date(serverRenderTimestampMs + elapsedMs + appTimezoneOffsetMinutes * 60000);
        const pad = function(n) {
            return String(n).padStart(2, '0');
        };
        const date = appNow.getUTCFullYear() + '-' + pad(appNow.getUTCMonth() + 1) + '-' + pad(appNow.getUTCDate());
        const time = pad(appNow.getUTCHours()) + ':' + pad(appNow.getUTCMinutes());
        return { date: date, time: time, dateTime: date + 'T' + time };
    }

    function formatIsoDateDisplay(isoDate) {
        const parts = (isoDate || '').split('-');
        return parts.length === 3 ? (parts[2] + '.' + parts[1] + '.' + parts[0]) : isoDate;
    }

    function syncHiddenDateTime() {
        if (!dateTimeInput) return '';
        const dateVal = datePartInput ? (datePartInput.value || '').trim() : '';
        const timeVal = timePartInput ? (timePartInput.value || '').trim() : '';
        dateTimeInput.value = (dateVal && timeVal) ? (dateVal + 'T' + timeVal) : '';
        return dateTimeInput.value;
    }

    function isDateUnderflow() {
        if (!datePartInput) return false;
        const effectiveMinDate = getCurrentAppDateTimeParts().date || fallbackMinDate;
        datePartInput.min = effectiveMinDate;
        const dateVal = (datePartInput.value || '').trim();
        return Boolean((dateVal && effectiveMinDate && dateVal < effectiveMinDate) || datePartInput.validity.rangeUnderflow);
    }

    function isDateOverflow() {
        if (!datePartInput) return false;
        const dateVal = (datePartInput.value || '').trim();
        return Boolean((dateVal && maxDate && dateVal > maxDate) || datePartInput.validity.rangeOverflow);
    }

    function isDateTimeUnderflow() {
        const dateVal = datePartInput ? (datePartInput.value || '').trim() : '';
        const timeVal = timePartInput ? (timePartInput.value || '').trim() : '';
        if (!dateVal || !timeVal) return false;
        return (dateVal + 'T' + timeVal) < getCurrentAppDateTimeParts().dateTime;
    }

    function isDateTimeOverflow() {
        const dateVal = datePartInput ? (datePartInput.value || '').trim() : '';
        const timeVal = timePartInput ? (timePartInput.value || '').trim() : '';
        if (!dateVal || !timeVal || !maxDateTime) return false;
        return (dateVal + 'T' + timeVal) > maxDateTime;
    }

    function setDateFieldError(inputEl, errorEl, msg, showPopup) {
        if (!inputEl) return;
        if (errorEl) {
            errorEl.textContent = msg;
        }
        inputEl.classList.add('is-invalid');
        inputEl.setCustomValidity(msg);
        if (showPopup && typeof inputEl.reportValidity === 'function') {
            inputEl.reportValidity();
        }
    }

    function clearDateFieldError(inputEl) {
        if (!inputEl) return;
        inputEl.classList.remove('is-invalid');
        inputEl.setCustomValidity('');
    }

    function validateDateRange(showPopup, requireNonEmpty) {
        syncHiddenDateTime();
        let firstFailed = null;
        const effectiveMinDate = getCurrentAppDateTimeParts().date || fallbackMinDate;
        const dateUnderflowMsg = 'Нельзя указать прошедшую дату (раньше ' + formatIsoDateDisplay(effectiveMinDate) + ').';
        const dateVal = datePartInput ? (datePartInput.value || '').trim() : '';
        const timeVal = timePartInput ? (timePartInput.value || '').trim() : '';

        if (datePartInput) {
            if (isDateUnderflow()) {
                setDateFieldError(datePartInput, datePartErrorEl, dateUnderflowMsg, showPopup);
                firstFailed = datePartInput;
            } else if (isDateOverflow()) {
                setDateFieldError(datePartInput, datePartErrorEl, dateOverflowMsg, showPopup);
                firstFailed = datePartInput;
            } else if (requireNonEmpty && !dateVal) {
                setDateFieldError(datePartInput, datePartErrorEl, dateRequiredMsg, false);
                firstFailed = datePartInput;
            } else {
                clearDateFieldError(datePartInput);
            }
        }

        if (timePartInput) {
            if (!isDateUnderflow() && !isDateOverflow() && isDateTimeUnderflow()) {
                setDateFieldError(timePartInput, timePartErrorEl, dateTimeUnderflowMsg, showPopup && !firstFailed);
                if (!firstFailed) firstFailed = timePartInput;
            } else if (!isDateUnderflow() && !isDateOverflow() && isDateTimeOverflow()) {
                setDateFieldError(timePartInput, timePartErrorEl, dateTimeOverflowMsg, showPopup && !firstFailed);
                if (!firstFailed) firstFailed = timePartInput;
            } else if (requireNonEmpty && !timeVal) {
                setDateFieldError(timePartInput, timePartErrorEl, timeRequiredMsg, false);
                if (!firstFailed) firstFailed = timePartInput;
            } else {
                clearDateFieldError(timePartInput);
            }
        }

        return firstFailed;
    }

    if (datePartInput) {
        datePartInput.addEventListener('invalid', function() {
            validateDateRange(false, true);
        });
        datePartInput.addEventListener('input', function() {
            validateDateRange(false, false);
        });
        datePartInput.addEventListener('change', function() {
            validateDateRange(true, false);
        });
    }

    if (timePartInput) {
        timePartInput.addEventListener('invalid', function() {
            validateDateRange(false, true);
        });
        timePartInput.addEventListener('input', function() {
            validateDateRange(false, false);
        });
        timePartInput.addEventListener('change', function() {
            validateDateRange(true, false);
        });
    }

    if (dateCreateForm) {
        dateCreateForm.addEventListener('submit', function(e) {
            const firstInvalidDateEl = validateDateRange(false, true);
            if (firstInvalidDateEl) {
                e.preventDefault();
                firstInvalidDateEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                if (typeof firstInvalidDateEl.reportValidity === 'function') {
                    firstInvalidDateEl.reportValidity();
                }
                firstInvalidDateEl.focus();
            }
        });
    }
</script>

<?php
$content = ob_get_clean();
$title = 'Создать свидание';
include __DIR__ . '/../layout.php';
?>