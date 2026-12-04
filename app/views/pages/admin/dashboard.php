<?php
/** @var array $month @var array $day @var array $counts @var array $stats @var int $unread @var array $expiring @var array $recent @var array $months */
$max = 1.0;
foreach ($months as $mo) {
    $max = max($max, (float) $mo['revenue']);
}
$monthNames = ['01' => 'янв', '02' => 'фев', '03' => 'мар', '04' => 'апр', '05' => 'май', '06' => 'июн', '07' => 'июл', '08' => 'авг', '09' => 'сен', '10' => 'окт', '11' => 'ноя', '12' => 'дек'];
?>
<section class="container panel">
    <?php View::partial('panel_nav'); ?>
    <div class="panel-main">
        <header class="panel-head">
            <div>
                <p class="eyebrow">Администрирование</p>
                <h1 class="h2">Обзор клуба</h1>
            </div>
            <a class="btn btn-primary btn-sm" href="<?= e(url('/admin/memberships/new')) ?>">+ Продать абонемент</a>
        </header>

        <div class="grid grid-4 kpi-grid">
            <div class="card kpi"><span class="muted">Выручка за месяц</span><strong class="accent"><?= e(money($month['revenue'])) ?></strong><small class="muted"><?= (int) $month['cnt'] ?> продаж</small></div>
            <div class="card kpi"><span class="muted">Выручка сегодня</span><strong><?= e(money($day['revenue'])) ?></strong><small class="muted"><?= (int) $day['cnt'] ?> продаж</small></div>
            <div class="card kpi"><span class="muted">Активных абонементов</span><strong><?= (int) $stats['active'] ?></strong><small class="muted">средний чек <?= e(money($month['avg_check'])) ?></small></div>
            <div class="card kpi"><span class="muted">Клиентов / тренеров</span><strong><?= (int) $counts['client'] ?> / <?= (int) $counts['trainer'] ?></strong><small class="muted">новых за месяц: <?= (int) $month['new_clients'] ?></small></div>
        </div>

        <?php if ($unread > 0): ?>
        <div class="alert alert-info"><span>Новых сообщений с сайта: <strong><?= $unread ?></strong>. <a href="<?= e(url('/admin/messages')) ?>">Открыть</a></span></div>
        <?php endif; ?>

        <div class="two-col">
            <div class="card">
                <h2 class="h3">Выручка по месяцам</h2>
                <?php if ($months): ?>
                <ul class="bars">
                    <?php foreach ($months as $mo): ?>
                    <li>
                        <span class="bar-label"><?= e($monthNames[substr($mo['ym'], 5, 2)] ?? '') ?> <?= e(substr($mo['ym'], 2, 2)) ?></span>
                        <span class="bar-track"><span class="bar" data-w="<?= (int) round((float) $mo['revenue'] / $max * 100) ?>"></span></span>
                        <span class="bar-val"><?= e(money($mo['revenue'])) ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?><p class="muted">Продаж пока нет.</p><?php endif; ?>
            </div>
            <div class="card">
                <h2 class="h3">Истекают в ближайшие 7 дней</h2>
                <?php if ($expiring): ?>
                <ul class="timeline">
                    <?php foreach ($expiring as $m): ?>
                    <li><time>до <?= e(date_ru($m['end_date'])) ?></time><span><?= e($m['client_name']) ?> · <?= e($m['plan_name']) ?></span></li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?><p class="muted">Таких абонементов нет.</p><?php endif; ?>
            </div>
        </div>

        <h2 class="h3">Последние продажи</h2>
        <?php if ($recent): ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>№</th><th>Дата</th><th>Клиент</th><th>Тариф</th><th>Сумма</th><th>Статус</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($recent as $m): ?>
                    <tr>
                        <td><?= e($m['doc_number']) ?></td>
                        <td><?= e(datetime_ru($m['created_at'])) ?></td>
                        <td><a href="<?= e(url('/trainer/clients/' . (int) $m['client_id'])) ?>"><?= e($m['client_name']) ?></a></td>
                        <td><?= e($m['plan_name']) ?></td>
                        <td><?= e(money($m['price_paid'])) ?></td>
                        <td><span class="badge badge-<?= e($m['status_code']) ?>"><?= e($m['status_title']) ?></span></td>
                        <td><a href="<?= e(url('/receipt/' . (int) $m['id'])) ?>">Документ</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?><p class="muted">Продаж пока нет.</p><?php endif; ?>
    </div>
</section>
