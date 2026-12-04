<?php /** @var array $clients @var array $plans @var int $selected */
$selClient = (int) ($_SESSION['old']['client_id'] ?? $selected);
$selPlan = (int) ($_SESSION['old']['plan_id'] ?? 0);
?>
<section class="container panel">
    <?php View::partial('panel_nav'); ?>
    <div class="panel-main">
        <header class="panel-head">
            <div>
                <p class="eyebrow">Администрирование</p>
                <h1 class="h2">Продажа абонемента</h1>
            </div>
        </header>

        <?php if (!$clients || !$plans): ?>
        <div class="card empty"><p class="muted">Для продажи нужны хотя бы один клиент и один активный тариф.</p></div>
        <?php else: ?>
        <form class="card form" method="post" action="<?= e(url('/admin/memberships')) ?>">
            <?= Csrf::field() ?>
            <div class="field">
                <label for="s-client">Клиент</label>
                <select id="s-client" name="client_id" required>
                    <option value="">— выберите —</option>
                    <?php foreach ($clients as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"<?= $selClient === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['full_name']) ?> · <?= e($c['email']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="s-plan">Тариф</label>
                <select id="s-plan" name="plan_id" required data-plan-select>
                    <option value="">— выберите —</option>
                    <?php foreach ($plans as $pl): ?>
                    <option value="<?= (int) $pl['id'] ?>" data-price="<?= e((string) (float) $pl['price']) ?>"<?= $selPlan === (int) $pl['id'] ? ' selected' : '' ?>><?= e($pl['name']) ?> — <?= e(money($pl['price'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field-row field-row-3">
                <div class="field">
                    <label for="s-start">Дата начала</label>
                    <input id="s-start" name="start_date" type="date" required value="<?= old('start_date', date('Y-m-d')) ?>">
                </div>
                <div class="field">
                    <label for="s-method">Способ оплаты</label>
                    <select id="s-method" name="payment_method" required>
                        <option value="card">Банковская карта</option>
                        <option value="cash">Наличные</option>
                        <option value="transfer">Перевод</option>
                    </select>
                </div>
                <div class="field">
                    <label for="s-discount">Скидка, % (0–50)</label>
                    <input id="s-discount" name="discount" type="number" min="0" max="50" step="1" value="<?= old('discount', '0') ?>" data-discount>
                </div>
            </div>
            <div class="field">
                <label for="s-note">Примечание</label>
                <input id="s-note" name="note" type="text" maxlength="255" value="<?= old('note') ?>">
            </div>
            <p class="total-line">К оплате: <strong class="accent" data-total>—</strong></p>
            <button class="btn btn-primary" type="submit">Оформить и сформировать документ</button>
        </form>
        <?php endif; ?>
    </div>
</section>
