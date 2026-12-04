<?php
declare(strict_types=1);

/**
 * Безопасная загрузка файлов.
 *  - проверка кода ошибки, размера, реального MIME (finfo), расширения, структуры изображения;
 *  - фото перекодируются через GD (удаляются EXIF и любые встроенные данные);
 *  - файлы хранятся ВНЕ document root (storage/uploads) под случайными именами без расширения;
 *  - метаданные — в таблице files; выдача — только через FileController с проверкой прав.
 */
final class FileStorage
{
    private const RULES = [
        'photo'    => ['mimes' => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'], 'dir' => 'photos'],
        'document' => ['mimes' => ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'], 'dir' => 'docs'],
    ];

    private const ERRORS = [
        UPLOAD_ERR_INI_SIZE   => 'Файл превышает допустимый размер.',
        UPLOAD_ERR_FORM_SIZE  => 'Файл превышает допустимый размер.',
        UPLOAD_ERR_PARTIAL    => 'Файл загружен не полностью. Повторите попытку.',
        UPLOAD_ERR_NO_FILE    => 'Выберите файл для загрузки.',
        UPLOAD_ERR_NO_TMP_DIR => 'Ошибка сервера при загрузке файла.',
        UPLOAD_ERR_CANT_WRITE => 'Ошибка сервера при сохранении файла.',
        UPLOAD_ERR_EXTENSION  => 'Загрузка остановлена расширением сервера.',
    ];

    /** @return array{id:?int,error:?string} */
    public static function store(?array $file, string $kind, int $ownerId, string $title = ''): array
    {
        $fail = static fn (string $m): array => ['id' => null, 'error' => $m];
        if (!isset(self::RULES[$kind])) {
            return $fail('Неизвестный тип файла.');
        }
        if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['size']) || is_array($file['error'])) {
            return $fail('Некорректная загрузка файла.');
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return $fail(self::ERRORS[$file['error']] ?? 'Ошибка загрузки файла.');
        }
        $tmp = (string) $file['tmp_name'];
        if (!is_uploaded_file($tmp)) {
            return $fail('Некорректная загрузка файла.');
        }

        $max = (int) Config::get($kind === 'photo' ? 'upload.photo_max' : 'upload.doc_max');
        $size = (int) $file['size'];
        if ($size <= 0 || $size > $max) {
            return $fail('Размер файла должен быть не более ' . round($max / 1048576) . ' МБ.');
        }

        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $allowed = self::RULES[$kind]['mimes'];
        if (!isset($allowed[$mime])) {
            return $fail('Недопустимый формат. Разрешено: ' . strtoupper(implode(', ', array_unique(array_values($allowed)))) . '.');
        }

        $origName = self::cleanName((string) ($file['name'] ?? 'file'));
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $okExt = $allowed[$mime] === 'jpg' ? ['jpg', 'jpeg'] : [$allowed[$mime]];
        if (!in_array($ext, $okExt, true)) {
            return $fail('Расширение файла не соответствует его содержимому.');
        }

        $data = null;
        if ($mime === 'application/pdf') {
            $head = (string) file_get_contents($tmp, false, null, 0, 2097152);
            if (!str_starts_with($head, '%PDF-') || preg_match('#/(JavaScript|JS|Launch|EmbeddedFile|OpenAction)\b#', $head)) {
                return $fail('PDF-файл не прошёл проверку безопасности.');
            }
        } else {
            $info = @getimagesize($tmp);
            if ($info === false || $info[0] < 16 || $info[1] < 16 || $info[0] > 8000 || $info[1] > 8000) {
                return $fail('Файл не является корректным изображением (до 8000×8000 px).');
            }
            if ($kind === 'photo' && function_exists('imagecreatefromstring')) {
                $data = self::reencode($tmp);
                if ($data === null) {
                    return $fail('Не удалось обработать изображение.');
                }
                $mime = 'image/jpeg';
                $size = strlen($data);
                $origName = (string) preg_replace('/\.[^.]+$/', '', $origName) . '.jpg';
            }
        }

        $dir = rtrim((string) Config::get('upload.dir'), '/') . '/' . self::RULES[$kind]['dir'];
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
            return $fail('Хранилище недоступно.');
        }
        $stored = bin2hex(random_bytes(20));
        $path = $dir . '/' . $stored;
        $ok = $data !== null ? file_put_contents($path, $data) !== false : move_uploaded_file($tmp, $path);
        if (!$ok) {
            return $fail('Не удалось сохранить файл.');
        }
        @chmod($path, 0640);

        $id = Database::insert(
            'INSERT INTO files (owner_id, kind, title, original_name, mime, size, stored_name, sha256, created_at) VALUES (?,?,?,?,?,?,?,?,?)',
            [$ownerId, $kind, $title !== '' ? mb_substr($title, 0, 120) : null, $origName, $mime, $size, $stored, hash_file('sha256', $path), date('Y-m-d H:i:s')]
        );
        return ['id' => $id, 'error' => null];
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT f.*, u.role AS owner_role FROM files f JOIN users u ON u.id = f.owner_id WHERE f.id = ?', [$id]);
    }

    public static function delete(int $id): void
    {
        $f = Database::one('SELECT kind, stored_name FROM files WHERE id = ?', [$id]);
        if ($f) {
            @unlink(self::path($f));
            Database::exec('DELETE FROM files WHERE id = ?', [$id]);
        }
    }

    public static function send(array $f): never
    {
        $path = self::path($f);
        if (!is_file($path)) {
            abort(404);
        }
        $isPhoto = $f['kind'] === 'photo';
        header('Content-Type: ' . $f['mime']);
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; sandbox");
        header('Cache-Control: private, max-age=300');
        $ascii = 'file.' . pathinfo((string) $f['original_name'], PATHINFO_EXTENSION);
        header('Content-Disposition: ' . ($isPhoto ? 'inline' : 'attachment') . '; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $ascii) . '"; filename*=UTF-8\'\'' . rawurlencode((string) $f['original_name']));
        readfile($path);
        exit;
    }

    private static function path(array $f): string
    {
        $dir = self::RULES[$f['kind']]['dir'];
        return rtrim((string) Config::get('upload.dir'), '/') . '/' . $dir . '/' . preg_replace('/[^a-f0-9]/', '', (string) $f['stored_name']);
    }

    private static function cleanName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = (string) preg_replace('/[^\p{L}\p{N}._ -]/u', '_', $name);
        $name = ltrim($name, '.');
        return mb_substr($name !== '' ? $name : 'file', 0, 100);
    }

    private static function reencode(string $tmp): ?string
    {
        $src = @imagecreatefromstring((string) file_get_contents($tmp));
        if ($src === false) {
            return null;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1.0, 900 / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, (int) imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        ob_start();
        imagejpeg($dst, null, 86);
        $out = (string) ob_get_clean();
        return $out !== '' ? $out : null;
    }
}
