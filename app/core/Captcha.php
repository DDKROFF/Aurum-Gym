<?php
declare(strict_types=1);

/**
 * Собственная CAPTCHA: SVG-картинка с искажением (не требует GD).
 * Код хранится в сессии только в виде HMAC, одноразовый, живёт 10 минут.
 */
final class Captcha
{
    private const ALPHABET = 'ABCDEFGHJKLMNPRSTUVXYZ23456789';
    private const TTL = 600;

    private static function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) Config::get('app.secret'));
    }

    private static function generate(): string
    {
        $code = '';
        $max = strlen(self::ALPHABET) - 1;
        for ($i = 0; $i < 5; $i++) {
            $code .= self::ALPHABET[random_int(0, $max)];
        }
        $_SESSION['captcha'] = ['h' => self::hash($code), 't' => time()];
        return $code;
    }

    public static function output(): never
    {
        $code = self::generate();
        header('Content-Type: image/svg+xml; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        echo self::svg($code);
        exit;
    }

    public static function check(string $input): bool
    {
        $data = $_SESSION['captcha'] ?? null;
        unset($_SESSION['captcha']); // одноразовая
        if (!is_array($data) || time() - (int) $data['t'] > self::TTL) {
            return false;
        }
        $input = strtoupper((string) preg_replace('/\s+/', '', $input));
        return $input !== '' && hash_equals((string) $data['h'], self::hash($input));
    }

    public static function field(): string
    {
        return '<div class="captcha">'
            . '<img src="' . e(url('/captcha')) . '" width="170" height="58" alt="Код проверки (CAPTCHA)" data-captcha-img>'
            . '<button type="button" class="btn btn-ghost btn-sm" data-captcha-refresh aria-label="Обновить код">&#8635;</button>'
            . '<input type="text" name="captcha" required maxlength="8" autocomplete="off" autocapitalize="characters" placeholder="Код с картинки" aria-label="Код с картинки">'
            . '</div>';
    }

    private static function svg(string $code): string
    {
        $w = 170;
        $h = 58;
        $seed = random_int(1, 9999);
        $colors = ['#d9c6a3', '#c9b28c', '#e8e8e8', '#b8b8b8', '#f2e8d5'];
        $out = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">';
        $out .= '<defs><filter id="w" x="-10%" y="-10%" width="120%" height="120%">'
            . '<feTurbulence type="fractalNoise" baseFrequency="0.015 0.07" numOctaves="2" seed="' . $seed . '" result="t"/>'
            . '<feDisplacementMap in="SourceGraphic" in2="t" scale="7" xChannelSelector="R" yChannelSelector="G"/></filter></defs>';
        $out .= '<rect width="100%" height="100%" fill="#141414"/>';
        for ($i = 0; $i < 7; $i++) {
            $out .= sprintf(
                '<path d="M%d %d Q%d %d %d %d" stroke="%s" stroke-opacity="0.45" stroke-width="%d" fill="none"/>',
                random_int(0, 20), random_int(0, $h), random_int(40, 120), random_int(0, $h),
                random_int(130, $w), random_int(0, $h), $colors[array_rand($colors)], random_int(1, 2)
            );
        }
        for ($i = 0; $i < 40; $i++) {
            $out .= sprintf('<circle cx="%d" cy="%d" r="1" fill="#9a9a9a" fill-opacity="0.6"/>', random_int(0, $w), random_int(0, $h));
        }
        $out .= '<g filter="url(#w)">';
        for ($i = 0; $i < strlen($code); $i++) {
            $x = 16 + $i * 29 + random_int(-3, 3);
            $y = 39 + random_int(-5, 5);
            $out .= sprintf(
                '<text x="%d" y="%d" font-family="Georgia, \'Times New Roman\', serif" font-size="%d" font-weight="bold" fill="%s" transform="rotate(%d %d %d)">%s</text>',
                $x, $y, random_int(30, 36), $colors[array_rand($colors)], random_int(-20, 20), $x, $y, $code[$i]
            );
        }
        $out .= '</g></svg>';
        return $out;
    }
}
