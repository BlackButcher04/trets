<?php

declare(strict_types=1);
?>
<section class="card error-page">
    <p class="eyebrow">500</p>
    <h1>Something went wrong</h1>
    <p class="lede">The request could not be completed. The error has been logged.</p>

    <?php if (! empty($debug) && isset($exception)): ?>
        <pre class="trace"><?= e($exception->getMessage()) ?>

<?= e($exception->getFile()) ?>:<?= e((string) $exception->getLine()) ?></pre>
    <?php endif; ?>

    <div class="actions">
        <a class="btn btn--primary" href="<?= e(url('/')) ?>">Back to start</a>
    </div>
</section>
