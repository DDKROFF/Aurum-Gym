<?php /** @var array $items @var array $p @var string $q @var string $role */
$back = safe_path((string) ($_SERVER['REQUEST_URI'] ?? '/admin/users')) ?: '/admin/users';
?>
<section class="container panel">
    <?php View::partial('panel_nav'); ?>
    <div class="panel-main">
        <header class="panel-head">
            <div>
                <p class="eyebrow">Администрирование</p>
                <h1 class="h2">Пользователи и роли</h1>
            </div>
        </header>

        <form class="filters card" method="get" action="<?= e(url('/admin/users')) ?>">
            <div class="field">
                <label for="u-q">Поиск</label>
                <input id="u-q" name="q" type="search" maxlength="60" placeholder="ФИО, e-mail, телефон" value="<?= e($q) ?>">
            </div>
            <div class="field">
                <label for="u-role">Роль</label>
                <select id="u-role" name="role">
                    <option value="">Все</option>
                    <?php foreach (['admin', 'trainer', 'client'] as $r): ?>
                    <option value="<?= $r ?>"<?= $role === $r ? ' selected' : '' ?>><?= e(role_label($r)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary btn-sm" type="submit">Найти</button>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/users')) ?>">Сбросить</a>
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Пользователь</th><th>Телефон</th><th>Роль</th><th>Регистрация</th><th>Статус</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($items as $u): $self = (int) $u['id'] === Auth::id(); ?>
                    <tr>
                        <td class="user-cell"><?= avatar($u, 'avatar-sm') ?><div><strong><?= e($u['full_name']) ?></strong><br><small class="muted"><?= e($u['email']) ?></small></div></td>
                        <td><?= e($u['phone'] ?? '—') ?></td>
                        <td>
                            <?php if ($self): ?>
                                <span class="badge badge-role"><?= e(role_label($u['role'])) ?></span> <small class="muted">(вы)</small>
                            <?php else: ?>
                            <form class="status-form" method="post" action="<?= e(url('/admin/users/' . (int) $u['id'] . '/role')) ?>">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="back" value="<?= e($back) ?>">
                                <label class="sr-only" for="ro-<?= (int) $u['id'] ?>">Роль</label>
                                <select id="ro-<?= (int) $u['id'] ?>" name="role" data-autosubmit data-confirm-change="Сменить роль пользователя?">
                                    <?php foreach (['admin', 'trainer', 'client'] as $r): ?>
                                    <option value="<?= $r ?>"<?= $u['role'] === $r ? ' selected' : '' ?>><?= e(role_label($r)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <noscript><button class="btn btn-link" type="submit">OK</button></noscript>
                            </form>
                            <?php endif; ?>
                        </td>
                        <td><?= e(date_ru($u['created_at'])) ?></td>
                        <td><span class="badge badge-<?= (int) $u['is_active'] === 1 ? 'active' : 'cancelled' ?>"><?= (int) $u['is_active'] === 1 ? 'Активен' : 'Заблокирован' ?></span></td>
                        <td class="row-actions">
                            <?php if ($u['role'] === 'client'): ?><a href="<?= e(url('/trainer/clients/' . (int) $u['id'])) ?>">Карточка</a><?php endif; ?>
                            <?php if (!$self): ?>
                            <form method="post" action="<?= e(url('/admin/users/' . (int) $u['id'] . '/active')) ?>" data-confirm="Изменить статус учётной записи?">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="back" value="<?= e($back) ?>">
                                <button class="btn btn-link btn-danger-text" type="submit"><?= (int) $u['is_active'] === 1 ? 'Блокировать' : 'Разблокировать' ?></button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php View::partial('pagination', ['p' => $p, 'base' => url('/admin/users'), 'query' => ['q' => $q, 'role' => $role]]); ?>
    </div>
</section>
