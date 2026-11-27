<?php

declare(strict_types=1);
?>
<section class="card error-page">
    <p class="eyebrow">403</p>
    <h1>Access denied</h1>
    <p class="lede">Your role does not allow you to open this page.</p>
    <div class="actions">
        <a class="btn btn--primary" href="<?= e(url('/')) ?>">Go to my dashboard</a>
    </div>
</section>
