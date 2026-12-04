<?php /** @var string $next */ ?>
<section class="auth-section">
    <div class="container">
        <form class="card form auth-card" method="post" action="<?= e(url('/login')) ?>" novalidate>
            <p class="eyebrow">Личный кабинет</p>
            <h1 class="h2">Вход</h1>
            <?= Csrf::field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <div class="field">
                <label for="l-email">E-mail</label>
                <input id="l-email" name="email" type="email" required maxlength="190" autocomplete="username" autofocus value="<?= old('email') ?>">
            </div>
            <div class="field">
                <label for="l-pass">Пароль</label>
                <input id="l-pass" name="password" type="password" required maxlength="128" autocomplete="current-password">
            </div>
            <div class="field">
                <label>Проверка</label>
                <?= Captcha::field() ?>
            </div>
            <button class="btn btn-primary btn-block" type="submit">Войти</button>
            <p class="muted center">Нет аккаунта? <a href="<?= e(url('/register')) ?>">Зарегистрироваться</a></p>
        </form>
    </div>
</section>
