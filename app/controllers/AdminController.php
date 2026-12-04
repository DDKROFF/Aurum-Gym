<?php
declare(strict_types=1);

final class AdminController
{
    public function dashboard(): void
    {
        MembershipModel::sync();
        $today = date('Y-m-d');
        View::render('pages/admin/dashboard', [
            'month'    => ReportModel::summary(date('Y-m-01'), $today),
            'day'      => ReportModel::summary($today, $today),
            'counts'   => UserModel::countByRole(),
            'stats'    => ReportModel::publicStats(),
            'unread'   => MessageModel::unread(),
            'expiring' => MembershipModel::expiringSoon(7, 6),
            'recent'   => MembershipModel::search('', '', 8, 0),
            'months'   => ReportModel::byMonth(6),
        ], ['title' => 'Панель администратора', 'noindex' => true]);
    }

    // ---------- Абонементы ----------

    public function memberships(): void
    {
        MembershipModel::sync();
        $status = query('status');
        $q = query('q');
        $p = paginate(MembershipModel::count($status, $q), query_int('page', 1), 15);
        View::render('pages/admin/memberships', [
            'items'    => MembershipModel::search($status, $q, $p['per'], $p['offset']),
            'p'        => $p,
            'status'   => $status,
            'q'        => $q,
            'statuses' => MembershipModel::statuses(),
        ], ['title' => 'Абонементы', 'noindex' => true]);
    }

    public function sellForm(): void
    {
        View::render('pages/admin/sell', [
            'clients'  => UserModel::clientsForSelect(),
            'plans'    => PlanModel::all(true),
            'selected' => query_int('client_id'),
        ], ['title' => 'Продажа абонемента', 'noindex' => true]);
    }

    public function sell(): void
    {
        $clientId = post_int('client_id');
        $planId = post_int('plan_id');
        $start = post('start_date');
        $method = post('payment_method');
        $discount = post_int('discount', 0);
        $note = post('note');
        $errors = [];

        $client = UserModel::find($clientId);
        if (!$client || $client['role'] !== 'client' || (int) $client['is_active'] !== 1) {
            $errors[] = 'Выберите клиента из списка.';
        }
        $plan = PlanModel::find($planId);
        if (!$plan || (int) $plan['is_active'] !== 1) {
            $errors[] = 'Выберите действующий тариф.';
        }
        if (!Validator::date($start) || $start < date('Y-m-d', strtotime('-30 days')) || $start > date('Y-m-d', strtotime('+365 days'))) {
            $errors[] = 'Дата начала указана неверно.';
        }
        if (!in_array($method, ['cash', 'card', 'transfer'], true)) {
            $errors[] = 'Выберите способ оплаты.';
        }
        if ($discount < 0 || $discount > 50) {
            $errors[] = 'Скидка должна быть от 0 до 50%.';
        }
        if (!Validator::len($note, 255)) {
            $errors[] = 'Примечание не должно превышать 255 символов.';
        }
        if ($errors) {
            remember_old($_POST);
            foreach ($errors as $m) {
                flash('error', $m);
            }
            redirect('/admin/memberships/new');
        }
        $id = MembershipModel::sell($clientId, $planId, $start, $method, $discount, $note !== '' ? $note : null, Auth::id());
        Audit::log('membership_sell', 'membership=' . $id . ' client=' . $clientId);
        flash('success', 'Абонемент оформлен. Квитанция сформирована.');
        redirect('/receipt/' . $id);
    }

    public function setStatus(int $id): void
    {
        $code = post('status');
        if (MembershipModel::find($id) === null || !MembershipModel::setStatus($id, $code)) {
            flash('error', 'Не удалось изменить статус.');
        } else {
            Audit::log('membership_status', 'membership=' . $id . ' status=' . $code);
            flash('success', 'Статус абонемента обновлён.');
        }
        redirect(safe_path(post('back')) ?: '/admin/memberships');
    }

    // ---------- Тарифы ----------

