<?php

/**
 * КОНТРОЛЛЕР МЕРОПРИЯТИЙ
 *
 * Обрабатывает создание и просмотр мероприятий
 */

class EventsController
{
    private $eventModel;
    private $userModel;
    private $messageModel;

    public function __construct()
    {
        $this->eventModel = new Event();
        $this->userModel = new User();
        $this->messageModel = new Message();
    }

    /**
     * Показывает список мероприятий
     */
    public function index()
    {
        // Проверяем, не заблокирован ли профиль пользователя (если авторизован)
        if (Helper::isLoggedIn()) {
            Helper::checkProfileBlocked();
        }

        // Автоматически удаляем просроченные мероприятия
        $this->eventModel->deleteExpired();

        $events = [];
        $myEvents = [];
        $myEventChats = [];
        $userLat = null;
        $userLon = null;
        $currentUserId = null;
        $userEvent = null;

        // Если пользователь авторизован
        if (Helper::isLoggedIn()) {
            $currentUserId = Helper::getUserId();
            $user = $this->userModel->findById($currentUserId);
            $userLat = $user['latitude'] ?? null;
            $userLon = $user['longitude'] ?? null;

            // Получаем активное мероприятие пользователя
            $userEvent = $this->eventModel->getByUserId($currentUserId);

            // Получаем мои мероприятия
            $myEvents = $this->eventModel->getAllByUserId($currentUserId);

            // Получаем мероприятия, в которых пользователь участвует в чате
            $eventIdsWithChat = $this->messageModel->getEventIdsWithChat($currentUserId);
            $myEventChats = [];
            if (!empty($eventIdsWithChat)) {
                $myEventChats = $this->eventModel->getByIds($eventIdsWithChat);
                // Исключаем свои мероприятия из списка чатов
                $myEventIds = array_column($myEvents, 'id');
                $myEventChats = array_filter($myEventChats, function($event) use ($myEventIds, $currentUserId) {
                    return !in_array($event['id'], $myEventIds) && (int)$event['user_id'] !== (int)$currentUserId;
                });
                $myEventChats = array_values($myEventChats);
                
                // Добавляем информацию о непрочитанных сообщениях
                foreach ($myEventChats as &$event) {
                    $event['unread_count'] = $this->messageModel->getUnreadCountForEvent($event['id'], $currentUserId);
                }
            }

            // Получаем мероприятия в радиусе
            if ($userLat && $userLon) {
                $events = $this->eventModel->getInRadius($userLat, $userLon, RADIUS_KM);
            } else {
                // Если у пользователя нет геолокации, показываем все одобренные мероприятия
                $events = $this->eventModel->getAllActive();
                // Добавляем расстояние как 0 или null, так как геолокации нет
                foreach ($events as &$event) {
                    $event['distance'] = 0;
                }
            }

            // Добавляем информацию о непрочитанных сообщениях для моих мероприятий
            foreach ($myEvents as &$event) {
                $event['owner_badges'] = Event::ownerBadges(
                    $event,
                    PaymentService::findForEvent((int)$event['id'], ['paid']) !== null
                );
                $event['unread_count'] = $this->messageModel->getUnreadCountForEvent($event['id'], $currentUserId);
            }

            // Добавляем информацию о непрочитанных сообщениях для других мероприятий
            foreach ($events as &$event) {
                $event['unread_count'] = $this->messageModel->getUnreadCountForEvent($event['id'], $currentUserId);
            }
        } else {
            // Для неавторизованных пользователей показываем все активные мероприятия
            $events = $this->eventModel->getAllActive();
            // Добавляем расстояние как 0 или null, так как геолокации нет
            foreach ($events as &$event) {
                $event['distance'] = 0;
            }
            $myEventChats = [];
        }

        // Постоянные мероприятия своей страны (стоят весь год) — в общем списке, как обычные
        try {
            foreach (DemoEvents::forCountry(DemoEvents::viewerCountry(isset($user) ? $user : null)) as $demo) {
                if ($currentUserId) {
                    $demo['unread_count'] = $this->messageModel->getUnreadCountForEvent($demo['id'], $currentUserId);
                }
                $events[] = $demo;
            }
        } catch (Throwable $e) {
            error_log('EventsController demo events: ' . $e->getMessage());
        }

        View::render('events/index', [
            'events' => $events,
            'myEvents' => $myEvents ?? [],
            'myEventChats' => $myEventChats ?? [],
            'currentUserId' => $currentUserId,
            'userLat' => $userLat,
            'userLon' => $userLon,
            'userEvent' => $userEvent,
            'isMobile' => View::isMobile()
        ]);
    }

