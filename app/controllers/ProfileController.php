<?php
declare(strict_types=1);

final class ProfileController
{
    public function show(): void
    {
        View::render('pages/profile', ['u' => Auth::user()], ['title' => 'Мой профиль', 'noindex' => true]);
    }

    public function update(): void
    {
        $u = Auth::user() ?? [];
        $d = [
            'full_name'         => post('full_name'),
            'phone'             => post('phone'),
            'birth_date'        => post('birth_date'),
            'emergency_contact' => post('emergency_contact'),
            'goal'              => post('goal'),
            'specialization'    => post('specialization'),
            'bio'               => post('bio'),
        ];
        $errors = [];
        if (!Validator::name($d['full_name'])) {
            $errors[] = 'Укажите ФИО (буквы, пробелы, дефис).';
        }
        if ($d['phone'] !== '' && !Validator::phone($d['phone'])) {
            $errors[] = 'Телефон указан в неверном формате.';
        }
        if ($d['birth_date'] !== '') {
            if (!Validator::date($d['birth_date']) || $d['birth_date'] > date('Y-m-d') || $d['birth_date'] < '1920-01-01') {
                $errors[] = 'Дата рождения указана неверно.';
            }
        }
        if (!Validator::len($d['emergency_contact'], 150) || !Validator::len($d['goal'], 255) || !Validator::len($d['specialization'], 120) || !Validator::len($d['bio'], 600)) {
            $errors[] = 'Одно из полей превышает допустимую длину.';
        }
        if ($errors) {
            remember_old($d);
            foreach ($errors as $m) {
                flash('error', $m);
            }
            redirect('/profile');
        }
        // Клиент не может менять «специализацию» и «о себе» (поля тренерского профиля)
        if (Auth::role() === 'client') {
            $d['specialization'] = (string) ($u['specialization'] ?? '');
            $d['bio'] = (string) ($u['bio'] ?? '');
        }
        $nul = static fn (string $v): ?string => $v === '' ? null : $v;
        UserModel::updateProfile(Auth::id(), [
            'full_name'         => $d['full_name'],
            'phone'             => $nul($d['phone']),
            'birth_date'        => $nul($d['birth_date']),
            'emergency_contact' => $nul($d['emergency_contact']),
            'goal'              => $nul($d['goal']),
            'specialization'    => $nul($d['specialization']),
            'bio'               => $nul($d['bio']),
        ]);
        Audit::log('profile_update');
        flash('success', 'Данные профиля сохранены.');
        redirect('/profile');
    }

    public function password(): void
    {
        $u = Auth::user() ?? [];
        $current = (string) ($_POST['password'] ?? '');
        $new = (string) ($_POST['password_new'] ?? '');
        $new2 = (string) ($_POST['password2'] ?? '');
        $key = (string) Auth::id();

        if (RateLimiter::tooMany('pwchange', $key, 5, 3600)) {
            flash('error', 'Слишком много попыток смены пароля. Попробуйте позже.');
            redirect('/profile');
        }
        if (!password_verify($current, (string) $u['password_hash'])) {
            RateLimiter::hit('pwchange', $key);
            flash('error', 'Текущий пароль указан неверно.');
            redirect('/profile');
        }
        if (($pe = Validator::password($new)) !== null) {
            flash('error', $pe);
            redirect('/profile');
        }
        if ($new !== $new2) {
            flash('error', 'Новые пароли не совпадают.');
            redirect('/profile');
        }
        UserModel::updatePassword(Auth::id(), Security::hash($new));
        session_regenerate_id(true);
        Audit::log('password_change');
        flash('success', 'Пароль изменён.');
        redirect('/profile');
    }

    public function photo(): void
    {
        $u = Auth::user() ?? [];
        $res = FileStorage::store($_FILES['photo'] ?? null, 'photo', Auth::id());
        if ($res['error'] !== null) {
            flash('error', $res['error']);
            redirect('/profile');
        }
        $old = $u['photo_file_id'] ?? null;
        UserModel::setPhoto(Auth::id(), $res['id']);
        if ($old) {
            FileStorage::delete((int) $old);
        }
        Audit::log('photo_upload');
        flash('success', 'Фотография обновлена.');
        redirect('/profile');
    }

    public function photoDelete(): void
    {
        $u = Auth::user() ?? [];
        if (!empty($u['photo_file_id'])) {
            UserModel::setPhoto(Auth::id(), null);
            FileStorage::delete((int) $u['photo_file_id']);
            flash('success', 'Фотография удалена.');
        }
        redirect('/profile');
    }
}
