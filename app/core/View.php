<?php
declare(strict_types=1);

final class View
{
    /**
     * @param array<string,mixed> $data данные для шаблона
     * @param array<string,mixed> $seo  title, description, canonical, noindex, image, schema
     */
    public static function render(string $view, array $data = [], array $seo = [], string $layout = 'main'): void
    {
        $content = self::capture($view, $data);
        $seo = self::seo($seo);
        echo self::capture('layouts/' . $layout, ['content' => $content, 'seo' => $seo]);
        unset($_SESSION['old']);
    }

    public static function partial(string $name, array $data = []): void
    {
        echo self::capture('partials/' . $name, $data);
    }

    private static function capture(string $view, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require APP_PATH . '/views/' . $view . '.php';
        return (string) ob_get_clean();
    }

    private static function seo(array $seo): array
    {
        $name = (string) Config::get('app.name');
        $title = (string) ($seo['title'] ?? $name);
        if ($title !== $name && !str_contains($title, $name)) {
            $title .= ' — ' . $name;
        }
        $noindex = (bool) ($seo['noindex'] ?? false);
        if ($noindex) {
            header('X-Robots-Tag: noindex, nofollow');
        }
        return [
            'title'       => $title,
            'description' => (string) ($seo['description'] ?? 'Премиальный фитнес-клуб: персональные тренировки, абонементы, удобный личный кабинет.'),
            'canonical'   => $seo['canonical'] ?? abs_url(current_path()),
            'noindex'     => $noindex,
            'image'       => $seo['image'] ?? abs_url('/assets/img/hero.jpg'),
            'schema'      => $seo['schema'] ?? null,
            'type'        => $seo['type'] ?? 'website',
        ];
    }
}
