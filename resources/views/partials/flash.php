<?php

declare(strict_types=1);

use App\Core\Session;

$status = Session::getFlash('status');
$error = Session::getFlash('error');
?>
<?php if ($status !== null): ?>
    <div class="alert alert--success" role="status">
        <?= e($status) ?>
        <button type="button" class="alert__close" data-dismiss aria-label="Dismiss">&times;</button>
    </div>
<?php endif; ?>
<?php if ($error !== null): ?>
    <div class="alert alert--error" role="alert">
        <?= e($error) ?>
        <button type="button" class="alert__close" data-dismiss aria-label="Dismiss">&times;</button>
    </div>
<?php endif; ?>
