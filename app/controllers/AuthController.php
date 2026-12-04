<?php
declare(strict_types=1);

final class AuthController
{
    public function captcha(): void
    {
        Captcha::output();
    }

    public function loginForm(): void
    {
        if (Auth::check()) {
            redirect(home_for_role(Auth::role()));
        }
        View::render('pages/login', ['next' => safe_path(query('next'))], ['title' => 'Вход в личный кабинет', 'noindex' => true]);
    }

    public function login(): void
    {
        $email = mb_strtolower(post('email'));
        $password = (string) ($_POST['password'] ?? '');
        $next = safe_path(post('next'));
        $ip = Security::ip();
        $back = '/login' . ($next !== '' ? '?next=' . rawurlencode($next) : '');

        if (RateLimiter::tooMany('login_ip', $ip, 30, 900) || RateLimiter::tooMany('login_acc', $ip . '|' . $email, 5, 900)) {
            flash('error', 'Слишком много попыток входа. Повторите через 15 минут.');
            redirect($back);
        }
        if (!Captcha::check(post('captcha'))) {
            RateLimiter::hit('login_ip', $ip);
            remember_old(['email' => $email]);
            flash('error', 'Неверный код с картинки.');
            redirect($back);
        }
        $user = Auth::attempt($email, $password);
        if ($user === null) {
            RateLimiter::hit('login_ip', $ip);
            RateLimiter::hit('login_acc', $ip . '|' . $email);
            Audit::log('login_failed', 'email=' . mb_substr($email, 0, 100));
            remember_old(['email' => $email]);
            flash('error', 'Неверный e-mail или пароль.');
            redirect($back);
        }
        Auth::login($user);
        Audit::log('login', '', (int) $user['id']);
        redirect($next !== '' ? $next : home_for_role($user['role']));
    }

    public function registerForm(): void
    {
        if (Auth::check()) {
            redirect(home_for_role(Auth::role()));
        }
        View::render('pages/register', [], [
            'title'       => 'Регистрация клиента',
            'description' => 'Создайте личный кабинет клиента AURUM GYM: абонементы, история посещений, документы.',
        ]);
    }

    public function register(): void
    {
        if (Security::honeypotTriggered()) {
            redirect('/register');
        }
        $ip = Security::ip();
        $d = ['full_name' => post('full_name'), 'email' => mb_strtolower(post('email')), 'phone' => post('phone')];
        $password = (string) ($_POST['password'] ?? '');
        $password2 = (string) ($_POST['password2'] ?? '');
        $errors = [];

        if (RateLimiter::tooMany('register', $ip, 5, 3600)) {
            flash('error', 'Слишком много регистраций с вашего адреса. Попробуйте позже.');
            redirect('/register');
        }
        if (!Captcha::check(post('captcha'))) {
            $errors[] = 'Неверный код с картинки.';
        }
        if (!Validator::name($d['full_name'])) {
            $errors[] = 'Укажите ФИО (буквы, пробелы, дефис).';
        }
        if (!Validator::email($d['email'])) {
            $errors[] = 'Укажите корректный e-mail.';
        }
        if ($d['phone'] !== '' && !Validator::phone($d['phone'])) {
            $errors[] = 'Телефон указан в неверном формате.';
        }
        if (($pe = Validator::password($password)) !== null) {
            $errors[] = $pe;
        }
        if ($password !== $password2) {
            $errors[] = 'Пароли не совпадают.';
        }
        if (post('consent') !== '1') {
            $errors[] = 'Необходимо согласие на обработку персональных данных.';
        }
        if (!$errors && UserModel::findByEmail($d['email'])) {
            $errors[] = 'Пользователь с таким e-mail уже зарегистрирован.';
        }
        if ($errors) {
            remember_old($d);
            foreach ($errors as $m) {
                flash('error', $m);
            }
            redirect('/register');
        }

        $id = UserModel::create($d['email'], Security::hash($password), $d['full_name'], $d['phone'] !== '' ? $d['phone'] : null, 'client');
        RateLimiter::hit('register', $ip);
        $user = UserModel::find($id);
        Audit::log('register', '', $id);
        Auth::login($user ?? []);
        flash('success', 'Добро пожаловать в AURUM GYM! Аккаунт создан.');
        redirect('/cabinet');
    }

    public function logout(): void
    {
        Audit::log('logout');
        Auth::logout();
        Session::start();
        flash('success', 'Вы вышли из аккаунта.');
        redirect('/');
    }
}
