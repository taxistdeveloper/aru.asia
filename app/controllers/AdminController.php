<?php

/**
 * КОНТРОЛЛЕР АДМИН-ПАНЕЛИ
 *
 * Управление всеми функциями сайта для администраторов
 */

class AdminController
{
    private $userModel;
    private $eventModel;
    private $dateModel;
    private $adModel;
    private $adminModel;
    private $feedbackModel;
    private $messageModel;
    private $partnerModel;
    private $partnerCompanyModel;
    private $partnerEarningModel;
    private $partnerPayoutModel;

    public function __construct()
    {
        $this->userModel = new User();
        $this->eventModel = new Event();
        $this->dateModel = new Date();
        $this->adModel = new Ad();
        $this->adminModel = new Admin();
        $this->feedbackModel = new Feedback();
        $this->messageModel = new Message();
        $this->partnerModel = new Partner();
        $this->partnerCompanyModel = new PartnerCompany();
        $this->partnerEarningModel = new PartnerEarning();
        $this->partnerPayoutModel = new PartnerPayout();
    }

    /**
     * Показывает форму входа в админ-панель
     */
    public function login()
    {
        // Если уже авторизован как администратор, перенаправляем в админку
        if (Helper::isAdminLoggedIn()) {
            Helper::redirect('admin');
            return;
        }

        // Если форма отправлена
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';

            // Находим администратора
            $admin = $this->adminModel->findByEmail($email);

            // Проверяем пароль
            if ($admin && $this->adminModel->verifyPassword($password, $admin['password'])) {
                // Сохраняем данные в сессию
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_email'] = $admin['email'];

                ActivityLogger::info('auth.admin_login', 'Вход в админ-панель', 'admin', $admin['id'], null, null, $admin['email']);

                Helper::redirect('admin');
            } else {
                $error = "Неверный email или пароль";
                ActivityLogger::warning('auth.admin_login_failed', 'Неудачный вход в админ-панель', 'admin', null, ['email' => $email], null, $email);
            }
        }

