<section class="page-head">
    <div class="container">
        <p class="eyebrow">Контакты</p>
        <h1>Свяжитесь с клубом</h1>
        <p class="lead">Задайте вопрос об абонементах или запишитесь на экскурсию — ответим в течение рабочего дня.</p>
    </div>
</section>
<section class="section">
    <div class="container two-col">
        <div class="card">
            <h2 class="h3">Как нас найти</h2>
            <dl class="info-list">
                <dt>Адрес</dt><dd><?= e(Config::get('app.address')) ?></dd>
                <dt>Телефон</dt><dd><a href="tel:<?= e(preg_replace('/[^+\d]/', '', (string) Config::get('app.phone'))) ?>"><?= e(Config::get('app.phone')) ?></a></dd>
                <dt>E-mail</dt><dd><a href="mailto:<?= e(Config::get('app.email')) ?>"><?= e(Config::get('app.email')) ?></a></dd>
                <dt>Режим работы</dt><dd><?= e(Config::get('app.hours')) ?></dd>
            </dl>
        </div>
        <form class="card form" method="post" action="<?= e(url('/contacts')) ?>" novalidate>
            <h2 class="h3">Написать нам</h2>
            <?= Csrf::field() ?>
            <?= Security::honeypotField() ?>
            <div class="field">
                <label for="c-name">Имя</label>
                <input id="c-name" name="name" type="text" required maxlength="120" autocomplete="name" value="<?= old('name', Auth::user()['full_name'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="c-email">E-mail</label>
                <input id="c-email" name="email" type="email" required maxlength="190" autocomplete="email" value="<?= old('email', Auth::user()['email'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="c-body">Сообщение</label>
                <textarea id="c-body" name="body" rows="5" required minlength="10" maxlength="2000"><?= old('body') ?></textarea>
            </div>
            <div class="field">
                <label>Проверка</label>
                <?= Captcha::field() ?>
            </div>
            <button class="btn btn-primary" type="submit">Отправить</button>
        </form>
    </div>
</section>
