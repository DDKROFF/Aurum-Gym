<?php /** @var array $plans */ ?>
<section class="page-head">
    <div class="container">
        <p class="eyebrow">Абонементы</p>
        <h1>Тарифы и абонементы тренажёрного зала</h1>
        <p class="lead">Прозрачные цены без скрытых платежей. Каждый абонемент оформляется официально — с квитанцией-договором в личном кабинете.</p>
    </div>
</section>
<section class="section">
    <div class="container">
<?php if ($plans): ?>
        <div class="grid grid-3 reveal-group">
<?php foreach ($plans as $i => $plan): ?>
            <?php View::partial('plan_card', ['plan' => $plan, 'featured' => $i === 2]); ?>
<?php endforeach; ?>
        </div>
<?php else: ?>
        <p class="muted center">Тарифы пока не опубликованы.</p>
<?php endif; ?>
        <div class="note-box">
            <h2>Условия</h2>
            <ul>
                <li>Абонемент активируется с даты начала, указанной при оформлении.</li>
                <li>Посещение фиксирует тренер; повторная отметка возможна не ранее чем через 10 минут.</li>
                <li>Скидки до 50% оформляет администратор клуба.</li>
                <li>Оплата: наличными, картой или переводом.</li>
            </ul>
        </div>
    </div>
</section>
