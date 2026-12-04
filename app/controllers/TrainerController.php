<?php
declare(strict_types=1);

final class TrainerController
{
    public function dashboard(): void
    {
        MembershipModel::sync();
        View::render('pages/trainer/dashboard', [
            'today'    => VisitModel::countToday(),
            'mine'     => VisitModel::countToday(Auth::id()),
            'recent'   => VisitModel::recent(10),
            'expiring' => MembershipModel::expiringSoon(7, 8),
        ], ['title' => 'Рабочий стол тренера', 'noindex' => true]);
    }

    /** JSON для живого поиска клиентов. */
    public function search(): void
    {
        $q = query('q');
        if (mb_strlen($q) < 2 || mb_strlen($q) > 60) {
            json_response(['items' => []]);
        }
        $items = [];
        foreach (UserModel::searchClients($q, 10) as $c) {
            $items[] = [
                'id'     => (int) $c['id'],
                'name'   => $c['full_name'],
                'email'  => $c['email'],
                'phone'  => $c['phone'],
                'photo'  => $c['photo_file_id'] ? url('/file/photo/' . (int) $c['photo_file_id']) : null,
                'active' => (int) $c['active_count'],
            ];
        }
        json_response(['items' => $items]);
    }

    public function client(int $id): void
    {
        MembershipModel::sync();
        $c = UserModel::find($id);
        if (!$c || $c['role'] !== 'client') {
            abort(404);
        }
        $docs = Database::all(
            "SELECT id, title, original_name, size, created_at FROM files WHERE owner_id = ? AND kind = 'document' ORDER BY created_at DESC",
            [$id]
        );
        View::render('pages/trainer/client', [
            'c'           => $c,
            'memberships' => MembershipModel::forClient($id),
            'visits'      => VisitModel::forClient($id, 30),
            'docs'        => $docs,
        ], ['title' => 'Клиент: ' . $c['full_name'], 'noindex' => true]);
    }

    public function checkin(): void
    {
        MembershipModel::sync();
        $mid = post_int('membership_id');
        $comment = post('comment');
        $m = MembershipModel::find($mid);
        if (!$m) {
            abort(404);
        }
        $back = '/trainer/clients/' . (int) $m['client_id'];
        if (!Validator::len($comment, 500)) {
            flash('error', 'Комментарий не должен превышать 500 символов.');
            redirect($back);
        }
        [$ok, $msg] = VisitModel::checkIn($mid, Auth::id(), $comment !== '' ? $comment : null);
        if ($ok) {
            Audit::log('visit_checkin', 'membership=' . $mid);
        }
        flash($ok ? 'success' : 'error', $msg);
        redirect($back);
    }

    public function comment(int $id): void
    {
        $v = VisitModel::find($id);
        if (!$v) {
            abort(404);
        }
        if (!Auth::is('admin') && (int) $v['trainer_id'] !== Auth::id()) {
            abort(403, 'Редактировать комментарий может только автор отметки.');
        }
        $comment = post('comment');
        $back = '/trainer/clients/' . (int) $v['client_id'];
        if (!Validator::len($comment, 500)) {
            flash('error', 'Комментарий не должен превышать 500 символов.');
            redirect($back);
        }
        VisitModel::updateComment($id, $comment !== '' ? $comment : null);
        flash('success', 'Комментарий сохранён.');
        redirect($back);
    }

    public function visits(): void
    {
        $date = query('date');
        $q = query('q');
        if ($date !== '' && !Validator::date($date)) {
            $date = '';
        }
        $p = paginate(VisitModel::countFiltered($date, $q), query_int('page', 1), 20);
        View::render('pages/trainer/visits', [
            'visits' => VisitModel::search($date, $q, $p['per'], $p['offset']),
            'p'      => $p,
            'date'   => $date,
            'q'      => $q,
        ], ['title' => 'Журнал посещений', 'noindex' => true]);
    }
}
