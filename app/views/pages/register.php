<section class="auth-section">
    <div class="container">
        <form class="card form auth-card" method="post" action="<?= e(url('/register')) ?>" novalidate>
            <p class="eyebrow">Новый клиент</p>
            <h1 class="h2">Регистрация</h1>
            <?= Csrf::field() ?>
            <?= Security::honeypotField() ?>
            <div class="field">
                <label for="r-name">ФИО</label>
                <input id="r-name" name="full_name" type="text" required maxlength="120" autocomplete="name" value="<?= old('full_name') ?>">
            </div>
            <div class="field">
                <label for="r-email">E-mail</label>
                <input id="r-email" name="email" type="email" required maxlength="190" autocomplete="email" value="<?= old('email') ?>">
            </div>
            <div class="field">
                <label for="r-phone">Телефон <span class="muted">(необязательно)</span></label>
                <input id="r-phone" name="phone" type="tel" maxlength="32" autocomplete="tel" value="<?= old('phone') ?>">
            </div>
            <div class="field-row">
                <div class="field">
                    <label for="r-pass">Пароль</label>
                    <input id="r-pass" name="password" type="password" required minlength="10" maxlength="128" autocomplete="new-password">
                </div>
                <div class="field">
                    <label for="r-pass2">Повтор пароля</label>
                    <input id="r-pass2" name="password2" type="password" required minlength="10" maxlength="128" autocomplete="new-password">
                </div>
            </div>
            <p class="hint">Не менее 10 символов, буквы и цифры.</p>
            <div class="field">
                <label>Проверка</label>
                <?= Captcha::field() ?>
            </div>
            <label class="check">
                <input type="checkbox" name="consent" value="1" required>
                <span>Согласен на обработку персональных данных</span>
            </label>
            <button class="btn btn-primary btn-block" type="submit">Создать аккаунт</button>
            <p class="muted center">Уже есть аккаунт? <a href="<?= e(url('/login')) ?>">Войти</a></p>
        </form>
    </div>
</section>