        View::render('admin/login', [
            'error' => $error ?? null,
            'isMobile' => View::isMobile()
        ]);
    }

    /**
     * Выход администратора
     */
    public function logout()
    {
        ActivityLogger::info('auth.admin_logout', 'Выход из админ-панели');
        // Удаляем только админские данные из сессии
        unset($_SESSION['admin_id']);
        unset($_SESSION['admin_email']);
        Helper::redirect('admin/login');
    }

    /**
     * Смена пароля администратора
     */
    public function changePassword()
    {
        Helper::requireAdmin();

        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $newPasswordConfirmation = $_POST['new_password_confirmation'] ?? '';

            if (empty($currentPassword) || empty($newPassword) || empty($newPasswordConfirmation)) {
                $errors[] = 'Заполните все поля';
            }

            if ($newPassword !== $newPasswordConfirmation) {
                $errors[] = 'Новый пароль и подтверждение не совпадают';
            }

            if (strlen($newPassword) < 8) {
                $errors[] = 'Новый пароль должен содержать минимум 8 символов';
            }

            $adminId = Helper::getAdminId();
            $admin = $adminId ? $this->adminModel->findById($adminId) : null;

            if (!$admin) {
                $errors[] = 'Администратор не найден';
            } else {
                if (empty($currentPassword) || !$this->adminModel->verifyPassword($currentPassword, $admin['password'])) {
                    $errors[] = 'Текущий пароль указан неверно';
                }
            }

            if (empty($errors) && $admin) {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                if ($this->adminModel->updatePassword($admin['id'], $newHash)) {
                    ActivityLogger::info('admin.password_change', 'Пароль администратора изменён', 'admin', $admin['id']);
                    $_SESSION['success_message'] = 'Пароль успешно изменён';
                    Helper::redirect('admin/change-password');
                    return;
                } else {
                    $errors[] = 'Ошибка при сохранении нового пароля';
                }
            }
        }

        View::render('admin/change_password', [
            'errors' => $errors,
            'isMobile' => View::isMobile()
        ]);
    }

    /**
     * Главная страница админки (Dashboard)
     */
    public function index()
    {
        // Проверяем права администратора
        Helper::requireAdmin();

        try {
            $db = Database::getInstance()->getConnection();
            $adminStats = new AdminStats();
            $stats = $adminStats->getSummary();

            // Функция для безопасного получения списка
            $safeFetchAll = function ($query, $default = []) use ($db) {
                try {
                    $stmt = $db->query($query);
                    if ($stmt === false) {
                        return $default;
                    }
                    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    return $result !== false ? $result : $default;
                } catch (Exception $e) {
                    error_log("AdminController::index - FetchAll error: " . $e->getMessage());
                    return $default;
                }
            };

            // Последние пользователи
            $recent_users = $safeFetchAll("SELECT id, email, gender, age, city, email_verified, role, created_at
                                           FROM users
                                           WHERE deleted_at IS NULL
                                           ORDER BY created_at DESC
                                           LIMIT 5", []);

            // Последние мероприятия
            $recent_events = $safeFetchAll("SELECT e.*, u.email as user_email
                                            FROM events e
                                            LEFT JOIN users u ON e.user_id = u.id
                                            ORDER BY e.created_at DESC
                                            LIMIT 5", []);

            // Последние свидания
            $recent_dates = $safeFetchAll("SELECT d.*, u.email as user_email
                                           FROM dates d
                                           LEFT JOIN users u ON d.user_id = u.id
                                           ORDER BY d.created_at DESC
                                           LIMIT 5", []);

            // Ожидающие модерации рекламы
            $pending_ads = $safeFetchAll("SELECT * FROM ads WHERE status = 'pending' ORDER BY created_at DESC LIMIT 5", []);

            $activityLog = new ActivityLog();
            $stats['logins_today'] = $activityLog->countUniqueLoginsSince('CURDATE()');
            $stats['logins_week'] = $activityLog->countUniqueLoginsSince('NOW() - INTERVAL 7 DAY');
            $stats['recent_errors'] = $activityLog->recentErrorCount(24);

            View::render('admin/index', [
                'stats' => $stats,
                'recent_users' => $recent_users,
                'recent_events' => $recent_events,
                'recent_dates' => $recent_dates,
                'pending_ads' => $pending_ads,
                'isMobile' => View::isMobile()
            ]);
        } catch (Exception $e) {
            error_log("AdminController::index - Fatal error: " . $e->getMessage());
            die("Ошибка при загрузке админ-панели. Проверьте логи сервера.");
        }
    }

    /**
     * Страница статистики
     */
    public function stats()
    {
        Helper::requireAdmin();

        try {
            $adminStats = new AdminStats();
            $stats = $adminStats->getSummary();
            $activityLog = new ActivityLog();
            $stats['logins_today'] = $activityLog->countUniqueLoginsSince('CURDATE()');
            $stats['logins_week'] = $activityLog->countUniqueLoginsSince('NOW() - INTERVAL 7 DAY');
            $daily_visits = $adminStats->getDailyVisits(30);
            $section_visits_today = $adminStats->getSectionVisitsToday();
            $section_visits_month = $adminStats->getSectionVisitsTotals(30);
            $section_labels = DailyVisit::getSectionLabels();

            View::render('admin/stats', [
                'stats' => $stats,
                'daily_visits' => $daily_visits,
                'section_visits_today' => $section_visits_today,
                'section_visits_month' => $section_visits_month,
                'section_labels' => $section_labels,
                'isMobile' => View::isMobile()
            ]);
        } catch (Exception $e) {
            error_log("AdminController::stats - Fatal error: " . $e->getMessage());
            die("Ошибка при загрузке статистики. Проверьте логи сервера.");
        }
    }

    /**
     * Журнал действий и ошибок (только полный админ).
     */
    public function logs()
    {
        Helper::requireAdmin();

        $level = trim((string)($_GET['level'] ?? ''));
        $action = trim((string)($_GET['action'] ?? ''));
        $q = trim((string)($_GET['q'] ?? ''));
        $userId = (int)($_GET['user_id'] ?? 0);
        $page = max(1, (int)($_GET['page'] ?? 1));

        $filters = [
            'level' => $level,
            'action' => $action,
            'q' => $q,
            'user_id' => $userId ?: null,
        ];

        $logModel = new ActivityLog();
        $result = $logModel->search($filters, $page, 40);

        View::render('admin/logs', [
            'logs' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'perPage' => $result['per_page'],
            'level' => $level,
            'action' => $action,
            'q' => $q,
            'userId' => $userId,
            'counts' => $logModel->countByLevel(),
            'prefixes' => $logModel->distinctActionPrefixes(),
            'isMobile' => View::isMobile(),
        ]);
    }

    /**
     * Старый URL журнала → /admin/logs
     */
    public function activityLogs()
    {
        Helper::requireAdmin();

        $params = [];
        if (!empty($_GET['q'])) {
            $params['q'] = $_GET['q'];
        }
        if (!empty($_GET['user_id'])) {
            $params['user_id'] = $_GET['user_id'];
        }
        if (!empty($_GET['page'])) {
            $params['page'] = $_GET['page'];
        }
        $qs = $params ? ('?' . http_build_query($params)) : '';
        Helper::redirect('admin/logs' . $qs);
    }

    /**
     * Управление пользователями
     */
    public function users()
    {
        // Проверяем права администратора
        Helper::requireAdmin();

        $db = Database::getInstance()->getConnection();
        $sql = "SELECT u.*,
                (SELECT photo FROM user_photos WHERE user_id = u.id AND photo IS NOT NULL AND TRIM(photo) <> '' ORDER BY created_at ASC LIMIT 1) as main_photo
                FROM users u
                WHERE u.deleted_at IS NULL
                ORDER BY u.created_at DESC
                LIMIT 100";
        $users = $db->query($sql)->fetchAll();

        View::render('admin/users', [
            'users' => $users,
            'isMobile' => View::isMobile()
        ]);
    }

    /**
     * Обновляет роль пользователя
     */
    public function updateUserRole()
    {
        // Проверяем права администратора
        Helper::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect('admin/users');
            return;
        }

        $userId = $_POST['user_id'] ?? null;
        $role = $_POST['role'] ?? null;

        if ($userId && $role) {
            if ($this->userModel->updateRole($userId, $role)) {
                ActivityLogger::info('admin.user_role', 'Роль пользователя обновлена', 'user', $userId, ['role' => $role], $userId);
                $_SESSION['success_message'] = 'Роль пользователя успешно обновлена';
            } else {
                $_SESSION['error_message'] = 'Ошибка при обновлении роли';
            }
        } else {
            $_SESSION['error_message'] = 'Неверные данные';
        }

        Helper::redirect('admin/users');
    }

    /**
     * Удаляет пользователя полностью
     */
    public function deleteUser()
    {
        // Проверяем права администратора
        Helper::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect('admin/users');
            return;
        }

        $userId = $_POST['user_id'] ?? null;

        if ($userId) {
            // Проверяем, что пользователь существует
            $user = $this->userModel->findById($userId);
            if ($user) {
                $userEmail = $user['email'] ?? null;
                if ($this->userModel->delete($userId)) {
                    ActivityLogger::warning('admin.user_delete', 'Пользователь удалён', 'user', $userId, null, $userId, $userEmail);
                    $_SESSION['success_message'] = 'Пользователь успешно удален';
                } else {
                    $_SESSION['error_message'] = 'Ошибка при удалении пользователя';
                }
            } else {
                $_SESSION['error_message'] = 'Пользователь не найден';
            }
        } else {
            $_SESSION['error_message'] = 'Неверные данные';
        }

        Helper::redirect('admin/users');
    }

    /**
     * Управление рекламой
     */
    public function ads()
    {
        // Проверяем права администратора
        Helper::requireAdmin();

        $db = Database::getInstance()->getConnection();
        $ads = $db->query("
            SELECT ads.*,
                   users.full_name,
                   users.gender,
                   users.age,
                   users.city as user_city,
                   users.country as user_country
            FROM ads
            LEFT JOIN users ON LOWER(ads.advertiser_email) = LOWER(users.email)
            ORDER BY ads.created_at DESC
        ")->fetchAll();

        View::render('admin/ads', [
            'ads' => $ads,
            'isMobile' => View::isMobile()
        ]);
    }

    /**
     * Одобряет рекламу
     */
    public function approveAd()
    {
        Helper::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $adId = $_POST['ad_id'] ?? 0;

            if ($adId) {
                $ad = $this->adModel->findById($adId);
                $newStatus = $ad ? $this->adModel->approve($adId) : null;
                if ($newStatus) {
                    ActivityLogger::info('admin.ad_approve', 'Реклама одобрена', 'ad', $adId);
                    // Уведомляем рекламодателя: если нужна оплата — со ссылкой на неё
                    AdNotifier::approved($this->adModel->findById($adId), (int)Helper::getAdminId());
                    $_SESSION['success_message'] = $newStatus === 'active'
                        ? 'Реклама одобрена и опубликована'
                        : 'Реклама одобрена. Рекламодателю отправлена ссылка на оплату — показ начнётся после оплаты.';
                } else {
                    $_SESSION['error_message'] = 'Ошибка при одобрении рекламы';
                }
            }
        }

        Helper::redirect('admin/ads');
    }

    /**
     * Отклоняет рекламу
     */
    public function rejectAd()
    {
        Helper::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $adId = $_POST['ad_id'] ?? 0;
            $rejectionReason = trim($_POST['rejection_reason'] ?? '');

            if ($adId) {
                if (empty($rejectionReason)) {
                    $_SESSION['error_message'] = 'Укажите причину отказа';
                    Helper::redirect('admin/ads');
                    return;
                }

                $ad = $this->adModel->findById($adId);
                if ($ad && $this->adModel->reject($adId)) {
                    ActivityLogger::warning('admin.ad_reject', 'Реклама отклонена и удалена', 'ad', $adId, ['reason' => $rejectionReason]);
                    // Отправляем email рекламодателю с причиной отказа
                    $this->sendAdRejectionEmail($ad, $rejectionReason);
                    // Отправляем уведомление в личный кабинет
                    $this->sendAdRejectionNotification($ad, $rejectionReason);
                    $_SESSION['success_message'] = 'Реклама отклонена и удалена. Причина отказа отправлена рекламодателю.';
                } else {
                    $_SESSION['error_message'] = 'Ошибка при отклонении рекламы';
                }
            }
        }

        Helper::redirect('admin/ads');
    }

    /**
     * Отправляет email рекламодателю о отклонении рекламы
     */
    private function sendAdRejectionEmail($ad, $reason)
    {
        $emailService = new EmailService();
        $advertiserEmail = $ad['advertiser_email'];

        if (empty($advertiserEmail) || !filter_var($advertiserEmail, FILTER_VALIDATE_EMAIL)) {
            error_log("AdminController: Invalid email for ad rejection: $advertiserEmail");
            return false;
        }

        $subject = 'Ваша реклама была отклонена #' . $ad['id'];

        $body = '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">';
        $body .= '<h2 style="color: #333;">Уведомление о рекламе</h2>';
        $body .= '<p>Здравствуйте!</p>';
        $body .= '<p>К сожалению, ваша заявка на размещение рекламы была отклонена модератором.</p>';
        $body .= '<div style="background-color: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0;">';
        $body .= '<h3 style="margin-top: 0; color: #856404;">Информация о рекламе:</h3>';
        $body .= '<p style="margin: 5px 0;"><strong>Рекламодатель:</strong> ' . Helper::escape($ad['advertiser_name']) . '</p>';
        $body .= '<p style="margin: 5px 0;"><strong>Период показа:</strong> ' . date('d.m.Y', strtotime($ad['start_date'])) . ' - ' . date('d.m.Y', strtotime($ad['end_date'])) . '</p>';
        $body .= '<p style="margin: 5px 0;"><strong>Страна:</strong> ' . Helper::escape($ad['country']) . '</p>';
        $body .= '</div>';
        $body .= '<div style="background-color: #f8d7da; border-left: 4px solid #dc3545; padding: 15px; margin: 20px 0;">';
        $body .= '<h3 style="margin-top: 0; color: #721c24;">Причина отказа:</h3>';
        $body .= '<p style="margin: 0; white-space: pre-wrap;">' . nl2br(Helper::escape($reason)) . '</p>';
        $body .= '</div>';
        $blockNotice = $this->adModel->submissionBlockNotice($advertiserEmail);
        if ($blockNotice) {
            $body .= '<p><strong>' . Helper::escape($blockNotice) . '</strong></p>';
        }
        $body .= '<p style="margin-top: 20px;">Если у вас есть вопросы, пожалуйста, обратитесь в службу поддержки.</p>';
        $body .= '<p style="color: #666; font-size: 12px; margin-top: 20px;">С уважением,<br>Команда модерации</p>';
        $body .= '</div>';

        if ($emailService->send($advertiserEmail, $subject, $body)) {
            error_log("AdminController: Ad rejection email sent to $advertiserEmail for ad #{$ad['id']}");
            return true;
        } else {
            error_log("AdminController: Failed to send ad rejection email to $advertiserEmail for ad #{$ad['id']}");
            return false;
        }
    }

    /**
     * Отправляет уведомление в личный кабинет рекламодателю о отклонении рекламы
     */
    private function sendAdRejectionNotification($ad, $reason)
    {
        $advertiserEmail = $ad['advertiser_email'];

        if (empty($advertiserEmail)) {
            error_log("AdminController: No email for ad rejection notification: ad #{$ad['id']}");
            return false;
        }

        // Находим пользователя по email
        $user = $this->userModel->findByEmail($advertiserEmail);
        if (!$user || empty($user['id'])) {
            error_log("AdminController: User not found for email $advertiserEmail for ad #{$ad['id']}");
            return false;
        }

        $userId = $user['id'];
        $adminId = Helper::getAdminId();

        if (!$adminId) {
            error_log("AdminController: Admin ID not found for ad rejection notification");
            return false;
        }

        // Формируем сообщение для личного кабинета
        $message = "Ваша реклама была отклонена.\n\n";
        $message .= "Рекламодатель: " . $ad['advertiser_name'] . "\n";
        $message .= "Период показа: " . date('d.m.Y', strtotime($ad['start_date'])) . " - " . date('d.m.Y', strtotime($ad['end_date'])) . "\n";
        $message .= "Страна: " . $ad['country'] . "\n\n";
        $message .= "Причина отказа:\n" . $reason . "\n\n";
        $message .= $this->adModel->submissionBlockNotice($advertiserEmail)
            ?? "Пожалуйста, исправьте указанные ошибки и создайте рекламу заново.";

        // Отправляем сообщение в личный кабинет
        if ($this->messageModel->send($adminId, $userId, $message)) {
            // Отправляем push-уведомление
            $pushService = new PushNotificationService();
            $pushService->sendAdminNotification($userId, 'Реклама отклонена', 'Ваша реклама была отклонена. Причина указана в сообщении.');

            error_log("AdminController: Ad rejection notification sent to user #$userId for ad #{$ad['id']}");
            return true;
        } else {
            error_log("AdminController: Failed to send ad rejection notification to user #$userId for ad #{$ad['id']}");
            return false;
        }
    }

    /**
     * Удаляет рекламу и отправляет уведомление рекламодателю
     */
    public function deleteAd()
    {
        Helper::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $adId = $_POST['ad_id'] ?? 0;

            if ($adId) {
                $ad = $this->adModel->findById($adId);
                if ($ad && $this->adModel->delete($adId)) {
                    ActivityLogger::warning('admin.ad_delete', 'Реклама удалена администратором', 'ad', $adId);
                    $this->sendAdDeletedNotification($ad);
                    $_SESSION['success_message'] = 'Реклама успешно удалена';
                } else {
                    $_SESSION['error_message'] = 'Ошибка при удалении рекламы';
                }
            } else {
                $_SESSION['error_message'] = 'Не указан ID рекламы';
            }
        }

        Helper::redirect('admin/ads');
    }

    /**
     * Отправляет уведомление рекламодателю об удалении рекламы (сообщение в личный кабинет + push)
     */
    private function sendAdDeletedNotification($ad)
    {
        $advertiserEmail = $ad['advertiser_email'] ?? '';
        if (empty($advertiserEmail)) {
            return;
        }

        $user = $this->userModel->findByEmail($advertiserEmail);
        if (!$user || empty($user['id'])) {
            return;
        }

        $userId = (int)$user['id'];
        $adminId = Helper::getAdminId();
        if (!$adminId) {
            return;
        }

        $message = "Ваша реклама удалена администратором.\n\n";
        $message .= "Рекламодатель: " . ($ad['advertiser_name'] ?? '-') . "\n";
        $message .= "Период показа был: " . date('d.m.Y', strtotime($ad['start_date'])) . " - " . date('d.m.Y', strtotime($ad['end_date'])) . "\n";

        $this->messageModel->send($adminId, $userId, $message);

        $pushService = new PushNotificationService();
        $pushService->sendAdminNotification($userId, 'Ваша реклама удалена', 'Ваша реклама была удалена администратором. Подробности в сообщениях.');
    }

    /**
     * Управление мероприятиями (модерация)
     */
    public function events()
    {
        Helper::requireAdmin();

        $pendingEvents = $this->eventModel->getPending();

        View::render('admin/events', [
            'pendingEvents' => $pendingEvents,
            'isMobile' => View::isMobile()
        ]);
    }

    /**
     * Одобряет мероприятие
     */
    public function approveEvent()
    {
        Helper::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $eventId = $_POST['event_id'] ?? 0;
            $adminId = Helper::getAdminId();

            if ($eventId && $adminId) {
                $event = $this->eventModel->getById($eventId);
                $newStatus = $event ? $this->eventModel->approve($eventId, $adminId) : null;
                if ($newStatus) {
                    ActivityLogger::info('admin.event_approve', 'Мероприятие одобрено', 'event', $eventId, null, $event['user_id'] ?? null);
                    // Уведомляем организатора: если нужна оплата — со ссылкой на неё
                    EventNotifier::approved($this->eventModel->getById($eventId), (int)$adminId);
                    $_SESSION['success_message'] = $newStatus === 'approved'
                        ? 'Мероприятие одобрено и опубликовано'
                        : 'Мероприятие одобрено. Организатору отправлена ссылка на оплату — публикация выйдет после оплаты.';
                } else {
                    $_SESSION['error_message'] = 'Ошибка при одобрении мероприятия';
                }
            }
        }

        Helper::redirect('admin/events');
    }

    /**
     * Отклоняет мероприятие
     */
    public function rejectEvent()
    {
        Helper::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $eventId = $_POST['event_id'] ?? 0;
            $reason = trim($_POST['rejection_reason'] ?? '');
            $adminId = Helper::getAdminId();

            if ($eventId && $adminId && !empty($reason)) {
                $event = $this->eventModel->getById($eventId);
                if ($event && $this->eventModel->reject($eventId)) {
                    ActivityLogger::warning('admin.event_reject', 'Мероприятие отклонено и удалено', 'event', $eventId, ['reason' => $reason], $event['user_id'] ?? null);
                    // Отправляем уведомление пользователю
                    $this->sendEventRejection($event, $reason);
                    $_SESSION['success_message'] = 'Мероприятие отклонено и удалено. Причина отправлена организатору.';
                } else {
                    $_SESSION['error_message'] = 'Ошибка при отклонении мероприятия';
                }
            } else {
                $_SESSION['error_message'] = 'Укажите причину отклонения';
            }
        }

        Helper::redirect('admin/events');
    }

    /**
     * Список всех мероприятий (одобренные, на модерации, отклонённые) — для удаления и просмотра
     */
    public function allEvents()
    {
        Helper::requireAdmin();

        $db = Database::getInstance()->getConnection();
        $totalEvents = (int)$db->query("SELECT COUNT(*) FROM events")->fetchColumn();
        $perPage = 8;
        $totalPages = $totalEvents > 0 ? ceil($totalEvents / $perPage) : 1;
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        if ($page < 1) $page = 1;
        if ($page > $totalPages && $totalPages > 0) $page = $totalPages;
        $offset = ($page - 1) * $perPage;

        $events = $db->query("
            SELECT e.*, u.email as user_email, u.full_name
            FROM events e
            LEFT JOIN users u ON e.user_id = u.id
            ORDER BY e.created_at DESC
            LIMIT $perPage OFFSET $offset
        ")->fetchAll();

        View::render('admin/all_events', [
            'events' => $events,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalEvents' => $totalEvents,
            'isMobile' => View::isMobile()
        ]);
    }

    /**
     * Устанавливает фотографию мероприятия от имени администратора
     */
    public function updateEventPhoto()
    {
        Helper::requireAdmin();

        $page = max(1, (int)($_POST['page'] ?? 1));
        $redirectTo = 'admin/events/all?page=' . $page;

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect($redirectTo);
            return;
        }

        $eventId = (int)($_POST['event_id'] ?? 0);
        $event = $eventId ? $this->eventModel->getById($eventId) : null;
        $photo = $_FILES['photo'] ?? null;

        if (!$event) {
            $_SESSION['error_message'] = 'Мероприятие не найдено';
            Helper::redirect($redirectTo);
            return;
        }

        if (!$photo || ($photo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $_SESSION['error_message'] = 'Выберите фотографию для загрузки';
            Helper::redirect($redirectTo);
            return;
        }

        if (($photo['size'] ?? 0) > MAX_FILE_SIZE_MB * 1024 * 1024) {
            $_SESSION['error_message'] = 'Файл слишком большой. Максимальный размер — ' . MAX_FILE_SIZE_MB . ' МБ';
            Helper::redirect($redirectTo);
            return;
        }

        $newPhoto = Helper::uploadFile($photo, UPLOAD_DIR . 'photos/');
        if (!$newPhoto) {
            $_SESSION['error_message'] = 'Не удалось загрузить фото. Используйте JPG, PNG, GIF или WebP';
            Helper::redirect($redirectTo);
            return;
        }

        $photosDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR . 'photos';
        if ($this->eventModel->updatePhoto($eventId, $newPhoto)) {
            ActivityLogger::info('admin.event_photo', 'Фото мероприятия обновлено администратором', 'event', $eventId);
            $oldPhoto = basename((string)($event['photo'] ?? ''));
            if ($oldPhoto !== '' && $oldPhoto !== $newPhoto) {
                $oldPath = $photosDir . DIRECTORY_SEPARATOR . $oldPhoto;
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
            $_SESSION['success_message'] = 'Фотография мероприятия обновлена';
        } else {
            @unlink($photosDir . DIRECTORY_SEPARATOR . $newPhoto);
            $_SESSION['error_message'] = 'Не удалось сохранить фотографию мероприятия';
        }

        Helper::redirect($redirectTo);
    }

    /**
     * Удаление мероприятия администратором (после одобрения или в любой момент)
     */
    public function deleteEvent()
    {
        Helper::requireAdmin();

        $redirectTo = (isset($_POST['from']) && $_POST['from'] === 'moderation') ? 'admin/events' : 'admin/events/all';

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect($redirectTo);
            return;
        }

        $eventId = (int)($_POST['event_id'] ?? 0);
        if (!$eventId) {
            $_SESSION['error_message'] = 'Не указано мероприятие';
            Helper::redirect($redirectTo);
            return;
        }

        $event = $this->eventModel->getById($eventId);
        if (!$event) {
            $_SESSION['error_message'] = 'Мероприятие не найдено';
            Helper::redirect($redirectTo);
            return;
        }

        if ($this->eventModel->delete($eventId, (int)$event['user_id'])) {
            ActivityLogger::warning('admin.event_delete', 'Мероприятие удалено администратором', 'event', $eventId, null, $event['user_id'] ?? null);
            $_SESSION['success_message'] = 'Мероприятие удалено';
        } else {
            $_SESSION['error_message'] = 'Не удалось удалить мероприятие';
        }

        Helper::redirect($redirectTo);
    }

    /**
     * Список всех свиданий — для просмотра и удаления
     */
    public function allDates()
    {
        Helper::requireAdmin();

        $db = Database::getInstance()->getConnection();
        $totalDates = (int)$db->query("SELECT COUNT(*) FROM dates")->fetchColumn();
        $perPage = 8;
        $totalPages = $totalDates > 0 ? ceil($totalDates / $perPage) : 1;
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        if ($page < 1) $page = 1;
        if ($page > $totalPages && $totalPages > 0) $page = $totalPages;
        $offset = ($page - 1) * $perPage;

        $dates = $db->query("
            SELECT d.id, d.user_id, d.title, d.category_id, d.date_time, d.location, d.created_at,
                   u.email as user_email, u.full_name,
                   dc.name as category_name
            FROM dates d
            LEFT JOIN users u ON d.user_id = u.id
            LEFT JOIN date_categories dc ON d.category_id = dc.id
            ORDER BY d.created_at DESC
            LIMIT $perPage OFFSET $offset
        ")->fetchAll();

        View::render('admin/all_dates', [
            'dates' => $dates,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalDates' => $totalDates,
            'isMobile' => View::isMobile()
        ]);
    }

    /**
     * Удаление свидания администратором
     */
    public function deleteDate()
    {
        Helper::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect('admin/dates/all');
            return;
        }

        $dateId = (int)($_POST['date_id'] ?? 0);
        if (!$dateId) {
            $_SESSION['error_message'] = 'Не указано свидание';
            Helper::redirect('admin/dates/all');
            return;
        }

        $date = $this->dateModel->getById($dateId);
        if (!$date) {
            $_SESSION['error_message'] = 'Свидание не найдено';
            Helper::redirect('admin/dates/all');
            return;
        }

        if ($this->dateModel->deleteById($dateId)) {
            ActivityLogger::warning('admin.date_delete', 'Свидание удалено администратором', 'date', $dateId, null, $date['user_id'] ?? null);
            $_SESSION['success_message'] = 'Свидание удалено';
        } else {
            $_SESSION['error_message'] = 'Не удалось удалить свидание';
        }

        Helper::redirect('admin/dates/all');
    }

    /**
     * Отправляет организатору причину отклонения мероприятия
     */
    private function sendEventRejection(array $event, $reason)
    {
        // Отклонённое мероприятие к этому моменту уже удалено из базы
        $userId = $event['user_id'];
        $messageModel = new Message();

        $message = "Ваше мероприятие \"{$event['title']}\" было отклонено.\n\nПричина: {$reason}\n\n"
            . ($this->eventModel->submissionBlockNotice($userId)
                ?? 'Пожалуйста, исправьте указанные ошибки и создайте мероприятие заново.');

        // Отправляем сообщение от админа БЕЗ привязки к event_id,
        // чтобы оно отображалось в "Уведомлениях от администратора"
        $adminId = Helper::getAdminId();
        $messageModel->send($adminId, $userId, $message, null, null);

        // Отправляем push-уведомление пользователю
        $pushService = new PushNotificationService();
        $pushService->sendAdminNotification($userId, 'Мероприятие отклонено', $message);
    }

    /**
     * Управление обратной связью от пользователей
     */
    public function feedback()
    {
        Helper::requireAdmin();

        $status = $_GET['status'] ?? 'all';
        $feedbackList = [];

        if ($status === 'all') {
            $feedbackList = $this->feedbackModel->getAll(100);
        } else {
            $feedbackList = $this->feedbackModel->getByStatus($status, 100);
        }

        // Получаем статистику
        $stats = [
            'total' => count($this->feedbackModel->getAll(1000)),
            'new' => $this->feedbackModel->getNewCount(),
            'in_progress' => count($this->feedbackModel->getByStatus('in_progress', 1000)),
            'resolved' => count($this->feedbackModel->getByStatus('resolved', 1000)),
            'closed' => count($this->feedbackModel->getByStatus('closed', 1000))
        ];

        View::render('admin/feedback', [
            'feedback' => $feedbackList,
            'stats' => $stats,
            'currentStatus' => $status,
            'panelBase' => 'admin',
            'isMobile' => View::isMobile()
        ]);
    }

    /**
     * Обновляет статус заявки обратной связи
     */
    public function updateFeedbackStatus()
    {
        Helper::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect('admin/feedback');
            return;
        }

        $feedbackId = $_POST['feedback_id'] ?? null;
        $status = $_POST['status'] ?? null;
        $adminReply = trim($_POST['admin_reply'] ?? '');

        if ($feedbackId && $status) {
            $allowedStatuses = ['new', 'in_progress', 'resolved', 'closed'];
            if (in_array($status, $allowedStatuses)) {
                // Получаем информацию о заявке для отправки ответа
                $feedback = $this->feedbackModel->findById($feedbackId);

                if ($feedback) {
                    $result = $this->feedbackModel->sendStaffChat(
                        $feedbackId,
                        $adminReply,
                        Helper::getUserId(),
                        $status
                    );

                    if (!empty($result['success'])) {
                        ActivityLogger::info('admin.feedback_status', 'Статус обращения обновлён', 'feedback', $feedbackId, ['status' => $result['status'] ?? $status]);
                        $successMessage = ($result['status'] ?? $status) === 'closed'
                            ? 'Заявка закрыта. Пользователю отправлено: «Ваше обращение закрыто»'
                            : 'Статус заявки успешно обновлен';
                        if (!empty($result['delivered']['message'])) {
                            $successMessage .= '. Сообщение отправлено в чат';
                        }
                        if (!empty($result['delivered']['email'])) {
                            $successMessage .= '. Ответ отправлен на email';
                        }
                        $_SESSION['success_message'] = $successMessage;
                    } else {
                        $_SESSION['error_message'] = $result['error'] ?? 'Ошибка при обновлении статуса';
                    }
                } else {
                    $_SESSION['error_message'] = 'Заявка не найдена';
                }
            } else {
                $_SESSION['error_message'] = 'Неверный статус';
            }
        } else {
            $_SESSION['error_message'] = 'Неверные данные';
        }

        Helper::redirect('admin/feedback');
    }

    /**
     * JSON: история чата по заявке
     */
    public function feedbackChat()
    {
        Helper::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $feedbackId = (int)($_GET['feedback_id'] ?? 0);
        echo json_encode($this->feedbackModel->getChatForStaff($feedbackId), JSON_UNESCAPED_UNICODE);
    }

    /**
     * JSON: ответ в чат заявки из админки
     */
    public function feedbackChatSend()
    {
        Helper::requireAdmin();
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => 'Метод не разрешен']);
            return;
        }

        $feedbackId = (int)($_POST['feedback_id'] ?? 0);
        $message = trim((string)($_POST['message'] ?? $_POST['admin_reply'] ?? ''));
        $status = $_POST['status'] ?? null;

        echo json_encode(
            $this->feedbackModel->sendStaffChat($feedbackId, $message, Helper::getUserId(), $status),
            JSON_UNESCAPED_UNICODE
        );
    }

    /**
     * Удаляет заявку обратной связи
     */
    public function deleteFeedback()
    {
        Helper::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect('admin/feedback');
            return;
        }

        $feedbackId = $_POST['feedback_id'] ?? null;

        if ($feedbackId) {
            // Проверяем, что заявка существует
            $feedback = $this->feedbackModel->findById($feedbackId);
            if ($feedback) {
                if ($this->feedbackModel->delete($feedbackId)) {
                    ActivityLogger::warning('admin.feedback_delete', 'Обращение удалено', 'feedback', $feedbackId);
                    $_SESSION['success_message'] = 'Заявка успешно удалена';
                } else {
                    $_SESSION['error_message'] = 'Ошибка при удалении заявки';
                }
            } else {
                $_SESSION['error_message'] = 'Заявка не найдена';
            }
        } else {
            $_SESSION['error_message'] = 'Неверные данные';
        }

        Helper::redirect('admin/feedback');
    }

    /**
     * Страница отправки сообщений пользователям
     */
    public function sendMessage()
    {
        Helper::requireAdmin();

        $users = [];
        $search = $_GET['search'] ?? '';
        $selectedUserId = $_GET['user_id'] ?? null;

        // Если указан конкретный пользователь, выбираем его
        if ($selectedUserId) {
            $selectedUser = $this->userModel->findById($selectedUserId);
            if ($selectedUser) {
                $users = [$selectedUser];
            }
        } elseif (!empty($search)) {
            // Получаем список пользователей для выбора
            $db = Database::getInstance()->getConnection();
            $sql = "SELECT id, email, full_name, gender, age, city
                    FROM users
                    WHERE deleted_at IS NULL
                    AND (email LIKE :search OR full_name LIKE :search2)
                    ORDER BY created_at DESC
                    LIMIT 50";
            $stmt = $db->prepare($sql);
            $searchParam = '%' . $search . '%';
            $stmt->execute([
                ':search' => $searchParam,
                ':search2' => $searchParam
            ]);
            $users = $stmt->fetchAll();
        } else {
            // Показываем последних 20 пользователей
            $db = Database::getInstance()->getConnection();
            $sql = "SELECT id, email, full_name, gender, age, city
                    FROM users
                    WHERE deleted_at IS NULL
                    ORDER BY created_at DESC
                    LIMIT 20";
            $users = $db->query($sql)->fetchAll();
        }

        View::render('admin/send_message', [
            'users' => $users,
            'search' => $search,
            'selectedUserId' => $selectedUserId,
            'isMobile' => View::isMobile()
        ]);
    }

    /**
     * Обрабатывает отправку сообщения пользователю
     */
    public function submitMessage()
    {
        Helper::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect('admin/send-message');
            return;
        }

        $adminId = Helper::getAdminId();
        $recipientType = $_POST['recipient_type'] ?? 'single';
        $toUserId = $_POST['to_user_id'] ?? null;
        $message = trim($_POST['message'] ?? '');

        if (!$adminId || empty($message)) {
            $_SESSION['error_message'] = 'Заполните все поля';
            Helper::redirect('admin/send-message');
            return;
        }

        $pushService = new PushNotificationService();
        $successCount = 0;
        $errorCount = 0;

        if ($recipientType === 'all') {
            // Отправляем всем пользователям
            $db = Database::getInstance()->getConnection();
            $sql = "SELECT id FROM users WHERE email_verified = 1 AND deleted_at IS NULL";
            $users = $db->query($sql)->fetchAll();

            foreach ($users as $user) {
                // Отправляем сообщение
                if ($this->messageModel->send($adminId, $user['id'], $message)) {
                    // Отправляем push-уведомление
                    $pushService->sendAdminNotification($user['id'], 'Сообщение от администратора', $message);
                    $successCount++;
                } else {
                    $errorCount++;
                }
            }

            if ($successCount > 0) {
                ActivityLogger::info('admin.message', 'Рассылка всем пользователям', 'message', null, ['sent' => $successCount, 'errors' => $errorCount]);
                $_SESSION['success_message'] = "Сообщение успешно отправлено {$successCount} пользователям" .
                    ($errorCount > 0 ? " ({$errorCount} ошибок)" : "");
            } else {
                $_SESSION['error_message'] = 'Не удалось отправить сообщения';
            }
        } else {
            // Отправляем одному пользователю
            if (!$toUserId) {
                $_SESSION['error_message'] = 'Выберите получателя';
                Helper::redirect('admin/send-message');
                return;
            }

            // Проверяем существование пользователя
            $user = $this->userModel->findById($toUserId);
            if (!$user) {
                $_SESSION['error_message'] = 'Пользователь не найден';
                Helper::redirect('admin/send-message');
                return;
            }

            // Отправляем сообщение
            if ($this->messageModel->send($adminId, $toUserId, $message)) {
                ActivityLogger::info('admin.message', 'Сообщение пользователю', 'user', $toUserId, null, $toUserId);
                // Отправляем push-уведомление
                $pushService->sendAdminNotification($toUserId, 'Сообщение от администратора', $message);

                $_SESSION['success_message'] = 'Сообщение успешно отправлено пользователю';
            } else {
                $_SESSION['error_message'] = 'Ошибка при отправке сообщения';
            }
        }

        Helper::redirect('admin/send-message');
    }

    /**
     * Устанавливает замечание для профиля пользователя и блокирует его
     */
    public function setUserRemark()
    {
        Helper::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect('admin/users');
            return;
        }

        $userId = $_POST['user_id'] ?? null;
        $remark = trim($_POST['remark'] ?? '');
        $remarkType = $_POST['remark_type'] ?? null;

        if (!$userId) {
            $_SESSION['error_message'] = 'Неверные данные';
            Helper::redirect('admin/users');
            return;
        }

        if (empty($remark)) {
            $_SESSION['error_message'] = 'Введите замечание';
            Helper::redirect('admin/users');
            return;
        }

        if (empty($remarkType)) {
            $_SESSION['error_message'] = 'Выберите тип замечания';
            Helper::redirect('admin/users');
            return;
        }

        // Проверяем, что пользователь существует
        $user = $this->userModel->findById($userId);
        if (!$user) {
            $_SESSION['error_message'] = 'Пользователь не найден';
            Helper::redirect('admin/users');
            return;
        }

        // Определяем название поля для сообщения
        $fieldNames = [
            'full_name' => 'ФИО (Полное имя)',
            'about' => 'О себе',
            'photo' => 'Фотография'
        ];
        $fieldName = $fieldNames[$remarkType] ?? 'профиль';

        // Устанавливаем замечание и блокируем профиль
        if ($this->userModel->setAdminRemark($userId, $remark, $remarkType)) {
            ActivityLogger::warning('admin.user_block', 'Профиль заблокирован', 'user', $userId, ['remark_type' => $remarkType], $userId);
            $_SESSION['success_message'] = 'Замечание добавлено, профиль заблокирован';

            // Отправляем уведомление пользователю
            $pushService = new PushNotificationService();
            $message = "Ваш профиль заблокирован. Администратор оставил замечание по полю \"{$fieldName}\":\n\n{$remark}\n\nПожалуйста, исправьте указанные ошибки в профиле.";
            $pushService->sendAdminNotification($userId, 'Профиль заблокирован', $message);
        } else {
            $_SESSION['error_message'] = 'Ошибка при установке замечания';
        }

        Helper::redirect('admin/users');
    }

    /**
     * Снимает блокировку с профиля пользователя (разблокирует профиль)
     */
    public function unblockUser()
    {
        Helper::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect('admin/users');
            return;
        }

        $userId = $_POST['user_id'] ?? null;

        if (!$userId) {
            $_SESSION['error_message'] = 'Неверные данные';
            Helper::redirect('admin/users');
            return;
        }

        // Проверяем, что пользователь существует
        $user = $this->userModel->findById($userId);
        if (!$user) {
            $_SESSION['error_message'] = 'Пользователь не найден';
            Helper::redirect('admin/users');
            return;
        }

        // Снимаем блокировку
        if ($this->userModel->clearAdminRemark($userId)) {
            ActivityLogger::info('admin.user_unblock', 'Профиль разблокирован', 'user', $userId, null, $userId);
            $_SESSION['success_message'] = 'Профиль разблокирован';
        } else {
            $_SESSION['error_message'] = 'Ошибка при разблокировке профиля';
        }

        Helper::redirect('admin/users');
    }

    /**
     * Партнёры доступны администратору и менеджеру.
     */
    private function requirePartnerStaff(): void
    {
        if (Helper::isManager()) {
            return;
        }
        Helper::redirect(Helper::isLoggedIn() ? 'home' : 'admin/login');
        exit;
    }

    /**
     * Список партнёров
     */
    public function partners()
    {
        $this->requirePartnerStaff();

        $reclaimedNow = 0;
        try {
            $reclaimedNow = PartnerReclaim::reclaimDormant();
        } catch (Throwable $e) {
            error_log('Admin partners reclaim: ' . $e->getMessage());
        }

        $houseId = 0;
        try {
            $houseId = PartnerReclaim::houseUserId();
        } catch (Throwable $e) {
            error_log('House wallet: ' . $e->getMessage());
        }

        View::render('admin/partners', [
            'partners' => $this->partnerModel->getPartnersList(),
            'abandoned' => $this->partnerModel->getPartnersList(200, true),
            'pendingPayouts' => $this->partnerPayoutModel->getPending(50),
            'finance' => $this->partnerModel->getFinanceBoard(),
            'houseBalance' => $houseId ? $this->partnerModel->getBalance($houseId) : null,
            'houseUserId' => $houseId,
            'reclaimedNow' => $reclaimedNow,
            'isMobile' => View::isMobile(),
        ]);
    }

    /**
     * Удаляет заброшенный аккаунт: ссылка перестаёт работать, приглашённые переходят на рабочий кошелёк.
     */
    public function partnerDeleteAbandoned()
    {
        $this->requirePartnerStaff();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect('admin/partners');
            return;
        }

        $userId = (int)($_POST['user_id'] ?? 0);
        $user = $userId ? $this->userModel->findById($userId) : null;

        if (!$user) {
            $_SESSION['error_message'] = 'Пользователь не найден';
        } elseif (!PartnerReclaim::isAbandoned($userId)) {
            $_SESSION['error_message'] = 'Пользователь снова заходил на сайт — аккаунт не удалён';
        } elseif ($this->partnerPayoutModel->hasOpen($userId)) {
            $_SESSION['error_message'] = 'Сначала обработайте заявку этого партнёра на вывод';
        } elseif ($this->userModel->delete($userId)) {
            ActivityLogger::warning('admin.user_delete', 'Заброшенный аккаунт партнёра удалён', 'user', $userId, ['panel' => 'partners'], $userId, $user['email']);
            $_SESSION['success_message'] = 'Аккаунт удалён, ссылка больше не работает. Оплаты от приглашённых идут на рабочий кошелёк';
        } else {
            $_SESSION['error_message'] = 'Ошибка при удалении пользователя';
        }

        Helper::redirect('admin/partners');
    }

    /**
     * Повторно начислить вознаграждение по рекламе, если оплата есть, а проводки ещё нет.
     */
    public function partnerCreditAd()
    {
        $this->requirePartnerStaff();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect('admin/partners');
            return;
        }

        $adId = (int)($_POST['ad_id'] ?? 0);
        $ad = $adId ? $this->adModel->findById($adId) : null;
        if (!$ad) {
            $_SESSION['error_message'] = 'Реклама не найдена';
            Helper::redirect('admin/partners');
            return;
        }

        $result = PartnerReferral::creditFromAd($ad);
        if (!empty($result['ok'])) {
            $_SESSION['success_message'] = 'Начислено ' . Partner::formatMoney((float)$result['amount']);
        } else {
            $errors = [
                'already_credited' => 'По этой рекламе уже начислено',
                'no_amount' => 'Сумма оплаты не указана',
                'no_partner' => 'У рекламодателя нет партнёра по ссылке',
                'self' => 'Нельзя начислить партнёру за свою же оплату',
            ];
            $_SESSION['error_message'] = $errors[$result['error'] ?? ''] ?? 'Не удалось начислить';
        }

        Helper::redirect('admin/partners');
    }

    /**
     * Кабинет конкретного партнёра
     */
    public function partnerView()
    {
        $this->requirePartnerStaff();

        $partnerUserId = (int)($_GET['id'] ?? 0);
        $cabinet = $partnerUserId ? $this->partnerModel->getPartnerCabinet($partnerUserId) : null;

        if (!$cabinet) {
            $_SESSION['error_message'] = 'Партнёр не найден';
            Helper::redirect('admin/partners');
            return;
        }

        View::render('admin/partner_view', [
            'cabinet' => $cabinet,
            'isMobile' => View::isMobile(),
        ]);
    }

    /**
     * Начисление вознаграждения партнёру
     */
    public function partnerAddEarning()
    {
        $this->requirePartnerStaff();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect('admin/partners');
            return;
        }

        $partnerUserId = (int)($_POST['partner_user_id'] ?? 0);
        $amount = (float)($_POST['amount'] ?? 0);
        $companyId = (int)($_POST['company_id'] ?? 0);
        $description = trim((string)($_POST['description'] ?? ''));

        $redirect = 'admin/partners/view?id=' . $partnerUserId;

        if ($partnerUserId <= 0 || $amount <= 0) {
            $_SESSION['error_message'] = 'Укажите партнёра и сумму';
            Helper::redirect($redirect ?: 'admin/partners');
            return;
        }

        if ($companyId > 0) {
            $company = $this->partnerCompanyModel->findById($companyId);
            if (!$company || (int)$company['partner_user_id'] !== $partnerUserId) {
                $_SESSION['error_message'] = 'Компания не принадлежит этому партнёру (перепривязка запрещена)';
                Helper::redirect($redirect);
                return;
            }
        }

        $id = $this->partnerEarningModel->create([
            'partner_user_id' => $partnerUserId,
            'company_id' => $companyId > 0 ? $companyId : null,
            'amount' => $amount,
            'description' => $description,
            'created_by_admin_id' => Helper::getAdminId(),
        ]);

        if ($id) {
            ActivityLogger::info(
                'admin.partner_earning',
                'Начисление партнёру',
                'partner_earning',
                $id,
                ['amount' => $amount, 'partner_user_id' => $partnerUserId],
                $partnerUserId
            );
            $_SESSION['success_message'] = 'Начисление добавлено';
        } else {
            $_SESSION['error_message'] = 'Ошибка при начислении';
        }

        Helper::redirect($redirect);
    }

    /**
     * Смена статуса компании партнёра (без смены владельца)
     */
    public function partnerUpdateCompanyStatus()
    {
        $this->requirePartnerStaff();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect('admin/partners');
            return;
        }

        $companyId = (int)($_POST['company_id'] ?? 0);
        $partnerUserId = (int)($_POST['partner_user_id'] ?? 0);
        $status = (string)($_POST['status'] ?? '');
        $redirect = 'admin/partners/view?id=' . $partnerUserId;

        $company = $companyId ? $this->partnerCompanyModel->findById($companyId) : null;
        if (!$company || (int)$company['partner_user_id'] !== $partnerUserId) {
            $_SESSION['error_message'] = 'Компания не найдена или чужая (перепривязка запрещена)';
            Helper::redirect($redirect ?: 'admin/partners');
            return;
        }

        if ($this->partnerCompanyModel->updateStatus($companyId, $status)) {
            ActivityLogger::info(
                'admin.partner_company_status',
                'Статус компании партнёра обновлён',
                'partner_company',
                $companyId,
                ['status' => $status],
                $partnerUserId
            );
            $_SESSION['success_message'] = 'Статус компании обновлён';
        } else {
            $_SESSION['error_message'] = 'Не удалось обновить статус';
        }

        Helper::redirect($redirect);
    }

    /**
     * Обработка заявки на выплату
     */
    public function partnerProcessPayout()
    {
        $this->requirePartnerStaff();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect('admin/partners');
            return;
        }

        $payoutId = (int)($_POST['payout_id'] ?? 0);
        $partnerUserId = (int)($_POST['partner_user_id'] ?? 0);
        $status = (string)($_POST['status'] ?? '');
        $adminNote = trim((string)($_POST['admin_note'] ?? ''));
        $bankReference = mb_substr(trim((string)($_POST['bank_reference'] ?? '')), 0, 64);
        $redirect = 'admin/partners/view?id=' . $partnerUserId;

        $payout = $payoutId ? $this->partnerPayoutModel->findById($payoutId) : null;
        if (!$payout || (int)$payout['partner_user_id'] !== $partnerUserId) {
            $_SESSION['error_message'] = 'Заявка не найдена';
            Helper::redirect($redirect ?: 'admin/partners');
            return;
        }

        if (!in_array($status, ['paid', 'approved', 'rejected'], true)) {
            $_SESSION['error_message'] = 'Неверный статус';
            Helper::redirect($redirect);
            return;
        }

        if ($status === 'paid' && $bankReference === '') {
            $_SESSION['error_message'] = 'Укажите номер банковского перевода';
            Helper::redirect($redirect);
            return;
        }

        if ($this->partnerPayoutModel->transition(
            $payoutId,
            $status,
            Helper::getAdminId(),
            $adminNote !== '' ? $adminNote : null,
            $status === 'paid' ? $bankReference : null
        )) {
            ActivityLogger::info(
                'admin.partner_payout',
                'Выплата партнёру обработана',
                'partner_payout',
                $payoutId,
                ['status' => $status, 'amount' => $payout['amount'], 'bank_reference' => $status === 'paid' ? $bankReference : null],
                $partnerUserId
            );
            $_SESSION['success_message'] = [
                'approved' => 'Заявка принята. Сделайте перевод и укажите его номер',
                'paid' => 'Выплата отмечена',
                'rejected' => 'Заявка отклонена',
            ][$status];
        } else {
            $_SESSION['error_message'] = 'Заявка уже обработана или этот шаг сейчас недоступен';
        }

        Helper::redirect($redirect);
    }
}
