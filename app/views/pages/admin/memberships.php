<?php /** @var array $items @var array $p @var string $status @var string $q @var array $statuses */ ?>
<section class="container panel">
    <?php View::partial('panel_nav'); ?>
    <div class="panel-main">
        <header class="panel-head">
            <div>
                <p class="eyebrow">Администрирование</p>
                <h1 class="h2">Абонементы</h1>
            </div>
            <a class="btn btn-primary btn-sm" href="<?= e(url('/admin/memberships/new')) ?>">+ Продать абонемент</a>
        </header>

        <form class="filters card" method="get" action="<?= e(url('/admin/memberships')) ?>">
            <div class="field">
                <label for="f-q">Поиск</label>
                <input id="f-q" name="q" type="search" maxlength="60" placeholder="Клиент, e-mail, № документа" value="<?= e($q) ?>">
            </div>
            <div class="field">
                <label for="f-status">Статус</label>
                <select id="f-status" name="status">
                    <option value="">Все</option>
                    <?php foreach ($statuses as $s): ?>
                    <option value="<?= e($s['code']) ?>"<?= $status === $s['code'] ? ' selected' : '' ?>><?= e($s['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary btn-sm" type="submit">Найти</button>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/memberships')) ?>">Сбросить</a>
        </form>

        <?php if ($items): ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>№</th><th>Клиент</th><th>Тариф</th><th>Период</th><th>Посещ.</th><th>Оплачено</th><th>Статус</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($items as $m): ?>
                    <tr>
                        <td><?= e($m['doc_number']) ?></td>
                        <td><a href="<?= e(url('/trainer/clients/' . (int) $m['client_id'])) ?>"><?= e($m['client_name']) ?></a><br><small class="muted"><?= e($m['client_email']) ?></small></td>
                        <td><?= e($m['plan_name']) ?></td>
                        <td><?= e(date_ru($m['start_date'])) ?><br><?= e(date_ru($m['end_date'])) ?></td>
                        <td><?= (int) $m['visits_used'] ?><?= $m['visits_total'] !== null ? '/' . (int) $m['visits_total'] : '' ?></td>
                        <td><?= e(money($m['price_paid'])) ?><br><small class="muted"><?= e(pay_label((string) $m['payment_method'])) ?></small></td>
                        <td>
                            <form class="status-form" method="post" action="<?= e(url('/admin/memberships/' . (int) $m['id'] . '/status')) ?>">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="back" value="<?= e(safe_path((string) ($_SERVER['REQUEST_URI'] ?? '/admin/memberships'))) ?>">
                                <label class="sr-only" for="st-<?= (int) $m['id'] ?>">Статус</label>
                                <select id="st-<?= (int) $m['id'] ?>" name="status" data-autosubmit>
                                    <?php foreach ($statuses as $s): ?>
                                    <option value="<?= e($s['code']) ?>"<?= $m['status_code'] === $s['code'] ? ' selected' : '' ?>><?= e($s['title']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <noscript><button class="btn btn-link" type="submit">OK</button></noscript>
                            </form>
                        </td>
                        <td><a href="<?= e(url('/receipt/' . (int) $m['id'])) ?>">Документ</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php View::partial('pagination', ['p' => $p, 'base' => url('/admin/memberships'), 'query' => ['q' => $q, 'status' => $status]]); ?>
        <?php else: ?>
        <div class="card empty"><p class="muted">Абонементы не найдены.</p></div>
        <?php endif; ?>
    </div>
</section>
