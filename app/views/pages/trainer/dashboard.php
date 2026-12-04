<?php /** @var int $today @var int $mine @var array $recent @var array $expiring */ ?>
<section class="container panel">
    <?php View::partial('panel_nav'); ?>
    <div class="panel-main">
        <header class="panel-head">
            <div>
                <p class="eyebrow">Тренерская</p>
                <h1 class="h2">Рабочий стол</h1>
            </div>
        </header>

        <div class="grid grid-3 kpi-grid">
            <div class="card kpi"><span class="muted">Посещений сегодня</span><strong><?= (int) $today ?></strong></div>
            <div class="card kpi"><span class="muted">Отмечено мной</span><strong><?= (int) $mine ?></strong></div>
            <div class="card kpi"><span class="muted">Скоро истекают</span><strong><?= count($expiring) ?></strong></div>
        </div>

        <div class="card">
            <h2 class="h3">Найти клиента</h2>
            <div class="field">
                <label for="client-search" class="sr-only">Поиск клиента</label>
                <input id="client-search" type="search" placeholder="Введите ФИО, телефон или e-mail (от 2 символов)" autocomplete="off" data-client-search>
            </div>
            <ul class="search-results" data-search-results aria-live="polite"></ul>
        </div>

        <div class="two-col">
            <div>
                <h2 class="h3">Последние посещения</h2>
                <?php if ($recent): ?>
                <ul class="timeline">
                    <?php foreach ($recent as $v): ?>
                    <li>
                        <time datetime="<?= e($v['visited_at']) ?>"><?= e(datetime_ru($v['visited_at'])) ?></time>
                        <span><a href="<?= e(url('/trainer/clients/' . (int) $v['client_id'])) ?>"><?= e($v['client_name']) ?></a> · <?= e($v['plan_name']) ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?><p class="muted">Посещений пока нет.</p><?php endif; ?>
            </div>
            <div>
                <h2 class="h3">Абонементы на исходе (7 дней)</h2>
                <?php if ($expiring): ?>
                <ul class="timeline">
                    <?php foreach ($expiring as $m): ?>
                    <li>
                        <time>до <?= e(date_ru($m['end_date'])) ?></time>
                        <span><a href="<?= e(url('/trainer/clients/' . (int) $m['client_id'])) ?>"><?= e($m['client_name']) ?></a> · <?= e($m['plan_name']) ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?><p class="muted">Нет абонементов, истекающих в ближайшую неделю.</p><?php endif; ?>
            </div>
        </div>
    </div>
</section>
