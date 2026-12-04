<?php /** @var array $docs */ ?>
<section class="container panel">
    <?php View::partial('panel_nav'); ?>
    <div class="panel-main">
        <header class="panel-head">
            <div>
                <p class="eyebrow">Личный кабинет</p>
                <h1 class="h2">Мои документы</h1>
            </div>
        </header>
        <p class="muted">Медицинская справка, согласие, договор. Допустимые форматы: PDF, JPG, PNG до 5 МБ. Файлы хранятся в закрытом хранилище и доступны только вам и сотрудникам клуба.</p>

        <form class="card form" method="post" action="<?= e(url('/cabinet/documents')) ?>" enctype="multipart/form-data">
            <?= Csrf::field() ?>
            <div class="field-row">
                <div class="field">
                    <label for="d-title">Название документа</label>
                    <input id="d-title" name="title" type="text" required maxlength="120" placeholder="Например: Медицинская справка">
                </div>
                <div class="field">
                    <label for="d-file">Файл</label>
                    <input id="d-file" name="document" type="file" required accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                </div>
            </div>
            <button class="btn btn-primary" type="submit">Загрузить</button>
        </form>

        <?php if ($docs): ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Название</th><th>Файл</th><th>Размер</th><th>Загружен</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($docs as $d): ?>
                    <tr>
                        <td><?= e($d['title']) ?></td>
                        <td><a href="<?= e(url('/file/doc/' . (int) $d['id'])) ?>"><?= e($d['original_name']) ?></a></td>
                        <td><?= e(number_format((int) $d['size'] / 1024, 0, ',', ' ')) ?> КБ</td>
                        <td><?= e(datetime_ru($d['created_at'])) ?></td>
                        <td>
                            <form method="post" action="<?= e(url('/cabinet/documents/' . (int) $d['id'] . '/delete')) ?>" data-confirm="Удалить документ?">
                                <?= Csrf::field() ?>
                                <button class="btn btn-link btn-danger-text" type="submit">Удалить</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="card empty"><p class="muted">Документы пока не загружены.</p></div>
        <?php endif; ?>
    </div>
</section>