    public function plans(): void
    {
        $editId = query_int('edit');
        View::render('pages/admin/plans', [
            'plans' => PlanModel::all(),
            'edit'  => $editId > 0 ? PlanModel::find($editId) : null,
        ], ['title' => 'Тарифы', 'noindex' => true]);
    }

    /** @return array{0:?array,1:list<string>} */
    private function parsePlan(): array
    {
        $d = [
            'name'          => post('name'),
            'description'   => post('description'),
            'duration_days' => post_int('duration_days'),
            'visits_raw'    => post('visits_limit'),
            'price_raw'     => str_replace(',', '.', post('price')),
            'sort_order'    => post_int('sort_order', 100),
        ];
        $errors = [];
        if ($d['name'] === '' || !Validator::len($d['name'], 100)) {
            $errors[] = 'Название обязательно (до 100 символов).';
        }
        if (!Validator::len($d['description'], 500)) {
            $errors[] = 'Описание не должно превышать 500 символов.';
        }
        if ($d['duration_days'] < 1 || $d['duration_days'] > 3650) {
            $errors[] = 'Срок действия — от 1 до 3650 дней.';
        }
        $visits = null;
        if ($d['visits_raw'] !== '') {
            if (!preg_match('/^\d{1,4}$/', $d['visits_raw']) || (int) $d['visits_raw'] < 1) {
                $errors[] = 'Лимит посещений — число от 1 или пусто (безлимит).';
            } else {
                $visits = (int) $d['visits_raw'];
            }
        }
        if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/', $d['price_raw'])) {
            $errors[] = 'Цена указана неверно.';
        }
        if ($d['sort_order'] < 0 || $d['sort_order'] > 999) {
            $errors[] = 'Порядок сортировки — от 0 до 999.';
        }
        if ($errors) {
            return [null, $errors];
        }
        return [[
            'name'          => $d['name'],
            'description'   => $d['description'] !== '' ? $d['description'] : null,
            'duration_days' => $d['duration_days'],
            'visits_limit'  => $visits,
            'price'         => number_format((float) $d['price_raw'], 2, '.', ''),
            'sort_order'    => $d['sort_order'],
        ], []];
    }

    public function planCreate(): void
    {
        [$data, $errors] = $this->parsePlan();
        if ($data === null) {
            remember_old($_POST);
            foreach ($errors as $m) {
                flash('error', $m);
            }
            redirect('/admin/plans');
        }
        $id = PlanModel::create($data);
        Audit::log('plan_create', 'plan=' . $id);
        flash('success', 'Тариф создан.');
        redirect('/admin/plans');
    }

    public function planUpdate(int $id): void
    {
        if (PlanModel::find($id) === null) {
            abort(404);
        }
        [$data, $errors] = $this->parsePlan();
        if ($data === null) {
            remember_old($_POST);
            foreach ($errors as $m) {
                flash('error', $m);
            }
            redirect('/admin/plans?edit=' . $id);
        }
        PlanModel::update($id, $data);
        Audit::log('plan_update', 'plan=' . $id);
        flash('success', 'Тариф обновлён.');
        redirect('/admin/plans');
    }

    public function planToggle(int $id): void
    {
        if (PlanModel::find($id) === null) {
            abort(404);
        }
        PlanModel::toggle($id);
        Audit::log('plan_toggle', 'plan=' . $id);
        flash('success', 'Доступность тарифа изменена.');
        redirect('/admin/plans');
    }

    // ---------- Пользователи и роли ----------

    public function users(): void
    {
        $q = query('q');
        $role = query('role');
        $p = paginate(UserModel::count($q, $role), query_int('page', 1), 20);
        View::render('pages/admin/users', [
            'items' => UserModel::search($q, $role, $p['per'], $p['offset']),
            'p'     => $p,
            'q'     => $q,
            'role'  => $role,
        ], ['title' => 'Пользователи и роли', 'noindex' => true]);
    }

    public function setRole(int $id): void
    {
        $role = post('role');
        $u = UserModel::find($id);
        if (!$u || !in_array($role, ['admin', 'trainer', 'client'], true)) {
            abort(404);
        }
        if ($id === Auth::id()) {
            flash('error', 'Нельзя изменить собственную роль — это защита от потери доступа.');
        } else {
            UserModel::setRole($id, $role);
            Audit::log('role_change', 'user=' . $id . ' ' . $u['role'] . '->' . $role);
            flash('success', 'Роль пользователя изменена.');
        }
        redirect(safe_path(post('back')) ?: '/admin/users');
    }

    public function toggleActive(int $id): void
    {
        $u = UserModel::find($id);
        if (!$u) {
            abort(404);
        }
        if ($id === Auth::id()) {
            flash('error', 'Нельзя заблокировать самого себя.');
        } else {
            UserModel::setActive($id, (int) $u['is_active'] !== 1);
            Audit::log('user_active', 'user=' . $id);
            flash('success', 'Статус учётной записи изменён.');
        }
        redirect(safe_path(post('back')) ?: '/admin/users');
    }

    // ---------- Отчёты ----------

    /** @return array{0:string,1:string} */
    private function period(): array
    {
        $from = query('from', date('Y-m-01'));
        $to = query('to', date('Y-m-d'));
        if (!Validator::date($from)) {
            $from = date('Y-m-01');
        }
        if (!Validator::date($to)) {
            $to = date('Y-m-d');
        }
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        if (strtotime($to) - strtotime($from) > 366 * 86400) {
            $from = date('Y-m-d', strtotime($to . ' -366 days'));
        }
        return [$from, $to];
    }

    public function reports(): void
    {
        [$from, $to] = $this->period();
        View::render('pages/admin/reports', [
            'from'     => $from,
            'to'       => $to,
            'summary'  => ReportModel::summary($from, $to),
            'byPlan'   => ReportModel::byPlan($from, $to),
            'byMethod' => ReportModel::byMethod($from, $to),
            'byDay'    => ReportModel::byDay($from, $to),
            'trainers' => ReportModel::trainerLoad($from, $to),
            'register' => MembershipModel::salesRegister($from, $to),
        ], ['title' => 'Отчёты и выручка', 'noindex' => true]);
    }

    public function export(): void
    {
        [$from, $to] = $this->period();
        $csvSafe = static function (mixed $v): string {
            $s = (string) $v;
            // защита от CSV-инъекций в Excel
            return $s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'" . $s : $s;
        };
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="sales_' . $from . '_' . $to . '.csv"');
        header('Cache-Control: no-store');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        fputcsv($out, ['№ документа', 'Дата продажи', 'Клиент', 'E-mail', 'Тариф', 'Начало', 'Окончание', 'Цена', 'Скидка %', 'Оплачено', 'Способ оплаты', 'Статус', 'Продавец'], ';', '"', '\\');
        foreach (MembershipModel::salesRegister($from, $to) as $m) {
            fputcsv($out, array_map($csvSafe, [
                $m['doc_number'], datetime_ru($m['created_at']), $m['client_name'], $m['client_email'], $m['plan_name'],
                date_ru($m['start_date']), date_ru($m['end_date']), $m['price'], $m['discount_percent'], $m['price_paid'],
                pay_label((string) $m['payment_method']), $m['status_title'], $m['seller_name'] ?? '',
            ]), ';', '"', '\\');
        }
        fclose($out);
        Audit::log('report_export', $from . '..' . $to);
        exit;
    }

    // ---------- Сообщения ----------

    public function messages(): void
    {
        $p = paginate(MessageModel::count(), query_int('page', 1), 15);
        View::render('pages/admin/messages', [
            'items' => MessageModel::list($p['per'], $p['offset']),
            'p'     => $p,
        ], ['title' => 'Сообщения', 'noindex' => true]);
    }

    public function messageRead(int $id): void
    {
        MessageModel::markRead($id);
        redirect('/admin/messages');
    }

    public function messageDelete(int $id): void
    {
        MessageModel::delete($id);
        flash('success', 'Сообщение удалено.');
        redirect('/admin/messages');
    }
}
