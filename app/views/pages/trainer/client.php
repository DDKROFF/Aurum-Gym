<?php /** @var array $c @var array $memberships @var array $visits @var array $docs */ ?>
<section class="container panel">
    <?php View::partial('panel_nav'); ?>
    <div class="panel-main">
        <header class="panel-head">
            <div class="client-head">
                <?= avatar($c, 'avatar-lg') ?>
                <div>
                    <p class="eyebrow">Карточка клиента</p>
                    <h1 class="h2"><?= e($c['full_name']) ?></h1>
                    <p class="muted"><?= e($c['email']) ?><?php if ($c['phone']): ?> · <?= e($c['phone']) ?><?php endif; ?></p>
                </div>
            </div>
            <?php if (Auth::is('admin')): ?><a class="btn btn-primary btn-sm" href="<?= e(url('/admin/memberships/new?client_id=' . (int) $c['id'])) ?>">Оформить абонемент</a><?php endif; ?>
        </header>

        <div class="grid grid-3 kpi-grid">
            <div class="card kpi"><span class="muted">Дата рождения</span><strong class="kpi-sm"><?= e(date_ru($c['birth_date'])) ?></strong></div>
            <div class="card kpi"><span class="muted">Цель</span><strong class="kpi-sm"><?= e($c['goal'] ?: '—') ?></strong></div>
            <div class="card kpi"><span class="muted">Экстренный контакт</span><strong class="kpi-sm"><?= e($c['emergency_contact'] ?: '—') ?></strong></div>
        </div>

        <h2 class="h3">Абонементы и отметка посещения</h2>
        <?php if ($memberships): ?>
        <div class="stack">
            <?php foreach ($memberships as $m): ?>
            <div class="card membership-row">
                <div>
                    <strong><?= e($m['plan_name']) ?></strong>
                    <span class="badge badge-<?= e($m['status_code']) ?>"><?= e($m['status_title']) ?></span>
                    <p class="muted">№ <?= e($m['doc_number']) ?> · <?= e(date_ru($m['start_date'])) ?> — <?= e(date_ru($m['end_date'])) ?> ·
                        посещения: <?= (int) $m['visits_used'] ?><?= $m['visits_total'] !== null ? ' из ' . (int) $m['visits_total'] : ' (безлимит)' ?></p>
                </div>
                <?php if ($m['status_code'] === 'active'): ?>
                <form class="checkin-form" method="post" action="<?= e(url('/trainer/checkin')) ?>">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="membership_id" value="<?= (int) $m['id'] ?>">
                    <label class="sr-only" for="cm-<?= (int) $m['id'] ?>">Комментарий к тренировке</label>
                    <input id="cm-<?= (int) $m['id'] ?>" name="comment" type="text" maxlength="500" placeholder="Комментарий (необязательно)">
                    <button class="btn btn-primary btn-sm" type="submit">Отметить посещение</button>
                </form>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="card empty"><p class="muted">У клиента пока нет абонементов.</p></div>
        <?php endif; ?>

        <h2 class="h3">История посещений</h2>
        <?php if ($visits): ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Дата</th><th>Абонемент</th><th>Тренер</th><th>Комментарий</th></tr></thead>
                <tbody>
                <?php foreach ($visits as $v):
                    $canEdit = Auth::is('admin') || (int) $v['trainer_id'] === Auth::id();
                ?>
                    <tr>
                        <td><?= e(datetime_ru($v['visited_at'])) ?></td>
                        <td><?= e($v['plan_name']) ?></td>
                        <td><?= e($v['trainer_name'] ?? '—') ?></td>
                        <td>
                            <?php if ($canEdit): ?>
                            <form class="inline-edit" method="post" action="<?= e(url('/trainer/visits/' . (int) $v['id'] . '/comment')) ?>">
                                <?= Csrf::field() ?>
                                <label class="sr-only" for="vc-<?= (int) $v['id'] ?>">Комментарий</label>
                                <input id="vc-<?= (int) $v['id'] ?>" name="comment" type="text" maxlength="500" value="<?= e($v['comment'] ?? '') ?>" placeholder="—">
                                <button class="btn btn-link" type="submit">Сохранить</button>
                            </form>
                            <?php else: ?>
                                <?= nl2br(e($v['comment'] ?? '—')) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?><p class="muted">Посещений пока не было.</p><?php endif; ?>

        <h2 class="h3">Документы клиента</h2>
        <?php if ($docs): ?>
        <ul class="timeline">
            <?php foreach ($docs as $d): ?>
            <li>
                <time><?= e(datetime_ru($d['created_at'])) ?></time>
                <span><a href="<?= e(url('/file/doc/' . (int) $d['id'])) ?>"><?= e($d['title'] ?: $d['original_name']) ?></a> · <?= e($d['original_name']) ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php else: ?><p class="muted">Документы не загружены.</p><?php endif; ?>
    </div>
</section>
