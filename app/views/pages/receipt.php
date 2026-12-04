<?php
/** @var array $m */
$back = url(Auth::is('admin') ? '/admin/memberships' : '/cabinet');
?>
<div class="receipt-toolbar no-print">
    <a class="btn btn-ghost btn-sm" href="<?= e($back) ?>">← Назад</a>
    <button class="btn btn-primary btn-sm" type="button" data-print>Печать / PDF</button>
</div>
<article class="receipt">
    <header class="receipt-head">
        <div>
            <strong class="receipt-brand">AURUM GYM</strong>
            <div class="receipt-sub"><?= e(Config::get('app.address')) ?> · <?= e(Config::get('app.phone')) ?></div>
        </div>
        <div class="receipt-no">
            <div>Договор-квитанция</div>
            <strong>№ <?= e($m['doc_number']) ?></strong>
            <div>от <?= e(date_ru($m['created_at'])) ?></div>
        </div>
    </header>

    <h1>Договор оказания физкультурно-оздоровительных услуг</h1>

    <table class="receipt-table">
        <tr><th>Клиент</th><td><?= e($m['client_name']) ?> (<?= e($m['client_email']) ?>)</td></tr>
        <tr><th>Тариф</th><td><?= e($m['plan_name']) ?></td></tr>
        <tr><th>Срок действия</th><td><?= e(date_ru($m['start_date'])) ?> — <?= e(date_ru($m['end_date'])) ?></td></tr>
        <tr><th>Посещения</th><td><?= $m['visits_total'] === null ? 'Безлимитно' : (int) $m['visits_total'] ?></td></tr>
        <tr><th>Стоимость по прайсу</th><td><?= e(money($m['price'])) ?></td></tr>
        <tr><th>Скидка</th><td><?= (int) $m['discount_percent'] ?>%</td></tr>
        <tr class="receipt-total"><th>Итого оплачено</th><td><?= e(money($m['price_paid'])) ?></td></tr>
        <tr><th>Способ оплаты</th><td><?= e(pay_label((string) $m['payment_method'])) ?></td></tr>
        <tr><th>Статус</th><td><?= e($m['status_title']) ?></td></tr>
        <?php if ($m['note']): ?><tr><th>Примечание</th><td><?= e($m['note']) ?></td></tr><?php endif; ?>
        <tr><th>Оформил</th><td><?= e($m['seller_name'] ?? '—') ?></td></tr>
    </table>

    <p class="receipt-terms">Исполнитель обязуется предоставить Клиенту доступ к тренажёрному залу в период действия абонемента. Клиент обязуется соблюдать правила клуба. Абонемент является именным и не подлежит передаче третьим лицам. Возврат средств осуществляется по письменному заявлению в соответствии с законодательством РФ.</p>

    <footer class="receipt-sign">
        <div><span>Исполнитель</span><i></i></div>
        <div><span>Клиент</span><i></i></div>
    </footer>
</article>
