<?php /** @var array $visits @var array $p @var string $date @var string $q */ ?>
<section class="container panel">
    <?php View::partial('panel_nav'); ?>
    <div class="panel-main">
        <header class="panel-head">
            <div>
                <p class="eyebrow">Тренерская</p>
                <h1 class="h2">Журнал посещений</h1>
            </div>
        </header>

        <form class="filters card" method="get" action="<?= e(url('/trainer/visits')) ?>">
            <div class="field">
                <label for="f-date">Дата</label>
                <input id="f-date" name="date" type="date" value="<?= e($date) ?>">
            </div>
            <div class="field">
                <label for="f-q">Клиент</label>
                <input id="f-q" name="q" type="search" maxlength="60" placeholder="ФИО" value="<?= e($q) ?>">
            </div>
            <button class="btn btn-primary btn-sm" type="submit">Применить</button>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/trainer/visits')) ?>">Сбросить</a>
        </form>

        <?php if ($visits): ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Дата и время</th><th>Клиент</th><th>Абонемент</th><th>Тренер</th><th>Комментарий</th></tr></thead>
                <tbody>
                <?php foreach ($visits as $v): ?>
                    <tr>
                        <td><?= e(datetime_ru($v['visited_at'])) ?></td>
                        <td><a href="<?= e(url('/trainer/clients/' . (int) $v['client_id'])) ?>"><?= e($v['client_name']) ?></a></td>
                        <td><?= e($v['plan_name']) ?></td>
                        <td><?= e($v['trainer_name'] ?? '—') ?></td>
                        <td><?= nl2br(e($v['comment'] ?? '—')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php View::partial('pagination', ['p' => $p, 'base' => url('/trainer/visits'), 'query' => ['date' => $date, 'q' => $q]]); ?>
        <?php else: ?>
        <div class="card empty"><p class="muted">Записей не найдено.</p></div>
        <?php endif; ?>
    </div>
</section>
