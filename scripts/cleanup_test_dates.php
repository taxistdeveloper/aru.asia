<?php
/**
 * Удаляет тестовые свидания, которыми раньше наполняли ленту.
 *
 * Просмотр (ничего не меняет): php scripts/cleanup_test_dates.php
 * Удаление:                    php scripts/cleanup_test_dates.php --apply
 *
 * Тестовым считается свидание с тестовым адресом и заголовком, созданное пачкой:
 * не меньше трёх таких у разных авторов в пределах 30 секунд. Одиночные объявления
 * пользователей под это не попадают. Свидания с перепиской не удаляются.
 * Постоянные примеры (is_demo = 1) не затрагиваются.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/autoload.php';

const BATCH_SECONDS = 30;
const BATCH_MIN_AUTHORS = 3;

$titles = [
    'ИНТЕРЕСНО: серьёзные отношения',
    'ИНТЕРЕСНО: новые друзья',
    'ИНТЕРЕСНО: общение-флирт',
    'ИНТЕРЕСНО: просто повеселится',
    'ИНТЕРЕСНО: спонтанное приключение',
];
$locations = [
    '15, проспект Нурсултана Назарбаева, Караганда, Казахстан',
    '42, проспект Строителей, Караганда, Казахстан',
    '8, улица Ермекова, Караганда, Казахстан',
    '101, бульвар Мира, Караганда, Казахстан',
    '3, улица Комиссарова, Караганда, Казахстан',
    '27, проспект Шахтёров, Караганда, Казахстан',
    '5, улица Алиханова, Караганда, Казахстан',
    '19, улица Гоголя, Караганда, Казахстан',
    '1, площадь Независимости, Караганда, Казахстан',
    '12, улица Бухар-Жырау, Караганда, Казахстан',
    '50, проспект Бухар-Жырау, Караганда, Казахстан',
    '7, улица Мустафина, Караганда, Казахстан',
    '22, улица Таттимбета, Караганда, Казахстан',
    '10, улица Костенко, Караганда, Казахстан',
    '33, улица Казыбек би, Караганда, Казахстан',
    '6, улица Сатпаева, Караганда, Казахстан',
    '18, улица Молокова, Караганда, Казахстан',
    '2, улица Лободы, Караганда, Казахстан',
    '9, улица Омарова, Караганда, Казахстан',
    '14, улица Кривогуза, Караганда, Казахстан',
];

$apply = in_array('--apply', $argv, true);
$db = Database::getInstance()->getConnection();
DemoDates::ensureSchema($db);

$marks = static fn(array $items): string => implode(',', array_fill(0, count($items), '?'));
$stmt = $db->prepare("
    SELECT d.id, d.user_id, d.title, d.location, d.date_time, UNIX_TIMESTAMP(d.created_at) AS created_ts,
           EXISTS (SELECT 1 FROM messages m WHERE m.date_id = d.id) AS in_use
    FROM dates d
    WHERE d.is_demo = 0 AND d.title IN ({$marks($titles)}) AND d.location IN ({$marks($locations)})
    ORDER BY d.id
");
$stmt->execute(array_merge($titles, $locations));
$dates = $stmt->fetchAll();

$toDelete = [];
foreach ($dates as $date) {
    $authors = [];
    foreach ($dates as $other) {
        if (abs($other['created_ts'] - $date['created_ts']) <= BATCH_SECONDS) {
            $authors[$other['user_id']] = true;
        }
    }
    $line = "#{$date['id']} {$date['title']}, {$date['location']} ({$date['date_time']}), автор #{$date['user_id']}";
    if (count($authors) < BATCH_MIN_AUTHORS) {
        echo "[оставляем: создано отдельно] {$line}\n";
    } elseif ($date['in_use']) {
        echo "[оставляем: есть переписка] {$line}\n";
    } else {
        echo "[тестовое] {$line}\n";
        $toDelete[] = $date['id'];
    }
}

if (!$apply) {
    echo "\nНайдено тестовых свиданий: " . count($toDelete) . ". Ничего не удалено; для удаления добавьте --apply\n";
    exit;
}

if ($toDelete) {
    $db->prepare("DELETE FROM dates WHERE id IN ({$marks($toDelete)})")->execute($toDelete);
}
echo "\nУдалено тестовых свиданий: " . count($toDelete) . "\n";
