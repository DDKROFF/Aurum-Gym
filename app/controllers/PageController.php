<?php
declare(strict_types=1);

final class PageController
{
    private static function orgSchema(): array
    {
        return [
            '@context'    => 'https://schema.org',
            '@type'       => 'HealthClub',
            'name'        => Config::get('app.name'),
            'description' => Config::get('app.tagline'),
            'url'         => abs_url('/'),
            'image'       => abs_url('/assets/img/hero.jpg'),
            'telephone'   => Config::get('app.phone'),
            'email'       => Config::get('app.email'),
            'priceRange'  => '₽₽₽',
            'openingHours' => 'Mo-Su 06:00-24:00',
            'address'     => ['@type' => 'PostalAddress', 'streetAddress' => Config::get('app.address'), 'addressCountry' => 'RU'],
        ];
    }

    public function home(): void
    {
        View::render('pages/home', [
            'stats'    => ReportModel::publicStats(),
            'plans'    => PlanModel::all(true),
            'trainers' => UserModel::trainersPublic(3),
        ], [
            'title'       => 'AURUM GYM — элитный тренажёрный зал, абонементы и личный кабинет',
            'description' => 'AURUM GYM — премиальный тренажёрный зал: персональные тренеры, гибкие абонементы, онлайн-учёт посещений и личный кабинет клиента.',
            'schema'      => self::orgSchema(),
        ]);
    }

    public function tariffs(): void
    {
        $plans = PlanModel::all(true);
        $items = [];
        foreach ($plans as $i => $p) {
            $items[] = [
                '@type' => 'ListItem', 'position' => $i + 1,
                'item'  => [
                    '@type' => 'Offer', 'name' => $p['name'], 'price' => (string) (int) $p['price'], 'priceCurrency' => 'RUB',
                    'url' => abs_url('/tariffs'), 'availability' => 'https://schema.org/InStock',
                ],
            ];
        }
        View::render('pages/tariffs', ['plans' => $plans], [
            'title'       => 'Абонементы и тарифы тренажёрного зала',
            'description' => 'Абонементы AURUM GYM: разовые, на месяц, квартал и год. Прозрачные цены, безлимитные и лимитированные тарифы.',
            'schema'      => ['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => 'Абонементы AURUM GYM', 'itemListElement' => $items],
        ]);
    }

    public function trainers(): void
    {
        View::render('pages/trainers', ['trainers' => UserModel::trainersPublic()], [
            'title'       => 'Тренеры клуба',
            'description' => 'Команда персональных тренеров AURUM GYM: силовые тренировки, функциональный тренинг, реабилитация и контроль прогресса.',
        ]);
    }

    public function contacts(): void
    {
        View::render('pages/contacts', [], [
            'title'       => 'Контакты и обратная связь',
            'description' => 'Адрес, телефон и режим работы AURUM GYM. Напишите нам — ответим в течение рабочего дня.',
            'schema'      => self::orgSchema(),
        ]);
    }

    public function contactSend(): void
    {
        if (Security::honeypotTriggered()) {
            flash('success', 'Спасибо! Сообщение отправлено.');
            redirect('/contacts');
        }
        $ip = Security::ip();
        $d = ['name' => post('name'), 'email' => mb_strtolower(post('email')), 'body' => post('body')];
        $errors = [];

        if (RateLimiter::tooMany('contact', $ip, 5, 3600)) {
            flash('error', 'Слишком много сообщений. Попробуйте позже.');
            redirect('/contacts');
        }
        if (!Captcha::check(post('captcha'))) {
            $errors[] = 'Неверный код с картинки.';
        }
        if (!Validator::name($d['name'])) {
            $errors[] = 'Укажите имя (буквы, до 120 символов).';
        }
        if (!Validator::email($d['email'])) {
            $errors[] = 'Укажите корректный e-mail.';
        }
        if (mb_strlen($d['body']) < 10 || mb_strlen($d['body']) > 2000) {
            $errors[] = 'Сообщение должно содержать от 10 до 2000 символов.';
        }
        if ($errors) {
            remember_old($d);
            foreach ($errors as $m) {
                flash('error', $m);
            }
            redirect('/contacts');
        }
        MessageModel::create(Auth::check() ? Auth::id() : null, $d['name'], $d['email'], $d['body']);
        RateLimiter::hit('contact', $ip);
        flash('success', 'Спасибо! Сообщение отправлено, мы свяжемся с вами.');
        redirect('/contacts');
    }

    public function sitemap(): void
    {
        $pages = [['/', '1.0', 'weekly'], ['/tariffs', '0.9', 'weekly'], ['/trainers', '0.7', 'monthly'], ['/contacts', '0.6', 'yearly']];
        header('Content-Type: application/xml; charset=utf-8');
        $lastmod = date('Y-m-d');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($pages as [$path, $prio, $freq]) {
            echo '  <url><loc>' . e(abs_url($path)) . '</loc><lastmod>' . $lastmod . '</lastmod><changefreq>' . $freq . '</changefreq><priority>' . $prio . '</priority></url>' . "\n";
        }
        echo '</urlset>';
    }

    public function robots(): void
    {
        $paths = ['/admin', '/trainer', '/cabinet', '/profile', '/receipt', '/login', '/register', '/logout', '/captcha', '/file/', '/*?next=', '/*?page='];
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\n";
        echo 'Allow: ' . url('/') . "\n";
        echo 'Allow: ' . url('/assets/') . "\n";
        foreach ($paths as $path) {
            echo 'Disallow: ' . url($path) . "\n";
        }
        echo 'Sitemap: ' . abs_url('/sitemap.xml') . "\n";
    }
}
