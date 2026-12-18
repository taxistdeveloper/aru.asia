<?php

/**
 * ОПЛАТЫ И ЧЕКИ
 *  - admin/payments               — ожидающие оплаты + архив чеков по годам/месяцам
 *  - admin/payments/confirm       — «Оплата получена» → чек на email, в сообщения и в архив
 *  - admin/payments/cancel        — отменить неоплаченную заявку
 *  - admin/receipts/view          — открыть/скачать чек из архива
 *  - receipts/view                — пользователь открывает свой чек
 *  - payments/pay                 — переход на платёжную страницу ВТБК (повторно — после неуспешной оплаты)
 *  - payments/success, payments/fail — возврат покупателя из банка (returnUrl / failUrl)
 *  - payments/callback            — уведомление банка о статусе (адрес сообщается в RBS Support)
 *  - admin/payments/refund        — возврат средств через банк (полный или частичный)
 *  - admin/payments/sync          — перепроверить статус в банке вручную
 */
class PaymentsController
{
    /** Отметить оплату как доступную текущему посетителю (гость, оформивший рекламу). */
    public static function allowInSession(int $paymentId): void
    {
        $_SESSION['aru_payable'] = array_slice(array_unique(array_merge($_SESSION['aru_payable'] ?? [], [$paymentId])), -20);
    }

    private function canAccess(?array $payment): bool
    {
        if (!$payment) {
            return false;
        }
        if (in_array((int)$payment['id'], array_map('intval', $_SESSION['aru_payable'] ?? []), true)) {
            return true;
        }
        return Helper::isLoggedIn() && !empty($payment['user_id']) && (int)$payment['user_id'] === (int)Helper::getUserId();
    }

    public function pay()
    {
        $payment = PaymentService::find((int)($_GET['id'] ?? 0));
        if (!$this->canAccess($payment)) {
            $_SESSION['error_message'] = 'Заказ не найден';
            Helper::redirect(Helper::isLoggedIn() ? 'profile' : '');
            return;
        }
        if (!VtbPayment::enabled() || (float)$payment['amount'] <= 0) {
            $_SESSION['error_message'] = 'Онлайн-оплата сейчас недоступна. Администратор свяжется с вами.';
            Helper::redirect(Helper::isLoggedIn() ? 'profile' : '');
            return;
        }
        // Рекламу можно оплатить только после одобрения модератором
        if ($payment['kind'] === 'ad' && in_array($payment['status'], ['pending', 'failed'], true)) {
            $ad = (new Ad())->findById((int)$payment['ad_id']);
            if (!$ad || $ad['status'] !== 'approved') {
                $_SESSION['error_message'] = 'Оплата откроется после одобрения рекламы модератором.';
                Helper::redirect(Helper::isLoggedIn() ? 'profile' : '');
                return;
            }
        }
        // Мероприятие — тоже, и только пока его дата не прошла
        if ($payment['kind'] === 'event' && in_array($payment['status'], ['pending', 'failed'], true)) {
            $event = (new Event())->findById((int)$payment['event_id']);
            if (!$event || !Event::isPayable($event)) {
                $_SESSION['error_message'] = 'Оплатить можно мероприятие, которое одобрил модератор и дата которого не прошла.';
                Helper::redirect(Helper::isLoggedIn() ? 'profile' : '');
                return;
            }
        }
        $res = PaymentService::startBankPayment((int)$payment['id']);
        if (!$res['ok']) {
            if (!empty($res['paid'])) {
                $this->renderResult(PaymentService::find((int)$payment['id']), null);
                return;
            }
            $this->renderResult($payment, 'Не удалось открыть страницу оплаты: ' . $res['error']);
            return;
        }
        header('Location: ' . $res['formUrl']);
        exit;
    }

    /** returnUrl: банк возвращает покупателя с ?orderId=… */
    public function success()
    {
        $this->handleReturn();
    }

    /** failUrl */
    public function fail()
    {
        $this->handleReturn();
    }

    private function handleReturn(): void
    {
        $orderId = trim((string)($_GET['orderId'] ?? ''));
        $payment = $orderId !== '' ? PaymentService::findByBankOrderId($orderId) : null;
        if (!$payment) {
            $this->renderResult(null, 'Заказ не найден. Если деньги списались — напишите нам, укажите дату и сумму оплаты.');
            return;
        }
        // Статус берём только у банка, не из параметров URL
        $sync = PaymentService::syncFromBank($payment);
        $this->renderResult(PaymentService::find((int)$payment['id']), $sync['ok'] ? null : $sync['error']);
    }

