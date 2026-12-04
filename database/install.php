<?php
declare(strict_types=1);

/**
 * Установщик (только CLI):
 *   php database/install.php                     — схема + администратор + тарифы
 *   php database/install.php --demo              — плюс демо-данные (тренеры, клиенты, продажи, посещения)
 *   php database/install.php --admin-pass=Secret — задать пароль администратора
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

$opts = getopt('', ['demo', 'admin-pass::', 'admin-email::']);
$pdo = Database::pdo();

// 1. Схема
$sql = (string) file_get_contents(__DIR__ . '/schema.sql');
$sql = (string) preg_replace('/^\s*--.*$/m', '', $sql);
$installed = (int) Database::value("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'") > 0;
foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
    if ($installed && stripos($stmt, 'ALTER TABLE users ADD CONSTRAINT') === 0) {
        continue; // внешний ключ уже создан
    }
    $pdo->exec($stmt);
}
echo "✔ Схема БД применена\n";

// 2. Администратор
$adminEmail = mb_strtolower((string) ($opts['admin-email'] ?? 'admin@aurum-gym.local'));
if (!UserModel::findByEmail($adminEmail)) {
    $pass = (string) ($opts['admin-pass'] ?? '');
    $generated = false;
    if ($pass === '') {
        $pass = bin2hex(random_bytes(6)) . 'Aa1';
        $generated = true;
    }
    UserModel::create($adminEmail, Security::hash($pass), 'Администратор клуба', '+7 (495) 000-00-00', 'admin');
    echo "✔ Администратор: {$adminEmail} / {$pass}" . ($generated ? "  (сохраните пароль, он показан один раз)" : '') . "\n";
} else {
    echo "• Администратор уже существует: {$adminEmail}\n";
}

// 3. Тарифы
if ((int) Database::value('SELECT COUNT(*) FROM plans') === 0) {
    foreach ([
        ['Разовое посещение', 'Один визит в тренажёрный зал без обязательств.', 1, 1, '1200', 10],
        ['Месяц · 12 посещений', 'Гибкий формат: 12 тренировок в течение 30 дней.', 30, 12, '6900', 20],
        ['Месяц · безлимит', 'Безлимитный доступ в зал на 30 дней.', 30, null, '9500', 30],
        ['Квартал · безлимит', 'Три месяца без ограничений. Выгода 15%.', 90, null, '24200', 40],
        ['Год · Aurum', 'Годовое членство с приоритетной записью к тренерам.', 365, null, '79000', 50],
    ] as [$name, $desc, $days, $visits, $price, $sort]) {
        PlanModel::create(['name' => $name, 'description' => $desc, 'duration_days' => $days, 'visits_limit' => $visits, 'price' => $price, 'sort_order' => $sort]);
    }
    echo "✔ Тарифы созданы\n";
}

// 4. Демо-данные
if (isset($opts['demo']) && (int) Database::value("SELECT COUNT(*) FROM users WHERE role <> 'admin'") === 0) {
    $demoPass = 'Demo#Gym2026';
    $h = Security::hash($demoPass);
    $t1 = UserModel::create('trainer@aurum-gym.local', $h, 'Алексей Громов', '+7 (900) 111-22-33', 'trainer');
    $t2 = UserModel::create('trainer2@aurum-gym.local', $h, 'Мария Левицкая', '+7 (900) 222-33-44', 'trainer');
    UserModel::updateProfile($t1, ['full_name' => 'Алексей Громов', 'phone' => '+7 (900) 111-22-33', 'birth_date' => null, 'emergency_contact' => null, 'goal' => null,
        'specialization' => 'Силовой тренинг, пауэрлифтинг', 'bio' => 'Мастер спорта, 12 лет практики. Строит программы под результат: сила, масса, рельеф.']);
    UserModel::updateProfile($t2, ['full_name' => 'Мария Левицкая', 'phone' => '+7 (900) 222-33-44', 'birth_date' => null, 'emergency_contact' => null, 'goal' => null,
        'specialization' => 'Функциональный тренинг, реабилитация', 'bio' => 'Кинезиолог и тренер. Работает с осанкой, мобильностью и безопасным возвращением к нагрузкам.']);

    $adminId = (int) Database::value("SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1");
    $clients = [];
    foreach ([['client@aurum-gym.local', 'Игорь Романов'], ['anna@aurum-gym.local', 'Анна Соколова'], ['dmitry@aurum-gym.local', 'Дмитрий Орлов'], ['elena@aurum-gym.local', 'Елена Власова']] as [$em, $nm]) {
        $clients[] = UserModel::create($em, $h, $nm, '+7 (999) ' . random_int(100, 999) . '-' . random_int(10, 99) . '-' . random_int(10, 99), 'client');
    }
    $plans = Database::all('SELECT id FROM plans ORDER BY sort_order');
    foreach ($clients as $i => $cid) {
        $planId = (int) $plans[($i + 1) % count($plans)]['id'];
        $mid = MembershipModel::sell($cid, $planId, date('Y-m-d', strtotime('-' . (5 + $i * 3) . ' days')), ['cash', 'card', 'transfer'][$i % 3], $i === 2 ? 10 : 0, null, $adminId);
        for ($v = 0; $v < 3 + $i; $v++) {
            $when = date('Y-m-d H:i:s', strtotime('-' . ($v * 2 + 1) . ' days 18:' . str_pad((string) random_int(0, 59), 2, '0', STR_PAD_LEFT)));
            Database::insert('INSERT INTO visits (membership_id, client_id, trainer_id, visited_at, comment) VALUES (?,?,?,?,?)', [$mid, $cid, $v % 2 ? $t1 : $t2, $when, $v === 0 ? 'Силовая тренировка, жим 80 кг' : null]);
            Database::exec('UPDATE memberships SET visits_used = visits_used + 1 WHERE id = ?', [$mid]);
        }
    }
    echo "✔ Демо-данные. Логины: trainer@aurum-gym.local, trainer2@..., client@..., anna@... Пароль: {$demoPass}\n";
}

MembershipModel::sync();
echo "Готово.\n";
