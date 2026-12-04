<?php
declare(strict_types=1);

final class FileController
{
    /** Фото: владельцу, персоналу; фото тренеров — публичны (страница «Тренеры»). */
    public function photo(int $id): void
    {
        $f = FileStorage::find($id);
        if (!$f || $f['kind'] !== 'photo') {
            abort(404);
        }
        $public = $f['owner_role'] === 'trainer';
        $allowed = Auth::check() && (Auth::id() === (int) $f['owner_id'] || Auth::is('admin', 'trainer'));
        if (!$public && !$allowed) {
            abort(404);
        }
        FileStorage::send($f);
    }

    /** Документы: только владелец, тренер и администратор. */
    public function document(int $id): void
    {
        $f = FileStorage::find($id);
        if (!$f || $f['kind'] !== 'document') {
            abort(404);
        }
        if (Auth::id() !== (int) $f['owner_id'] && !Auth::is('admin', 'trainer')) {
            abort(404);
        }
        FileStorage::send($f);
    }
}
