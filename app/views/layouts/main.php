<?php
/** @var string $content */
/** @var array $seo */
$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($seo['title']) ?></title>
    <meta name="description" content="<?= e($seo['description']) ?>">
    <link rel="canonical" href="<?= e($seo['canonical']) ?>">
    <meta name="robots" content="<?= $seo['noindex'] ? 'noindex, nofollow' : 'index, follow, max-image-preview:large' ?>">
    <meta name="theme-color" content="#0b0b0b">
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <meta name="app-base-path" content="<?= e(url('/')) ?>">
    <meta property="og:site_name" content="<?= e(Config::get('app.name')) ?>">
    <meta property="og:type" content="<?= e($seo['type']) ?>">
    <meta property="og:locale" content="ru_RU">
    <meta property="og:title" content="<?= e($seo['title']) ?>">
    <meta property="og:description" content="<?= e($seo['description']) ?>">
    <meta property="og:url" content="<?= e($seo['canonical']) ?>">
    <meta property="og:image" content="<?= e($seo['image']) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" type="image/svg+xml" href="<?= e(url('/assets/img/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
<?php if (!empty($seo['schema'])): ?>
    <script type="application/ld+json"><?= json_encode($seo['schema'], $jsonFlags) ?></script>
<?php endif; ?>
</head>
<body>
<a class="skip-link" href="#main">Перейти к содержимому</a>
<?php View::partial('header'); ?>
<main id="main">
<?php View::partial('flash'); ?>
<?= $content ?>
</main>
<?php View::partial('footer'); ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
