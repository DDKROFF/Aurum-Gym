<?php
/** @var array $memberships @var ?array $current @var array $visits @var int $visitsTotal @var int $visits30 */
$u = Auth::user() ?? [];
$daysLeft = 0;
$pct = 0;
if ($current) {
    $start = new DateTimeImmutable($current['start_date']);
    $end = new DateTimeImmutable($current['end_date']);
    $today = new DateTimeImmutable('today');
    $total = max(1, (int) $start->diff($end)->days + 1);
    $daysLeft = $today > $end ? 0 : (int) $today->diff($end)->days + 1;
    $pct = (int) round(min(100, max(0, $daysLeft / $total * 100)));
}
?>
<section class="container panel">
    <?php View::partial('panel_nav'); ?>
    <div class="panel-main">
        <header class="panel-head">
            <div>
                <p class="eyebrow">Личный кабинет</p>
                <h1 class="h2">Здравствуйте, <?= e(explode(' ', (string) $u['full_name'])[0]) ?></h1>
            </div>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/profile')) ?>">Редактировать профиль</a>
        </header>

        <div class="grid grid-3 kpi-grid">
            <div class="card kpi"><span class="muted">Посещений всего</span><strong><?= (int) $visitsTotal ?></strong></div>
            <div class="card kpi"><span class="muted">За 30 дней</span><strong><?= (int) $visits30 ?></strong></div>
            <div class="card kpi"><span class="muted">Абонементов</span><strong><?= count($memberships) ?></strong></div>
        </div>

        <?php if ($current): ?>
        <div class="card current-card">
            <div class="current-top">
                <div>
                    <p class="eyebrow">Текущий абонемент</p>
                    <h2 class="h3"><?= e($current['plan_name']) ?></h2>
                    <p class="muted">№ <?= e($current['doc_number']) ?> · <?= e(date_ru($current['start_date'])) ?> — <?= e(date_ru($current['end_date'])) ?></p>
                </div>
                <span class="badge badge-<?= e($current['status_code']) ?>"><?= e($current['status_title']) ?></span>
            </div>
            <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $pct ?>" aria-label="Оставшийся срок">
                <span class="progress-bar" data-w="<?= $pct ?>"></span>
            </div>
            <div class="current-meta">
                <span>Осталось дней: <strong><?= $daysLeft ?></strong></span>
                <span>Посещения: <strong><?= $current['visits_total'] === null ? 'безлимит (' . (int) $current['visits_used'] . ' использовано)' : (int) $current['visits_used'] . ' из ' . (int) $current['visits_total'] ?></strong></span>
            </div>
        </div>
        <?php else: ?>
        <div class="card empty">
            <h2 class="h3">Нет активного абонемента</h2>
            <p class="muted">Обратитесь к администратору клуба для оформления абонемента или ознакомьтесь с <a href="<?= e(url('/tariffs')) ?>">тарифами</a>.</p>
        </div>
        <?php endif; ?>

        <h2 class="h3">История абонементов</h2>
        <?php if ($memberships): ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>№</th><th>Тариф</th><th>Период</th><th>Посещения</th><th>Оплачено</th><th>Статус</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($memberships as $m): ?>
                    <tr>
                        <td><?= e($m['doc_number']) ?></td>
                        <td><?= e($m['plan_name']) ?></td>
                        <td><?= e(date_ru($m['start_date'])) ?> — <?= e(date_ru($m['end_date'])) ?></td>
                        <td><?= (int) $m['visits_used'] ?><?= $m['visits_total'] !== null ? ' / ' . (int) $m['visits_total'] : '' ?></td>
                        <td><?= e(money($m['price_paid'])) ?></td>
                        <td><span class="badge badge-<?= e($m['status_code']) ?>"><?= e($m['status_title']) ?></span></td>
                        <td><a href="<?= e(url('/receipt/' . (int) $m['id'])) ?>">Квитанция</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="muted">Абонементов пока нет.</p>
        <?php endif; ?>

        <h2 class="h3">Последние посещения</h2>
        <?php if ($visits): ?>
        <ul class="timeline">
            <?php foreach ($visits as $v): ?>
            <li>
                <time datetime="<?= e($v['visited_at']) ?>"><?= e(datetime_ru($v['visited_at'])) ?></time>
                <span><?= e($v['plan_name']) ?><?php if ($v['trainer_name']): ?> · тренер <?= e($v['trainer_name']) ?><?php endif; ?></span>
                <?php if ($v['comment']): ?><p class="comment"><?= nl2br(e($v['comment'])) ?></p><?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <p class="muted">Посещений пока не было.</p>
        <?php endif; ?>
    </div>
</section>
