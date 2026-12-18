# Интернет-эквайринг ВТБ Казахстан

Код: `app/core/VtbPayment.php` (REST API RBS), `app/core/PaymentService.php`, `app/controllers/PaymentsController.php`.

## Настройки

`app/config/config.php` не хранится в git, поэтому на сервер этот блок нужно добавить вручную:

```php
define('VTB_ENABLED', true);
define('VTB_TEST_MODE', true);         // true — https://vtbkz.rbsuat.com, false — https://payment.vtb.kz
define('VTB_API_LOGIN', '...-api');
define('VTB_API_PASSWORD', '...');
define('VTB_CALLBACK_SECRET', '');     // если RBS включит подпись callback
```

## Адреса

| Назначение | URL |
|---|---|
| Возврат после успешной оплаты (`returnUrl`) | `https://aru.asia/payments/success` |
| Возврат после неуспешной оплаты (`failUrl`) | `https://aru.asia/payments/fail` |
| Callback-уведомления о статусе (сообщить в RBS Support) | `https://aru.asia/payments/callback` |

`returnUrl`/`failUrl` передаются в `register.do` автоматически. Callback-адрес RBS настраивает у себя —
отправьте его на support@rbs-payments.ru (копия e-comm@vtb-bank.kz) для тестового и потом для боевого мерчанта.

## Как работает

Реклама: «Отправить на модерацию» → модератор одобряет (статус `approved`) → рекламодатель получает ссылку `ads/pay`
→ «Оплатить и разместить рекламу» → после подтверждения оплаты реклама становится `active`.

Мероприятия — так же: одобрено → `awaiting_payment` → `events/pay` → `approved` (опубликовано). Нужны
`EVENT_PUBLISH_PAYMENT_ENABLED = true` и `EVENT_PUBLISH_PRICE_KZT`; при `false` публикация бесплатная, сразу после одобрения.
Редактировать мероприятие можно только до одобрения, чат открывается после публикации.

1. «Согласен оплатить» → запись в `payments` (pending) → `payments/pay` → `register.do` → платёжная страница банка.
2. Статус «Оплачен» ставится только по ответу `getOrderStatusExtended.do` (проверяются номер заказа и сумма) —
   из callback и при возврате покупателя на сайт. После этого чек уходит на email и в «Сообщения» автоматически.
3. Отказ банка → статус `failed`, покупатель видит причину и кнопку «Оплатить ещё раз».
4. Возврат (полный или частичный) — в «Оплаты и чеки», кнопка ↺ у чека (`refund.do`). Учёт в `payment_refunds`
   и `payments.refunded_amount`; полный возврат → статус `refunded`.
5. Кнопка ⟳ — сверить статус и сумму возвратов с банком вручную.
6. Ручная кнопка «Оплата получена» остаётся для оплат по счёту.

Номер заказа в банке: `ARU-<id оплаты>-<метка>` (виден в админке, используется для сверки с ЛК и отчётами).

## Фискализация

Онлайн-касса (НурКасса/Бухта) в код не подключена. Чек на сайте (`ARU-ГГГГ-NNNNNN`) — не фискальный.
Нужно выяснить у ВТБК/НурКассы, отправляет ли банк данные в кассу сам; если нет — подключать API кассы отдельно.
