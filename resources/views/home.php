<?php

declare(strict_types=1);
?>
<section class="hero card">
    <p class="eyebrow">Development phase &middot; scaffold</p>
    <h1>TRETS is running.</h1>
    <p class="lede">
        The application shell, routing, configuration and database layer are in place.
        Authentication is the next milestone; no business screen is implemented yet.
    </p>
    <div class="actions">
        <a class="btn btn--primary" href="<?= e(url('health')) ?>">Check health</a>
        <a class="btn" href="<?= e(url('/')) ?>">Reload</a>
    </div>
</section>

<section class="grid" aria-label="Scaffold status">
    <article class="card">
        <h2>Environment</h2>
        <dl class="facts">
            <div><dt>PHP</dt><dd><?= e($phpVersion) ?></dd></div>
            <div><dt>App env</dt><dd><?= e($appEnv) ?></dd></div>
            <div><dt>Timezone</dt><dd><?= e($timezone) ?></dd></div>
        </dl>
    </article>

    <article class="card">
        <h2>What exists</h2>
        <ul class="checks">
            <li>Front controller and router</li>
            <li>PDO connection factory</li>
            <li>Session, CSRF and view layer</li>
            <li>Role folders for Auth, User, Technician and Admin</li>
        </ul>
    </article>

    <article class="card">
        <h2>Next</h2>
        <ol class="checks">
            <li>Login, lockout and password reset</li>
            <li>Ticket creation and ticket records</li>
            <li>Technician queue and resolution</li>
        </ol>
    </article>
</section>