    /**
     * Показывает форму создания мероприятия
     */
    public function create()
    {
        if (!Helper::isLoggedIn()) {
            Helper::redirect('auth/login');
            return;
        }

        // Проверяем, не заблокирован ли профиль пользователя
        Helper::checkProfileBlocked();

        // Проверяем, заполнен ли профиль
        Helper::checkProfileComplete();

        $userId = Helper::getUserId();
        $userEvent = $this->eventModel->getByUserId($userId);

        // Проверяем что у пользователя еще нет активного мероприятия
        if ($userEvent) {
            $error = "У вас уже есть активное мероприятие";
        }

        View::render('events/create', [
            'blockNotice' => $this->eventModel->submissionBlockNotice($userId),
            'error' => $error ?? null,
            'isMobile' => View::isMobile()
        ]);
    }

    /**
     * Сохраняет новое мероприятие
     */
    public function store()
    {
        if (!Helper::isLoggedIn()) {
            Helper::redirect('auth/login');
            return;
        }

        // Проверяем, не заблокирован ли профиль пользователя
        Helper::checkProfileBlocked();

        // Проверяем, заполнен ли профиль
        Helper::checkProfileComplete();

        $userId = Helper::getUserId();

        // Пауза после трёх отказов: форма покажет, до какого времени
        if ($this->eventModel->submissionBlockNotice($userId)) {
            Helper::redirect('events/create');
            return;
        }

        // Проверяем что у пользователя еще нет активного мероприятия
        if ($this->eventModel->getByUserId($userId)) {
            $_SESSION['error_message'] = 'У вас уже есть активное мероприятие. Создать новое можно после завершения текущего.';
            Helper::redirect('events/create');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Формируем полный адрес из отдельных полей
            $city = trim($_POST['city'] ?? '');
            $street = trim($_POST['street'] ?? '');
            $houseNumber = trim($_POST['house_number'] ?? '');
            $additionalInfo = trim($_POST['location'] ?? '');

            // Проверяем обязательные поля адреса
            if (empty($city) || empty($street) || empty($houseNumber)) {
                $_SESSION['error_message'] = 'Заполните все поля адреса: город, улица, номер дома';
                Helper::redirect('events/create');
                return;
            }

            // Проверяем наличие координат или геокодируем адрес на сервере
            $latitude = !empty($_POST['latitude']) ? floatval($_POST['latitude']) : null;
            $longitude = !empty($_POST['longitude']) ? floatval($_POST['longitude']) : null;

            if (!$latitude || !$longitude) {
                // Пробуем получить координаты по адресу через Nominatim
                $geocoded = $this->geocodeAddress($houseNumber, $street, $city, $_POST['country'] ?? '');
                if ($geocoded) {
                    $latitude = $geocoded['lat'];
                    $longitude = $geocoded['lon'];
                }
            }

            if (!$latitude || !$longitude) {
                $_SESSION['error_message'] = 'Не удалось определить координаты адреса. Заполните все поля (город, улица, номер дома) и нажмите кнопку "Найти адрес на карте".';
                Helper::redirect('events/create');
                return;
            }

            // Определяем страну по координатам через reverse geocoding
            $country = $this->getCountryByCoordinates($latitude, $longitude);
            if (!$country) {
                // Если не удалось определить, используем страну из формы или по умолчанию
                $country = $_POST['country'] ?? 'Казахстан';
            }

            // Формируем полный адрес с правильной страной
            $fullAddress = $houseNumber . ', ' . $street . ', ' . $city . ', ' . $country;
            if (!empty($additionalInfo)) {
                $fullAddress = $additionalInfo . ', ' . $fullAddress;
            }

            // Проверка даты мероприятия
            $eventDate = trim($_POST['event_date'] ?? '');
            if (empty($eventDate)) {
                $_SESSION['error_message'] = 'Укажите дату и время проведения мероприятия';
                Helper::redirect('events/create');
                return;
            }
            $eventTimestamp = strtotime($eventDate);
            if ($eventTimestamp === false) {
                $_SESSION['error_message'] = 'Неверный формат даты и времени';
                Helper::redirect('events/create');
                return;
            }
            $dateError = Helper::validatePlanningDateTime($eventDate);
            if ($dateError !== null) {
                $_SESSION['error_message'] = $dateError;
                Helper::redirect('events/create');
                return;
            }
            // Преобразуем в формат MySQL (YYYY-MM-DD HH:MM:SS)
            $eventDate = date('Y-m-d H:i:s', $eventTimestamp);

            // Обработка загрузки фото (приоритет у результата редактора обрезки — как в рекламе)
            $photoPath = null;
            $photoCroppedBase64 = trim($_POST['photo_cropped_base64'] ?? '');
            if ($photoCroppedBase64 !== '' && strpos($photoCroppedBase64, 'data:image/') === 0) {
                $b64Result = $this->saveEventPhotoFromDataUrl($photoCroppedBase64);
                if ($b64Result['success']) {
                    $photoPath = $b64Result['filename'];
                } else {
                    $_SESSION['error_message'] = $b64Result['error'] ?? 'Ошибка сохранения обрезанного фото';
                    Helper::redirect('events/create');
                    return;
                }
            } elseif (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $photoPath = Helper::uploadFile($_FILES['photo'], UPLOAD_DIR . 'photos/');
                if (!$photoPath) {
                    $_SESSION['error_message'] = 'Ошибка загрузки фото. Проверьте формат файла (JPG, PNG, GIF, WebP) и размер (максимум 10MB).';
                    Helper::redirect('events/create');
                    return;
                }
            } elseif (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
                $_SESSION['error_message'] = 'Ошибка загрузки фото. Проверьте размер файла (максимум 10MB).';
                Helper::redirect('events/create');
                return;
            }

            if (empty($photoPath)) {
                $_SESSION['error_message'] = 'Загрузите баннер мероприятия';
                Helper::redirect('events/create');
                return;
            }

            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            if (empty($title)) {
                $_SESSION['error_message'] = 'Введите название мероприятия';
                Helper::redirect('events/create');
                return;
            }
            if (empty($description)) {
                $_SESSION['error_message'] = 'Введите описание мероприятия';
                Helper::redirect('events/create');
                return;
            }

            $data = [
                'user_id' => $userId,
                'title' => $title,
                'description' => $description,
                'event_date' => $eventDate,
                'location' => $fullAddress,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'price' => (isset($_POST['price']) && $_POST['price'] !== '' && is_numeric($_POST['price'])) ? (float)$_POST['price'] : 0,
                'currency_code' => $_POST['currency_code'] ?? null,
                'photo' => $photoPath,
                'status' => 'pending' // Новые мероприятия создаются со статусом pending
            ];

            if ($this->eventModel->create($data)) {
                $newEventId = (int)Database::getInstance()->getConnection()->lastInsertId();
                ActivityLogger::info('event.create', 'Мероприятие отправлено на модерацию', 'event', $newEventId ?: null);
                $_SESSION['success_message'] = 'Ваше мероприятие отправлено на модерацию. '
                    . (Event::publishPrice() > 0
                        ? 'Когда модератор его одобрит, мы пришлём ссылку на оплату на email и в «Сообщения».'
                        : 'После одобрения оно появится на сайте.');
                Helper::redirect('events');
            } else {
                $_SESSION['error_message'] = 'Ошибка при создании мероприятия. Попробуйте еще раз.';
                Helper::redirect('events/create');
            }
        }

        Helper::redirect('events/create');
    }

