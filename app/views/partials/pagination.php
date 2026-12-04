<?php
/** @var array $p {page,pages} @var string $base @var array $query */
$query = $query ?? [];
if ($p['pages'] > 1):
    $link = static function (int $page) use ($base, $query): string {
        $q = array_filter($query, static fn ($v) => $v !== '' && $v !== null);
        $q['page'] = $page;
        return $base . '?' . http_build_query($q);
    };
?>
<nav class="pagination" aria-label="Страницы">
<?php if ($p['page'] > 1): ?><a class="btn btn-ghost btn-sm" href="<?= e($link($p['page'] - 1)) ?>" rel="prev">← Назад</a><?php endif; ?>
    <span class="muted">Страница <?= (int) $p['page'] ?> из <?= (int) $p['pages'] ?></span>
<?php if ($p['page'] < $p['pages']): ?><a class="btn btn-ghost btn-sm" href="<?= e($link($p['page'] + 1)) ?>" rel="next">Вперёд →</a><?php endif; ?>
</nav>
<?php endif; ?>
