<?php
/** @var array $plan @var bool $featured */
$days = (int) $plan['duration_days'];
?>
<article class="card plan-card<?= !empty($featured) ? ' plan-featured' : '' ?>">
    <?php if (!empty($featured)): ?><span class="ribbon">Выбор клиентов</span><?php endif; ?>
    <h3><?= e($plan['name']) ?></h3>
    <p class="plan-price"><?= e(money($plan['price'])) ?></p>
    <ul class="plan-feats">
        <li><?= $days ?> <?= e(plural($days, 'день', 'дня', 'дней')) ?> действия</li>
        <li><?= $plan['visits_limit'] === null ? 'Безлимитные посещения' : (int) $plan['visits_limit'] . ' ' . e(plural((int) $plan['visits_limit'], 'посещение', 'посещения', 'посещений')) ?></li>
        <li>Раздевалки, душевые, Wi-Fi</li>
        <li>Личный кабинет и история посещений</li>
    </ul>
<?php if (!empty($plan['description'])): ?><p class="muted"><?= e($plan['description']) ?></p><?php endif; ?>
    <a class="btn <?= !empty($featured) ? 'btn-primary' : 'btn-ghost' ?> btn-block" href="<?= e(url('/register')) ?>">Оформить</a>
</article>
