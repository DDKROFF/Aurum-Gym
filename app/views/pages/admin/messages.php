<?php /** @var array $items @var array $p */ ?>
<section class="container panel">
    <?php View::partial('panel_nav'); ?>
    <div class="panel-main">
        <header class="panel-head">
            <div>
                <p class="eyebrow">Администрирование</p>
                <h1 class="h2">Сообщения с сайта</h1>
            </div>
        </header>

        <?php if ($items): ?>
        <div class="stack">
            <?php foreach ($items as $m): ?>
            <article class="card message<?= (int) $m['is_read'] === 0 ? ' message-unread' : '' ?>">
                <header>
                    <strong><?= e($m['name']) ?></strong>
                    <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a>
                    <time class="muted" datetime="<?= e($m['created_at']) ?>"><?= e(datetime_ru($m['created_at'])) ?></time>
                    <?php if ((int) $m['is_read'] === 0): ?><span class="badge badge-pending">Новое</span><?php endif; ?>
                </header>
                <p><?= nl2br(e($m['body'])) ?></p>
                <div class="btn-row">
                    <?php if ((int) $m['is_read'] === 0): ?>
                    <form method="post" action="<?= e(url('/admin/messages/' . (int) $m['id'] . '/read')) ?>"><?= Csrf::field() ?><button class="btn btn-ghost btn-sm" type="submit">Прочитано</button></form>
                    <?php endif; ?>
                    <form method="post" action="<?= e(url('/admin/messages/' . (int) $m['id'] . '/delete')) ?>" data-confirm="Удалить сообщение?"><?= Csrf::field() ?><button class="btn btn-link btn-danger-text" type="submit">Удалить</button></form>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php View::partial('pagination', ['p' => $p, 'base' => url('/admin/messages'), 'query' => []]); ?>
        <?php else: ?>
        <div class="card empty"><p class="muted">Сообщений пока нет.</p></div>
        <?php endif; ?>
    </div>
</section>
