<?php
/** @var string $from @var string $to @var array $summary @var array $byPlan @var array $byMethod @var array $byDay @var array $trainers @var array $register */
$maxPlan = 1.0;
foreach ($byPlan as $r) {
    $maxPlan = max($maxPlan, (float) $r['revenue']);
}
$maxDay = 1.0;
foreach ($byDay as $r) {
    $maxDay = max($maxDay, (float) $r['revenue']);
}
?>
<section class="container panel">
    <?php View::partial('panel_nav'); ?>
    <div class="panel-main">
        <header class="panel-head">
            <div>
                <p class="eyebrow">Администрирование</p>
                <h1 class="h2">Отчёты и выручка</h1>
            </div>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/reports/export?from=' . rawurlencode($from) . '&to=' . rawurlencode($to))) ?>">Скачать реестр продаж (CSV)</a>
        </header>

        <form class="filters card" method="get" action="<?= e(url('/admin/reports')) ?>">
            <div class="field"><label for="r-from">С</label><input id="r-from" type="date" name="from" value="<?= e($from) ?>"></div>
            <div class="field"><label for="r-to">По</label><input id="r-to" type="date" name="to" value="<?= e($to) ?>"></div>
            <button class="btn btn-primary btn-sm" type="submit">Показать</button>
        </form>

        <div class="grid grid-4 kpi-grid">
            <div class="card kpi"><span class="muted">Выручка</span><strong class="accent"><?= e(money($summary['revenue'])) ?></strong></div>
            <div class="card kpi"><span class="muted">Продано абонементов</span><strong><?= (int) $summary['cnt'] ?></strong></div>
            <div class="card kpi"><span class="muted">Средний чек</span><strong><?= e(money($summary['avg_check'])) ?></strong></div>
            <div class="card kpi"><span class="muted">Предоставлено скидок</span><strong><?= e(money($summary['discounts'])) ?></strong></div>
        </div>
        <div class="grid grid-3 kpi-grid">
            <div class="card kpi"><span class="muted">Посещений</span><strong><?= (int) $summary['visits'] ?></strong></div>
            <div class="card kpi"><span class="muted">Новых клиентов</span><strong><?= (int) $summary['new_clients'] ?></strong></div>
            <div class="card kpi"><span class="muted">Период</span><strong class="kpi-sm"><?= e(date_ru($from)) ?> — <?= e(date_ru($to)) ?></strong></div>
        </div>

        <div class="two-col">
            <div class="card">
                <h2 class="h3">По тарифам</h2>
                <?php if ($byPlan): ?>
                <ul class="bars">
                    <?php foreach ($byPlan as $r): ?>
                    <li>
                        <span class="bar-label"><?= e($r['name']) ?> <small class="muted">×<?= (int) $r['cnt'] ?></small></span>
                        <span class="bar-track"><span class="bar" data-w="<?= (int) round((float) $r['revenue'] / $maxPlan * 100) ?>"></span></span>
                        <span class="bar-val"><?= e(money($r['revenue'])) ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?><p class="muted">Нет данных за период.</p><?php endif; ?>
            </div>
            <div class="card">
                <h2 class="h3">По способу оплаты</h2>
                <?php if ($byMethod): ?>
                <table class="table table-compact">
                    <tbody>
                    <?php foreach ($byMethod as $r): ?>
                        <tr><td><?= e(pay_label((string) $r['payment_method'])) ?></td><td><?= (int) $r['cnt'] ?> шт.</td><td class="num"><?= e(money($r['revenue'])) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?><p class="muted">Нет данных за период.</p><?php endif; ?>
                <h2 class="h3 mt">Нагрузка тренеров (посещения)</h2>
                <?php if ($trainers): ?>
                <table class="table table-compact">
                    <tbody>
                    <?php foreach ($trainers as $r): ?>
                        <tr><td><?= e($r['full_name']) ?></td><td class="num"><?= (int) $r['cnt'] ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?><p class="muted">Нет данных за период.</p><?php endif; ?>
            </div>
        </div>

        <?php if ($byDay): ?>
        <div class="card">
            <h2 class="h3">Динамика по дням</h2>
            <ul class="bars">
                <?php foreach ($byDay as $r): ?>
                <li>
                    <span class="bar-label"><?= e(date_ru($r['d'])) ?></span>
                    <span class="bar-track"><span class="bar" data-w="<?= (int) round((float) $r['revenue'] / $maxDay * 100) ?>"></span></span>
                    <span class="bar-val"><?= e(money($r['revenue'])) ?></span>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <h2 class="h3">Реестр продаж абонементов</h2>
        <?php if ($register): ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>№ документа</th><th>Дата</th><th>Клиент</th><th>Тариф</th><th>Скидка</th><th>Оплачено</th><th>Оплата</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($register as $m): ?>
                    <tr>
                        <td><?= e($m['doc_number']) ?></td>
                        <td><?= e(datetime_ru($m['created_at'])) ?></td>
                        <td><?= e($m['client_name']) ?></td>
                        <td><?= e($m['plan_name']) ?></td>
                        <td><?= (int) $m['discount_percent'] ?>%</td>
                        <td><?= e(money($m['price_paid'])) ?></td>
                        <td><?= e(pay_label((string) $m['payment_method'])) ?></td>
                        <td><a href="<?= e(url('/receipt/' . (int) $m['id'])) ?>">Документ</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr><td colspan="5">Итого</td><td colspan="3"><strong><?= e(money($summary['revenue'])) ?></strong></td></tr></tfoot>
            </table>
        </div>
        <?php else: ?><div class="card empty"><p class="muted">За выбранный период продаж нет.</p></div><?php endif; ?>
    </div>
</section>
