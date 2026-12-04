<?php
$user = Auth::user();
$path = current_path();
$cur = static fn (string $p): string => $path === $p ? ' aria-current="page"' : '';
?>
<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="<?= e(url('/')) ?>" aria-label="<?= e(Config::get('app.name')) ?> — на главную">
            <span class="logo-mark" aria-hidden="true">A</span>
            <span class="logo-text">AURUM<small>GYM CLUB</small></span>
        </a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" data-nav-toggle>
            <span class="sr-only">Меню</span><span class="burger" aria-hidden="true"></span>
        </button>
        <nav id="site-nav" class="site-nav" aria-label="Основная навигация">
            <ul class="nav-list">
                <li><a href="<?= e(url('/')) ?>"<?= $cur('/') ?>>Главная</a></li>
                <li><a href="<?= e(url('/tariffs')) ?>"<?= $cur('/tariffs') ?>>Абонементы</a></li>
                <li><a href="<?= e(url('/trainers')) ?>"<?= $cur('/trainers') ?>>Тренеры</a></li>
                <li><a href="<?= e(url('/contacts')) ?>"<?= $cur('/contacts') ?>>Контакты</a></li>
            </ul>
            <div class="nav-actions">
<?php if ($user): ?>
                <a class="btn btn-ghost btn-sm" href="<?= e(url(home_for_role($user['role']))) ?>"><?= e(role_label($user['role'])) ?> · кабинет</a>
                <form method="post" action="<?= e(url('/logout')) ?>" class="inline-form">
                    <?= Csrf::field() ?>
                    <button class="btn btn-sm btn-link" type="submit">Выйти</button>
                </form>
<?php else: ?>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('/login')) ?>">Войти</a>
                <a class="btn btn-primary btn-sm" href="<?= e(url('/register')) ?>">Стать клиентом</a>
<?php endif; ?>
            </div>
        </nav>
    </div>
</header>
