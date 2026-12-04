<?php
/** @var array $u */
$isClient = $u['role'] === 'client';
?>
<section class="container panel">
    <?php View::partial('panel_nav'); ?>
    <div class="panel-main">
        <header class="panel-head">
            <div>
                <p class="eyebrow"><?= e(role_label($u['role'])) ?></p>
                <h1 class="h2">Мой профиль</h1>
            </div>
        </header>

        <div class="two-col two-col-profile">
            <div class="card photo-card">
                <h2 class="h3">Фотография</h2>
                <div class="photo-preview"><?= avatar($u, 'avatar-xl') ?></div>
                <form method="post" action="<?= e(url('/profile/photo')) ?>" enctype="multipart/form-data" class="form">
                    <?= Csrf::field() ?>
                    <div class="field">
                        <label for="p-photo">Загрузить фото</label>
                        <input id="p-photo" name="photo" type="file" required accept="image/jpeg,image/png,image/webp">
                        <p class="hint">JPG, PNG или WebP до 3 МБ. Фото автоматически сжимается, метаданные удаляются.</p>
                    </div>
                    <button class="btn btn-primary btn-sm" type="submit">Сохранить фото</button>
                </form>
                <?php if (!empty($u['photo_file_id'])): ?>
                <form method="post" action="<?= e(url('/profile/photo/delete')) ?>" data-confirm="Удалить фотографию?">
                    <?= Csrf::field() ?>
                    <button class="btn btn-link btn-danger-text" type="submit">Удалить фото</button>
                </form>
                <?php endif; ?>
            </div>

            <form class="card form" method="post" action="<?= e(url('/profile')) ?>" novalidate>
                <h2 class="h3">Личные данные</h2>
                <?= Csrf::field() ?>
                <div class="field">
                    <label for="p-name">ФИО</label>
                    <input id="p-name" name="full_name" type="text" required maxlength="120" value="<?= old('full_name', $u['full_name']) ?>">
                </div>
                <div class="field">
                    <label for="p-email">E-mail <span class="muted">(изменить может администратор)</span></label>
                    <input id="p-email" type="email" value="<?= e($u['email']) ?>" disabled>
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="p-phone">Телефон</label>
                        <input id="p-phone" name="phone" type="tel" maxlength="32" value="<?= old('phone', $u['phone'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="p-birth">Дата рождения</label>
                        <input id="p-birth" name="birth_date" type="date" max="<?= date('Y-m-d') ?>" value="<?= old('birth_date', $u['birth_date'] ?? '') ?>">
                    </div>
                </div>
                <div class="field">
                    <label for="p-emerg">Контакт для экстренной связи</label>
                    <input id="p-emerg" name="emergency_contact" type="text" maxlength="150" placeholder="Имя и телефон близкого человека" value="<?= old('emergency_contact', $u['emergency_contact'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="p-goal">Цель тренировок</label>
                    <input id="p-goal" name="goal" type="text" maxlength="255" placeholder="Например: набор массы, снижение веса" value="<?= old('goal', $u['goal'] ?? '') ?>">
                </div>
                <?php if (!$isClient): ?>
                <div class="field">
                    <label for="p-spec">Специализация</label>
                    <input id="p-spec" name="specialization" type="text" maxlength="120" value="<?= old('specialization', $u['specialization'] ?? '') ?>">
                </div>
                <div class="field">
                    <label for="p-bio">О себе (отображается на странице «Тренеры»)</label>
                    <textarea id="p-bio" name="bio" rows="4" maxlength="600"><?= old('bio', $u['bio'] ?? '') ?></textarea>
                </div>
                <?php endif; ?>
                <button class="btn btn-primary" type="submit">Сохранить изменения</button>
            </form>
        </div>

        <form class="card form" method="post" action="<?= e(url('/profile/password')) ?>" autocomplete="off">
            <h2 class="h3">Смена пароля</h2>
            <?= Csrf::field() ?>
            <div class="field-row field-row-3">
                <div class="field">
                    <label for="pw-cur">Текущий пароль</label>
                    <input id="pw-cur" name="password" type="password" required maxlength="128" autocomplete="current-password">
                </div>
                <div class="field">
                    <label for="pw-new">Новый пароль</label>
                    <input id="pw-new" name="password_new" type="password" required minlength="10" maxlength="128" autocomplete="new-password">
                </div>
                <div class="field">
                    <label for="pw-new2">Повтор</label>
                    <input id="pw-new2" name="password2" type="password" required minlength="10" maxlength="128" autocomplete="new-password">
                </div>
            </div>
            <button class="btn btn-ghost" type="submit">Изменить пароль</button>
        </form>
    </div>
</section>
