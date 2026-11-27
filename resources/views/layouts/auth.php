<?php

declare(strict_types=1);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Sign in') ?> &middot; <?= e(config('app.name', 'TRETS')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="auth-body">
<div class="auth-split">
    <aside class="auth-brand">
        <a class="sidebar__brand" href="<?= e(url('/')) ?>">
            <span class="brand-mark">T</span>
            <span>
                <strong>TRETS</strong>
                <small>Ticket reporting tracking system</small>
            </span>
        </a>

        <div>
            <h1>Every issue, tracked to resolution.</h1>
            <p class="auth-lede">
                One place for users to report, technicians to resolve, and
                administrators to see the whole picture.
            </p>

            <ul class="auth-points">
                <li>
                    <span class="check">&#10003;</span>
                    <div>
                        <strong>Report in seconds</strong>
                        <span>Choose your system and issue type — no email chains.</span>
                    </div>
                </li>
                <li>
                    <span class="check">&#10003;</span>
                    <div>
                        <strong>Status you can trust</strong>
                        <span>Open, In progress, Resolved — visible to everyone involved.</span>
                    </div>
                </li>
                <li>
                    <span class="check">&#10003;</span>
                    <div>
                        <strong>An audit trail by default</strong>
                        <span>Every action is logged and exportable.</span>
                    </div>
                </li>
            </ul>
        </div>

        <p class="auth-brand__foot">JT Solution Enterprise &middot; Semester 1 2026/2027</p>
    </aside>

    <main class="auth-panel">
        <div class="auth-panel__inner">
            <?php require BASE_PATH . '/resources/views/partials/flash.php'; ?>
            <?= $content ?>
        </div>
        <p class="auth-panel__foot">TRETS &middot; Ticket Reporting Tracking System</p>
    </main>
</div>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
