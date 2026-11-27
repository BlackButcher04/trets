<?php

declare(strict_types=1);
?>
<section class="card error-page">
    <p class="eyebrow">419</p>
    <h1>Page expired</h1>
    <p class="lede">
        The form was open for too long, or the session ended. Go back and try again.
    </p>
    <div class="actions">
        <a class="btn btn--primary" href="<?= e(url('login')) ?>">Back to sign in</a>
    </div>
</section>