    private function renderResult(?array $payment, ?string $error): void
    {
        if ($payment) {
            self::allowInSession((int)$payment['id']);
        }
        View::render('payments/result', ['payment' => $payment, 'error' => $error]);
    }

    /**
     * Callback-уведомление банка: ?mdOrder=…&orderNumber=…&operation=deposited|refunded|reversed|declinedByTimeout&status=1|0[&checksum=…]
     * Ответ 200 — банк перестаёт повторять уведомление.
     */
    public function callback()
    {
        $query = $_GET ?: $_POST;
        if (!VtbPayment::verifyCallback($query)) {
            http_response_code(403);
            echo 'BAD CHECKSUM';
            return;
        }
        $orderId = trim((string)($query['mdOrder'] ?? ''));
        $payment = $orderId !== '' ? PaymentService::findByBankOrderId($orderId) : null;
        $bankCards = $payment || $orderId === '' ? null : new PartnerBankCard();
        if ($bankCards && ($card = $bankCards->findByOrderId($orderId))) {
            $ok = $bankCards->sync($card)['ok'];
            http_response_code($ok ? 200 : 503);
            echo $ok ? 'OK' : 'RETRY';
            return;
        }
        if (!$payment) {
            ActivityLogger::info('payment.callback_unknown', 'Уведомление банка по неизвестному заказу', 'payment', null, [
                'mdOrder' => mb_substr($orderId, 0, 64), 'orderNumber' => mb_substr((string)($query['orderNumber'] ?? ''), 0, 32),
            ]);
            http_response_code(200);
            echo 'OK';
            return;
        }
        $sync = PaymentService::syncFromBank($payment);
        ActivityLogger::info('payment.callback', 'Уведомление банка о статусе', 'payment', (int)$payment['id'], [
            'operation' => mb_substr((string)($query['operation'] ?? ''), 0, 32),
            'status' => $sync['status'] ?? null,
        ]);
        if (!$sync['ok']) {
            // 5xx — банк повторит уведомление позже
            http_response_code(503);
            echo 'RETRY';
            return;
        }
        http_response_code(200);
        echo 'OK';
    }

