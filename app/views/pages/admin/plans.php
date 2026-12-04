<?php /** @var array $plans @var ?array $edit */
$f = $edit ?? [];
$action = url($edit ? '/admin/plans/' . (int) $edit['id'] : '/admin/plans');
?>
<section class="container panel">
    <?php View::partial('panel_nav'); ?>
    <div class="panel-main">
        <header class="panel-head">
            <div>
                <p class="eyebrow">Администрирование</p>
                <h1 class="h2">Тарифы</h1>
            </div>
        </header>

        <form class="card form" method="post" action="<?= e($action) ?>">
            <h2 class="h3"><?= $edit ? 'Редактирование тарифа' : 'Новый тариф' ?></h2>
            <?= Csrf::field() ?>
            <div class="field-row">
                <div class="field">
                    <label for="pl-name">Название</label>
                    <input id="pl-name" name="name" type="text" required maxlength="100" value="<?= old('name', $f['name'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="pl-price">Цена, ₽</label>
                    <input id="pl-price" name="price" type="text" inputmode="decimal" required value="<?= old('price', isset($f['price']) ? (string) (float) $f['price'] : '') ?>">
                </div>
            </div>
            <div class="field-row field-row-3">
                <div class="field">
                    <label for="pl-days">Срок, дней</label>
                    <input id="pl-days" name="duration_days" type="number" min="1" max="3650" required value="<?= old('duration_days', (string) ($f['duration_days'] ?? '30')) ?>">
                </div>
                <div class="field">
                    <label for="pl-visits">Лимит посещений <span class="muted">(пусто = безлимит)</span></label>
                    <input id="pl-visits" name="visits_limit" type="number" min="1" max="9999" value="<?= old('visits_limit', isset($f['visits_limit']) ? (string) $f['visits_limit'] : '') ?>">
                </div>
                <div class="field">
                    <label for="pl-sort">Порядок</label>
                    <input id="pl-sort" name="sort_order" type="number" min="0" max="999" value="<?= old('sort_order', (string) ($f['sort_order'] ?? '100')) ?>">
                </div>
            </div>
            <div class="field">
                <label for="pl-desc">Описание</label>
                <textarea id="pl-desc" name="description" rows="2" maxlength="500"><?= old('description', $f['description'] ?? '') ?></textarea>
            </div>
            <div class="btn-row">
                <button class="btn btn-primary" type="submit"><?= $edit ? 'Сохранить' : 'Создать тариф' ?></button>
                <?php if ($edit): ?><a class="btn btn-ghost" href="<?= e(url('/admin/plans')) ?>">Отмена</a><?php endif; ?>
            </div>
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Название</th><th>Цена</th><th>Срок</th><th>Посещения</th><th>Статус</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($plans as $pl): ?>
                    <tr>
                        <td><strong><?= e($pl['name']) ?></strong><br><small class="muted"><?= e($pl['description'] ?? '') ?></small></td>
                        <td><?= e(money($pl['price'])) ?></td>
                        <td><?= (int) $pl['duration_days'] ?> дн.</td>
                        <td><?= $pl['visits_limit'] === null ? 'безлимит' : (int) $pl['visits_limit'] ?></td>
                        <td><span class="badge badge-<?= (int) $pl['is_active'] === 1 ? 'active' : 'cancelled' ?>"><?= (int) $pl['is_active'] === 1 ? 'Продаётся' : 'Скрыт' ?></span></td>
                        <td class="row-actions">
                            <a href="<?= e(url('/admin/plans?edit=' . (int) $pl['id'])) ?>">Изменить</a>
                            <form method="post" action="<?= e(url('/admin/plans/' . (int) $pl['id'] . '/toggle')) ?>">
                                <?= Csrf::field() ?>
                                <button class="btn btn-link" type="submit"><?= (int) $pl['is_active'] === 1 ? 'Скрыть' : 'Показать' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