    /**
     * Оплата размещения мероприятия, одобренного модератором
     */
    public function pay()
    {
        if (!Helper::isLoggedIn()) {
            Helper::redirect('auth/login');
            return;
        }
        Helper::checkProfileBlocked();

        $userId = (int)Helper::getUserId();
        $eventId = (int)($_GET['id'] ?? 0);
        $event = $this->eventModel->getById($eventId);
        if (!$event || (int)$event['user_id'] !== $userId) {
            $_SESSION['error_message'] = 'Мероприятие не найдено';
            Helper::redirect('events');
            return;
        }

        // Деньги уже получены, а мероприятие не опубликовано — публикуем, повторно не берём
        if ($event['status'] === 'awaiting_payment' && PaymentService::findForEvent($eventId, ['paid'])) {
            if ($this->eventModel->publishPaid($eventId)) {
                EventNotifier::announce($eventId);
            }
            $event = $this->eventModel->getById($eventId);
        }

        $payment = PaymentService::findForEvent($eventId, ['pending', 'failed']);
        $amount = $payment ? (float)$payment['amount'] : (float)Event::publishPrice();
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && Event::isPayable($event)) {
            if (($_POST['payment_agree'] ?? '') !== '1') {
                $error = 'Подтвердите оплату: нажмите «СОГЛАСЕН ОПЛАТИТЬ».';
            } else {
                if (!$payment && $amount > 0) {
                    $payer = $this->userModel->findById($userId);
                    $paymentId = PaymentService::createPending([
                        'kind' => 'event',
                        'event_id' => $eventId,
                        'user_id' => $userId,
                        'payer_email' => $payer['email'] ?? '',
                        'payer_name' => $payer['full_name'] ?? null,
                        'description' => 'Размещение мероприятия «' . $event['title'] . '»',
                        'amount' => $amount,
                    ]);
                    $payment = $paymentId ? PaymentService::find($paymentId) : null;
                }
                if (!$payment) {
                    $error = 'Не удалось создать заказ на оплату. Попробуйте позже.';
                } elseif (VtbPayment::enabled()) {
                    Helper::redirect('payments/pay?id=' . (int)$payment['id']);
                    return;
                }
            }
        }

