<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a class="logo" href="<?= e(url('/')) ?>" aria-label="На главную">
                <span class="logo-mark" aria-hidden="true">A</span>
                <span class="logo-text">AURUM<small>GYM CLUB</small></span>
            </a>
            <p class="muted footer-about"><?= e(Config::get('app.tagline')) ?>. Тренировки, абонементы и личный кабинет — в одном месте.</p>
        </div>
        <nav aria-label="Навигация в подвале">
            <h2 class="footer-title">Разделы</h2>
            <ul class="footer-list">
                <li><a href="<?= e(url('/tariffs')) ?>">Абонементы и цены</a></li>
                <li><a href="<?= e(url('/trainers')) ?>">Тренеры</a></li>
                <li><a href="<?= e(url('/contacts')) ?>">Контакты</a></li>
                <li><a href="<?= e(url('/login')) ?>">Личный кабинет</a></li>
            </ul>
        </nav>
        <address class="footer-contacts">
            <h2 class="footer-title">Контакты</h2>
            <p><?= e(Config::get('app.address')) ?></p>
            <p><a href="tel:<?= e(preg_replace('/[^+\d]/', '', (string) Config::get('app.phone'))) ?>"><?= e(Config::get('app.phone')) ?></a></p>
            <p><a href="mailto:<?= e(Config::get('app.email')) ?>"><?= e(Config::get('app.email')) ?></a></p>
            <p class="muted"><?= e(Config::get('app.hours')) ?></p>
        </address>
    </div>
</footer>
