<?php /** @var int $code @var string $message */ ?>
<section class="error-page">
    <div class="container center">
        <p class="error-code"><?= (int) $code ?></p>
        <h1 class="h2"><?= e($message) ?></h1>
        <p class="muted">Вернитесь на главную или перейдите в нужный раздел через меню.</p>
        <p><a class="btn btn-primary" href="<?= e(url('/')) ?>">На главную</a></p>
    </div>
</section>
