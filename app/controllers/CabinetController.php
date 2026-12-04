<?php
declare(strict_types=1);

final class CabinetController
{
    public function dashboard(): void
    {
        MembershipModel::sync();
        $uid = Auth::id();
        $memberships = MembershipModel::forClient($uid);
        $current = null;
        foreach ($memberships as $m) {
            if ($m['status_code'] === 'active') {
                $current = $m;
                break;
            }
        }
        View::render('pages/cabinet/dashboard', [
            'memberships' => $memberships,
            'current'     => $current,
            'visits'      => VisitModel::forClient($uid, 10),
            'visitsTotal' => VisitModel::countAllForClient($uid),
            'visits30'    => VisitModel::countForClientSince($uid, date('Y-m-d 00:00:00', strtotime('-30 days'))),
        ], ['title' => 'Личный кабинет', 'noindex' => true]);
    }

    private function documentsOf(int $uid): array
    {
        return Database::all(
            "SELECT id, title, original_name, mime, size, created_at FROM files WHERE owner_id = ? AND kind = 'document' ORDER BY created_at DESC",
            [$uid]
        );
    }

    public function documents(): void
    {
        View::render('pages/cabinet/documents', ['docs' => $this->documentsOf(Auth::id())], ['title' => 'Мои документы', 'noindex' => true]);
    }

    public function upload(): void
    {
        $title = post('title');
        if ($title === '' || !Validator::len($title, 120)) {
            flash('error', 'Укажите название документа (до 120 символов).');
            redirect('/cabinet/documents');
        }
        if (count($this->documentsOf(Auth::id())) >= (int) Config::get('upload.docs_per_user')) {
            flash('error', 'Достигнут лимит загруженных документов.');
            redirect('/cabinet/documents');
        }
        $res = FileStorage::store($_FILES['document'] ?? null, 'document', Auth::id(), $title);
        if ($res['error'] !== null) {
            flash('error', $res['error']);
        } else {
            Audit::log('document_upload', 'file=' . $res['id']);
            flash('success', 'Документ загружен.');
        }
        redirect('/cabinet/documents');
    }

    public function deleteDocument(int $id): void
    {
        $f = FileStorage::find($id);
        if (!$f || $f['kind'] !== 'document' || (int) $f['owner_id'] !== Auth::id()) {
            abort(404);
        }
        FileStorage::delete($id);
        Audit::log('document_delete', 'file=' . $id);
        flash('success', 'Документ удалён.');
        redirect('/cabinet/documents');
    }

    /** Договор-квитанция по продаже абонемента: владелец или администратор. */
    public function receipt(int $id): void
    {
        $m = MembershipModel::find($id);
        if (!$m || (!Auth::is('admin') && (int) $m['client_id'] !== Auth::id())) {
            abort(404);
        }
        View::render('pages/receipt', ['m' => $m], ['title' => 'Квитанция ' . ($m['doc_number'] ?? ''), 'noindex' => true], 'print');
    }
}
