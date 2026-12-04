<?php
$role = Auth::role();
$path = current_path();
$items = [];
if ($role === 'client') {
    $items = [['/cabinet', 'Обзор'], ['/cabinet/documents', 'Документы'], ['/profile', 'Профиль']];
} elseif ($role === 'trainer') {
    $items = [['/trainer', 'Рабочий стол'], ['/trainer/visits', 'Журнал посещений'], ['/profile', 'Профиль']];
} elseif ($role === 'admin') {
    $items = [
        ['/admin', 'Обзор'], ['/admin/memberships', 'Абонементы'], ['/admin/plans', 'Тарифы'], ['/admin/users', 'Пользователи'],
        ['/admin/reports', 'Отчёты'], ['/admin/messages', 'Сообщения'], ['/trainer', 'Посещения'], ['/profile', 'Профиль'],
    ];
}
$unread = $role === 'admin' ? MessageModel::unread() : 0;
$u = Auth::user() ?? [];
?>
<aside class="panel-nav" aria-label="Навигация кабинета">
    <div class="panel-user">
        <?= avatar($u) ?>
        <div>
            <strong><?= e($u['full_name'] ?? '') ?></strong>
            <span class="badge badge-role"><?= e(role_label($role)) ?></span>
        </div>
    </div>
    <ul>
<?php foreach ($items as [$href, $label]):
    $active = $path === $href || ($href !== '/admin' && $href !== '/trainer' && $href !== '/cabinet' && str_starts_with($path, $href . '/'));
?>
        <li><a href="<?= e(url($href)) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= e($label) ?><?php if ($href === '/admin/messages' && $unread > 0): ?> <span class="count-pill"><?= $unread ?></span><?php endif; ?></a></li>
<?php endforeach; ?>
    </ul>
</aside>