    public function adminRefund()
    {
        Helper::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $amount = (float)str_replace([' ', ','], ['', '.'], (string)($_POST['amount'] ?? '0'));
            $res = PaymentService::refund((int)($_POST['payment_id'] ?? 0), $amount, (int)Helper::getAdminId());
            if ($res['ok']) {
                $_SESSION['success_message'] = 'Возврат ' . number_format($res['amount'], 2, ',', ' ') . ' ₸ выполнен'
                    . ($res['full'] ? ' (полный)' : ' (частичный)') . '. Не забудьте проверить чек возврата в онлайн-кассе.';
            } else {
                $_SESSION['error_message'] = 'Возврат не выполнен: ' . $res['error'];
            }
        }
        $this->backToPayments();
    }

    public function adminSync()
    {
        Helper::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $payment = PaymentService::find((int)($_POST['payment_id'] ?? 0));
            if ($payment) {
                $res = PaymentService::syncFromBank($payment);
                if ($res['ok']) {
                    $_SESSION['success_message'] = 'Статус в банке проверен: ' . $res['status'];
                } else {
                    $_SESSION['error_message'] = 'Не удалось проверить статус: ' . $res['error'];
                }
            }
        }
        $this->backToPayments();
    }

    private function backToPayments(): void
    {
        $q = [];
        if (!empty($_POST['year'])) {
            $q['year'] = (int)$_POST['year'];
        }
        if (!empty($_POST['month'])) {
            $q['month'] = (int)$_POST['month'];
        }
        Helper::redirect('admin/payments' . ($q ? '?' . http_build_query($q) : ''));
    }

    public function adminIndex()
    {
        Helper::requireAdmin();

        $tree = PaymentService::archiveTree();
        $year = isset($_GET['year']) ? (int)$_GET['year'] : 0;
        $month = isset($_GET['month']) ? (int)$_GET['month'] : 0;
        if (!$year && !empty($tree)) {
            $year = (int)array_key_first($tree);
        }
        if ($year && !$month && !empty($tree[$year])) {
            $month = (int)max(array_keys($tree[$year]));
        }
        $receipts = ($year && $month >= 1 && $month <= 12) ? PaymentService::receiptsForMonth($year, $month) : [];

        View::render('admin/payments', [
            'pending' => array_merge(PaymentService::listByStatus('pending'), PaymentService::listByStatus('failed')),
            'tree' => $tree,
            'year' => $year,
            'month' => $month,
            'receipts' => $receipts,
        ]);
    }

    public function adminConfirm()
    {
        Helper::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = PaymentService::confirm((int)($_POST['payment_id'] ?? 0), (int)Helper::getAdminId());
            if ($result['ok']) {
                $parts = ['Оплата подтверждена, чек № ' . $result['receipt'] . ' сохранён в архиве'];
                $parts[] = $result['email'] ? 'отправлен на email' : 'email НЕ отправлен (проверьте SMTP)';
                $parts[] = $result['message'] ? 'отправлен в сообщения пользователя' : 'сообщение на сайте не отправлено (нет аккаунта)';
                $_SESSION['success_message'] = implode(', ', $parts) . '.';
            } else {
                $_SESSION['error_message'] = $result['error'];
            }
        }
        Helper::redirect('admin/payments');
    }

    public function adminCancel()
    {
        Helper::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int)($_POST['payment_id'] ?? 0);
            if (PaymentService::cancel($id)) {
                ActivityLogger::info('payment.cancel', 'Заявка на оплату отменена', 'payment', $id);
                $_SESSION['success_message'] = 'Заявка на оплату отменена';
            } else {
                $_SESSION['error_message'] = 'Не удалось отменить заявку';
            }
        }
        Helper::redirect('admin/payments');
    }

    public function adminReceipt()
    {
        Helper::requireAdmin();
        $payment = PaymentService::find((int)($_GET['id'] ?? 0));
        if (!$payment || !in_array($payment['status'], ['paid', 'refunded'], true)) {
            $_SESSION['error_message'] = 'Чек не найден';
            Helper::redirect('admin/payments');
            return;
        }
        $paidAt = strtotime((string)$payment['paid_at']);
        $this->outputReceipt($payment, !empty($_GET['download']),
            'admin/payments?year=' . date('Y', $paidAt) . '&month=' . date('n', $paidAt), 'Вернуться к чекам');
    }

    public function userReceipt()
    {
        if (!Helper::isLoggedIn()) {
            Helper::redirect('auth/login');
            return;
        }
        $payment = PaymentService::find((int)($_GET['id'] ?? 0));
        if (!$payment || !in_array($payment['status'], ['paid', 'refunded'], true) || (int)$payment['user_id'] !== (int)Helper::getUserId()) {
            $_SESSION['error_message'] = 'Чек не найден';
            Helper::redirect('messages');
            return;
        }
        $this->outputReceipt($payment, !empty($_GET['download']), 'profile', 'Вернуться в кабинет');
    }

    private function outputReceipt(array $payment, bool $download, string $backPath, string $backLabel): void
    {
        header('Content-Type: text/html; charset=UTF-8');
        header('X-Robots-Tag: noindex');
        if ($download) {
            header('Content-Disposition: attachment; filename="' . $payment['receipt_number'] . '.html"');
        }
        $html = PaymentService::receiptHtml($payment);
        if (!$download) {
            // Кнопка — только на странице сайта: в архивный файл, письмо и на печать она не попадает
            $html = str_replace('</head>', '<meta name="viewport" content="width=device-width, initial-scale=1">'
                . '<style>@media print{.receipt-back{display:none}}</style></head>', $html);
            $html = str_replace('</body>', '<div class="receipt-back" style="max-width:420px;margin:16px auto 0;text-align:center;">'
                . '<a href="' . Helper::escape(BASE_URL . $backPath) . '" style="display:inline-block;padding:12px 24px;border-radius:8px;'
                . 'background:#667eea;color:#fff;font-weight:bold;text-decoration:none;">← ' . Helper::escape($backLabel) . '</a></div></body>', $html);
        }
        echo $html;
    }
}
