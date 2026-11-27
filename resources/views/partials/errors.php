<?php

declare(strict_types=1);
?>
<?php if (! empty($errors)): ?>
    <div class="alert alert--error" role="alert">
        <ul class="error-list">
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
