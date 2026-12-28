<?php
/**
 * Удаляет тестовые мероприятия без настоящего фото, которыми раньше наполняли ленту.
 *
 * Просмотр (ничего не меняет): php scripts/cleanup_test_events.php
 * Удаление:                    php scripts/cleanup_test_events.php --apply
 *
 * Тестовым считается мероприятие, у которого и название, и описание совпадают с шаблоном.
 * Мероприятия с загруженным фото (не заглушкой seed_event_*) остаются.
 * Мероприятия с перепиской или платежами не удаляются.
 * Постоянные мероприятия (is_demo = 1) не затрагиваются.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/autoload.php';

$apply = in_array('--apply', $argv, true);
$db = Database::getInstance()->getConnection();
DemoEvents::ensureSchema($db);
$photosDir = dirname(__DIR__) . '/' . rtrim(UPLOAD_DIR, '/') . '/photos/';

$hasPayments = (bool)$db->query("SHOW TABLES LIKE 'payments'")->fetchColumn();
$inUseSql = "EXISTS (SELECT 1 FROM messages m WHERE m.event_id = e.id)"
    . ($hasPayments ? " OR EXISTS (SELECT 1 FROM payments p WHERE p.event_id = e.id)" : '');

$find = $db->prepare("
    SELECT e.id, e.user_id, e.title, e.photo, e.event_date, ($inUseSql) AS in_use
    FROM events e
    WHERE e.title = ? AND e.description = ? AND e.is_demo = 0
    ORDER BY e.id
");

$hasRealPhoto = static function (array $event) use ($photosDir): bool {
    $photo = (string)($event['photo'] ?? '');
    return $photo !== '' && strpos($photo, 'seed_event_') !== 0 && is_file($photosDir . $photo);
};

$toDelete = [];
foreach (require __DIR__ . '/seed_event_templates.php' as $template) {
    $find->execute([$template['title'], $template['description']]);
    foreach ($find->fetchAll() as $event) {
        $line = "#{$event['id']} {$event['title']} ({$event['event_date']}), автор #{$event['user_id']}";
        if ($hasRealPhoto($event)) {
            echo "[оставляем: есть фото] {$line}\n";
            continue;
        }
        if ($event['in_use']) {
            echo "[оставляем: есть переписка или платёж] {$line}\n";
            continue;
        }
        echo "[тестовое] {$line}\n";
        $toDelete[] = $event;
    }
}

if (!$apply) {
    echo "\nНайдено тестовых мероприятий без фото: " . count($toDelete) . ". Ничего не удалено; для удаления добавьте --apply\n";
    exit;
}

if ($toDelete) {
    $ids = array_column($toDelete, 'id');
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $db->prepare("DELETE FROM events WHERE id IN ($marks)")->execute($ids);
}

// Сгенерированные заглушки больше не нужны
foreach ($toDelete as $event) {
    if ($event['photo'] === 'seed_event_' . $event['id'] . '.jpg' && is_file($photosDir . $event['photo'])) {
        unlink($photosDir . $event['photo']);
    }
}
echo "\nУдалено тестовых мероприятий без фото: " . count($toDelete) . "\n";
