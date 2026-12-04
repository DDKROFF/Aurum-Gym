<?php
/** @var array $stats @var array $plans @var array $trainers */
$featuredIndex = count($plans) > 2 ? 2 : 0;
?>
<section class="hero aurum-hero" aria-labelledby="hero-title">
    <div class="hero-media" aria-hidden="true"></div>
    <div class="container hero-inner aurum-hero-inner">
        <div class="hero-copy aurum-hero-copy">
            <p class="eyebrow"><span class="eyebrow-mark"></span> AURUM / PREMIUM FITNESS CLUB</p>
            <h1 id="hero-title">БАНКУ<br><span class="accent">КАЧАЙ!</span></h1>
            <p class="lead">Пространство для тех, кто выбирает дисциплину, качество и результат. Тренируйся с профессионалами и следи за своим прогрессом в личном кабинете AURUM.</p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="<?= e(url('/register')) ?>">НАЧАТЬ СЕЙЧАС <span class="btn-arrow" aria-hidden="true">↗</span></a>
                <a class="btn btn-ghost" href="<?= e(url('/tariffs')) ?>">АБОНЕМЕНТЫ</a>
            </div>
        </div>
    </div>
    <div class="hero-bottom-line" aria-hidden="true"><span>ГРИФОМ УШИ НЕ ЧИСТИТЬ!</span><span>БЛИНЫ БЕЗ СГУЩЕНКИ НЕ ЕСТЬ</span></div>
</section>

<section class="stats-strip" aria-label="Клуб в цифрах">
    <div class="container stats-grid">
        <div class="stat"><strong data-count="<?= (int) $stats['clients'] ?>"><?= (int) $stats['clients'] ?></strong><span>клиентов клуба</span></div>
        <div class="stat"><strong data-count="<?= (int) $stats['active'] ?>"><?= (int) $stats['active'] ?></strong><span>активных абонементов</span></div>
        <div class="stat"><strong data-count="<?= (int) $stats['trainers'] ?>"><?= (int) $stats['trainers'] ?></strong><span>персональных тренеров</span></div>
        <div class="stat"><strong data-count="<?= (int) $stats['visits'] ?>"><?= (int) $stats['visits'] ?></strong><span>тренировок проведено</span></div>
    </div>
</section>

<section class="section" aria-labelledby="why-title">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Преимущества</p>
            <h2 id="why-title">Всё, что нужно для результата</h2>
        </div>
        <div class="grid grid-4 reveal-group">
            <article class="card feature reveal"><span class="feature-num">01</span><h3>Зона свободных весов</h3><p class="muted">Профессиональное оборудование премиум-класса, платформы и стойки для силовых тренировок.</p></article>
            <article class="card feature reveal"><span class="feature-num">02</span><h3>Персональные тренеры</h3><p class="muted">Индивидуальные программы, контроль техники и честная обратная связь после каждого занятия.</p></article>
            <article class="card feature reveal"><span class="feature-num">03</span><h3>Прозрачный учёт</h3><p class="muted">Остаток посещений, срок действия и история визитов — в вашем личном кабинете в любой момент.</p></article>
            <article class="card feature reveal"><span class="feature-num">04</span><h3>Комфорт и приватность</h3><p class="muted">Просторные раздевалки, сауна, шкафчики и спокойная атмосфера без суеты.</p></article>
        </div>
    </div>
</section>

<section class="section section-alt" aria-labelledby="plans-title">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Абонементы</p>
            <h2 id="plans-title">Выберите свой формат</h2>
            <p class="muted">Актуальные тарифы загружаются из системы учёта клуба.</p>
        </div>
<?php if ($plans): ?>
        <div class="grid grid-3 reveal-group">
<?php foreach (array_slice($plans, 0, 3) as $i => $plan): ?>
            <?php View::partial('plan_card', ['plan' => $plan, 'featured' => $i === min($featuredIndex, 1)]); ?>
<?php endforeach; ?>
        </div>
        <p class="center"><a class="btn btn-ghost" href="<?= e(url('/tariffs')) ?>">Все тарифы</a></p>
<?php else: ?>
        <p class="muted center">Тарифы скоро появятся.</p>
<?php endif; ?>
    </div>
</section>

<?php if ($trainers): ?>
<section class="section" aria-labelledby="tr-title">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Команда</p>
            <h2 id="tr-title">Тренеры, которым доверяют</h2>
        </div>
        <div class="grid grid-3">
<?php foreach ($trainers as $t): ?>
            <article class="card trainer-card">
                <?= avatar($t, 'avatar-lg') ?>
                <h3><?= e($t['full_name']) ?></h3>
                <p class="accent small"><?= e($t['specialization'] ?? 'Персональный тренер') ?></p>
                <p class="muted"><?= e($t['bio'] ?? '') ?></p>
            </article>
<?php endforeach; ?>
        </div>
        <p class="center"><a class="btn btn-ghost" href="<?= e(url('/trainers')) ?>">Вся команда</a></p>
    </div>
</section>
<?php endif; ?>

<section class="section section-alt" aria-labelledby="steps-title">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Как это работает</p>
            <h2 id="steps-title">Три шага к первой тренировке</h2>
        </div>
        <ol class="steps">
            <li><strong>Регистрация</strong><span class="muted">Создайте личный кабинет и загрузите фото — это займёт минуту.</span></li>
            <li><strong>Абонемент</strong><span class="muted">Администратор оформит абонемент и выдаст квитанцию-договор и креатин.</span></li>
            <li><strong>Тренировка</strong><span class="muted">Тренер отметит посещение — остаток вы увидите в кабинете сразу.</span></li>
        </ol>
    </div>
</section>

<section class="section" aria-labelledby="faq-title">
    <div class="container narrow">
        <div class="section-head">
            <p class="eyebrow">FAQ</p>
            <h2 id="faq-title">Частые вопросы</h2>
        </div>
        <details class="faq"><summary>Можно ли заморозить абонемент?</summary><p class="muted">Да, администратор может заморозить абонемент по заявлению клиента. Статус отображается в личном кабинете.</p></details>
        <details class="faq"><summary>Как узнать, сколько посещений осталось?</summary><p class="muted">В личном кабинете показан остаток посещений и дата окончания абонемента.</p></details>
        <details class="faq"><summary>Где хранятся мои документы и фото?</summary><p class="muted">Файлы хранятся в защищённом хранилище вне публичной части сайта и доступны только вам и сотрудникам клуба.</p></details>
        <details class="faq"><summary>Нужна ли медицинская справка?</summary><p class="muted">Рекомендуем загрузить справку в разделе «Документы» — тренер будет учитывать ограничения при составлении программы.</p></details>
                <details class="faq"><summary>Можно ли съесть новичка на массанаборе?</summary><p class="muted">Да, но в присутствии тренера без него запрещается.</p></details>
    </div>
</section>

<section class="cta">
    <div class="container cta-inner">
        <h2>Первый шаг — самый важный</h2>
        <p class="muted">Присоединяйтесь к AURUM GYM и тренируйтесь в атмосфере, где всё работает на результат.</p>
        <a class="btn btn-primary" href="<?= e(url('/register')) ?>">Создать личный кабинет</a>
    </div>
</section>