        View::render('events/pay', [
            'event' => $event,
            'amount' => $amount,
            'canPay' => Event::isPayable($event) && !($payment && !VtbPayment::enabled()),
            // Без онлайн-оплаты заказ подтверждает администратор
            'awaitingManual' => $payment && !VtbPayment::enabled(),
            'error' => $error,
        ]);
    }

    /**
     * Показывает форму редактирования мероприятия
     */
    public function edit()
    {
        if (!Helper::isLoggedIn()) {
            Helper::redirect('auth/login');
            return;
        }

        // Проверяем, не заблокирован ли профиль пользователя
        Helper::checkProfileBlocked();

        // Проверяем, заполнен ли профиль
        Helper::checkProfileComplete();

        $userId = Helper::getUserId();
        $eventId = $_GET['id'] ?? 0;

        if (!$eventId) {
            Helper::redirect('events');
            return;
        }

        $event = $this->eventModel->getById($eventId);

        // Проверяем, что мероприятие принадлежит текущему пользователю
        if (!$event || (int)$event['user_id'] !== (int)$userId) {
            Helper::redirect('events');
            return;
        }

        if (!Event::isEditable($event)) {
            $_SESSION['error_message'] = 'После одобрения модератором мероприятие нельзя редактировать.';
            Helper::redirect('events');
            return;
        }

        if ($this->isResubmitBlocked($event)) {
            Helper::redirect('events/create');
            return;
        }

        View::render('events/edit', [
            'event' => $event,
            'isMobile' => View::isMobile()
        ]);
    }

    /**
     * Правка ранее отклонённого мероприятия отправляет его на модерацию снова —
     * во время паузы после отказов это недоступно.
     */
    private function isResubmitBlocked(array $event): bool
    {
        return $event['status'] === 'rejected'
            && $this->eventModel->submissionBlockNotice($event['user_id']) !== null;
    }

    /**
     * Обновляет существующее мероприятие
     */
    public function update()
    {
        if (!Helper::isLoggedIn()) {
            Helper::redirect('auth/login');
            return;
        }

        $userId = Helper::getUserId();
        $eventId = $_GET['id'] ?? 0;

        if (!$eventId) {
            Helper::redirect('events');
            return;
        }

        // Проверяем, что мероприятие принадлежит текущему пользователю
        $event = $this->eventModel->getById($eventId);
        if (!$event || (int)$event['user_id'] !== (int)$userId) {
            Helper::redirect('events');
            return;
        }

        if (!Event::isEditable($event)) {
            $_SESSION['error_message'] = 'После одобрения модератором мероприятие нельзя редактировать.';
            Helper::redirect('events');
            return;
        }

        if ($this->isResubmitBlocked($event)) {
            Helper::redirect('events/create');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Формируем полный адрес из отдельных полей
            $city = trim($_POST['city'] ?? '');
            $street = trim($_POST['street'] ?? '');
            $houseNumber = trim($_POST['house_number'] ?? '');
            $additionalInfo = trim($_POST['location'] ?? '');

            // Проверяем обязательные поля адреса
            if (empty($city) || empty($street) || empty($houseNumber)) {
                $_SESSION['error_message'] = 'Заполните все поля адреса: город, улица, номер дома';
                Helper::redirect('events/edit?id=' . $eventId);
                return;
            }

            // Проверяем наличие координат
            $latitude = !empty($_POST['latitude']) ? floatval($_POST['latitude']) : null;
            $longitude = !empty($_POST['longitude']) ? floatval($_POST['longitude']) : null;

            if (!$latitude || !$longitude) {
                $_SESSION['error_message'] = 'Необходимо найти адрес на карте. Нажмите кнопку "Найти адрес на карте" после заполнения адреса.';
                Helper::redirect('events/edit?id=' . $eventId);
                return;
            }

            // Определяем страну по координатам через reverse geocoding
            $country = $this->getCountryByCoordinates($latitude, $longitude);
            if (!$country) {
                // Если не удалось определить, используем страну из формы или по умолчанию
                $country = $_POST['country'] ?? 'Казахстан';
            }

            // Формируем полный адрес с правильной страной
            $fullAddress = $houseNumber . ', ' . $street . ', ' . $city . ', ' . $country;
            if (!empty($additionalInfo)) {
                $fullAddress = $additionalInfo . ', ' . $fullAddress;
            }

            // Обработка загрузки фото (приоритет у обрезанного изображения из редактора)
            $photoPath = $event['photo'] ?? null;
            $photoCroppedBase64 = trim($_POST['photo_cropped_base64'] ?? '');
            if ($photoCroppedBase64 !== '' && strpos($photoCroppedBase64, 'data:image/') === 0) {
                $b64Result = $this->saveEventPhotoFromDataUrl($photoCroppedBase64);
                if ($b64Result['success']) {
                    if (!empty($event['photo']) && file_exists(UPLOAD_DIR . 'photos/' . $event['photo'])) {
                        @unlink(UPLOAD_DIR . 'photos/' . $event['photo']);
                    }
                    $photoPath = $b64Result['filename'];
                } else {
                    $_SESSION['error_message'] = $b64Result['error'] ?? 'Ошибка сохранения обрезанного фото';
                    Helper::redirect('events/edit?id=' . $eventId);
                    return;
                }
            } elseif (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $newPath = Helper::uploadFile($_FILES['photo'], UPLOAD_DIR . 'photos/');
                if (!$newPath) {
                    $_SESSION['error_message'] = 'Ошибка загрузки фото. Проверьте формат файла (JPG, PNG, GIF, WebP) и размер (максимум 10MB).';
                    Helper::redirect('events/edit?id=' . $eventId);
                    return;
                }
                if (!empty($event['photo']) && file_exists(UPLOAD_DIR . 'photos/' . $event['photo'])) {
                    @unlink(UPLOAD_DIR . 'photos/' . $event['photo']);
                }
                $photoPath = $newPath;
            }

            $eventDate = trim($_POST['event_date'] ?? '');
            $dateError = Helper::validatePlanningDateTime($eventDate);
            if ($dateError !== null) {
                $_SESSION['error_message'] = $dateError;
                Helper::redirect('events/edit?id=' . $eventId);
                return;
            }

            $data = [
                'title' => $_POST['title'] ?? '',
                'description' => $_POST['description'] ?? '',
                'event_date' => $eventDate,
                'location' => $fullAddress,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'price' => (isset($_POST['price']) && $_POST['price'] !== '' && is_numeric($_POST['price'])) ? (float)$_POST['price'] : 0,
                'currency_code' => $_POST['currency_code'] ?? null,
                'photo' => $photoPath
            ];

            if ($this->eventModel->update($eventId, $userId, $data)) {
                ActivityLogger::info('event.update', 'Мероприятие обновлено', 'event', $eventId);
                $_SESSION['success_message'] = 'Мероприятие обновлено и отправлено на повторную модерацию.';
                Helper::redirect('events');
            } else {
                $_SESSION['error_message'] = 'Ошибка при обновлении мероприятия. Попробуйте еще раз.';
                Helper::redirect('events/edit?id=' . $eventId);
            }
        }

        Helper::redirect('events');
    }

    /**
     * Удаляет мероприятие
     */
    public function delete()
    {
        if (!Helper::isLoggedIn()) {
            Helper::redirect('auth/login');
            return;
        }

        // Проверяем, не заблокирован ли профиль пользователя
        Helper::checkProfileBlocked();

        // Проверяем, заполнен ли профиль
        Helper::checkProfileComplete();

        $userId = Helper::getUserId();
        $eventId = $_GET['id'] ?? 0;

        if ($eventId) {
            $this->eventModel->delete($eventId, $userId);
            ActivityLogger::info('event.delete', 'Мероприятие удалено', 'event', $eventId);
            $_SESSION['success_message'] = 'Мероприятие успешно удалено.';
        }

        Helper::redirect('events');
    }

    /**
     * Геокодирует адрес в координаты через Nominatim (OpenStreetMap)
     */
    private function geocodeAddress($houseNumber, $street, $city, $country = '')
    {
        if (empty($city) || empty($street) || empty($houseNumber)) {
            return null;
        }

        $queries = [];
        if ($country) {
            $queries[] = "{$houseNumber} {$street}, {$city}, {$country}";
            $queries[] = "{$street} {$houseNumber}, {$city}, {$country}";
        }
        $queries[] = "{$houseNumber} {$street}, {$city}";
        $queries[] = "{$street} {$houseNumber}, {$city}";

        foreach ($queries as $query) {
            try {
                $url = 'https://nominatim.openstreetmap.org/search?format=json&q=' . urlencode($query) . '&limit=1&addressdetails=1';
                $context = stream_context_create([
                    'http' => [
                        'method' => 'GET',
                        'header' => "User-Agent: Tanisu App\r\n",
                        'timeout' => 5
                    ]
                ]);
                $response = @file_get_contents($url, false, $context);
                if ($response) {
                    $data = json_decode($response, true);
                    if (!empty($data[0]['lat']) && !empty($data[0]['lon'])) {
                        return [
                            'lat' => (float)$data[0]['lat'],
                            'lon' => (float)$data[0]['lon']
                        ];
                    }
                }
            } catch (Exception $e) {
                continue;
            }
        }
        return null;
    }

    /**
     * Определяет страну по координатам через reverse geocoding
     */
    private function getCountryByCoordinates($latitude, $longitude)
    {
        if (!$latitude || !$longitude) {
            return null;
        }

        try {
            $url = "https://nominatim.openstreetmap.org/reverse?format=json&lat={$latitude}&lon={$longitude}&addressdetails=1";
            
            $context = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'header' => [
                        'User-Agent: Tanisu App'
                    ],
                    'timeout' => 5
                ]
            ]);

            $response = @file_get_contents($url, false, $context);
            
            if ($response) {
                $data = json_decode($response, true);
                if (isset($data['address']['country'])) {
                    return $data['address']['country'];
                }
            }
        } catch (Exception $e) {
            // Игнорируем ошибки, возвращаем null
        }

        return null;
    }

    /**
     * Сохраняет обрезанное фото мероприятия из data URL в uploads/photos/ (как баннер после редактора).
     *
     * @return array{success:bool, filename?:string, error?:string}
     */
    private function saveEventPhotoFromDataUrl(string $dataUrl): array
    {
        if (!preg_match('/^data:image\/(jpeg|jpg|png|gif|webp);base64,(.+)$/s', $dataUrl, $m)) {
            return ['success' => false, 'error' => 'Недопустимый формат изображения'];
        }

        $ext = strtolower($m[1]);
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }

        $raw = base64_decode($m[2], true);
        if ($raw === false || $raw === '') {
            return ['success' => false, 'error' => 'Не удалось декодировать изображение'];
        }

        $maxBytes = 10 * 1024 * 1024;
        if (strlen($raw) > $maxBytes) {
            return ['success' => false, 'error' => 'Размер файла не должен превышать 10MB'];
        }

        $projectRoot = dirname(__DIR__, 2);
        $dir = $projectRoot . '/' . rtrim(str_replace('\\', '/', UPLOAD_DIR), '/') . '/photos/';
        if (!is_dir($dir)) {
            if (!@mkdir($dir, 0775, true)) {
                return ['success' => false, 'error' => 'Не удалось создать папку для загрузок'];
            }
        }

        $filename = uniqid('event_', true) . '.' . $ext;
        $targetPath = $dir . $filename;

        if (file_put_contents($targetPath, $raw) === false) {
            return ['success' => false, 'error' => 'Не удалось сохранить файл'];
        }

        $imageInfo = @getimagesize($targetPath);
        if ($imageInfo === false) {
            @unlink($targetPath);
            return ['success' => false, 'error' => 'Файл не является изображением или повреждён'];
        }

        $allowedMime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($imageInfo['mime'], $allowedMime, true)) {
            @unlink($targetPath);
            return ['success' => false, 'error' => 'Недопустимый тип изображения'];
        }

        return ['success' => true, 'filename' => $filename];
    }
}
