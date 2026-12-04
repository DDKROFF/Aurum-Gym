<?php $messages = flash_pull(); ?>
<?php if ($messages): ?>
<div class="container flash-wrap" role="status" aria-live="polite">
<?php foreach ($messages as $f): ?>
    <div class="alert alert-<?= $f['t'] === 'success' ? 'success' : 'error' ?>" data-dismissible>
        <span><?= e($f['m']) ?></span>
        <button type="button" class="alert-close" data-dismiss aria-label="Закрыть">&times;</button>
    </div>
<?php endforeach; ?>
</div>
<?php endif; ?>
