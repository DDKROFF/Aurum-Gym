<?php /** @var array $trainers */ ?>
<section class="page-head">
    <div class="container">
        <p class="eyebrow">Команда</p>
        <h1>Персональные тренеры клуба</h1>
        <p class="lead">Профессионалы с подтверждённым опытом. Составят программу, проконтролируют технику и помогут не сойти с пути.</p>
    </div>
</section>
<section class="section">
    <div class="container">
<?php if ($trainers): ?>
        <div class="grid grid-3">
<?php foreach ($trainers as $t): ?>
            <article class="card trainer-card">
                <?= avatar($t, 'avatar-lg') ?>
                <h2 class="h3"><?= e($t['full_name']) ?></h2>
                <p class="accent small"><?= e($t['specialization'] ?? 'Персональный тренер') ?></p>
                <p class="muted"><?= e($t['bio'] ?? 'Помогает клиентам достигать целей безопасно и эффективно.') ?></p>
            </article>
<?php endforeach; ?>
        </div>
<?php else: ?>
        <p class="muted center">Информация о тренерах скоро появится.</p>
<?php endif; ?>
    </div>
</section>
