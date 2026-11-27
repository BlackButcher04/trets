<?php

declare(strict_types=1);
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration</p>
        <h1>Overview</h1>
    </div>
</div>

<section class="grid stats" aria-label="System counts">
    <article class="card stat">
        <p class="stat__label">Users</p>
        <p class="stat__value"><?= e((string) $counts['users']) ?></p>
    </article>
    <article class="card stat">
        <p class="stat__label">Technicians</p>
        <p class="stat__value"><?= e((string) $counts['technicians']) ?></p>
    </article>
    <article class="card stat">
        <p class="stat__label">Systems</p>
        <p class="stat__value"><?= e((string) $counts['systems']) ?></p>
    </article>
    <article class="card stat">
        <p class="stat__label">Servers</p>
        <p class="stat__value"><?= e((string) $counts['servers']) ?></p>
    </article>
    <article class="card stat">
        <p class="stat__label">Open tickets</p>
        <p class="stat__value"><?= e((string) $counts['open_tickets']) ?></p>
    </article>
    <article class="card stat">
        <p class="stat__label">Resolved tickets</p>
        <p class="stat__value"><?= e((string) $counts['resolved_tickets']) ?></p>
    </article>
</section>

<section class="card">
    <h2>Quick actions</h2>
    <div class="actions">
        <a class="btn" href="<?= e(url('admin/users/create')) ?>">Add user</a>
        <a class="btn" href="<?= e(url('admin/technicians/create')) ?>">Add technician</a>
        <a class="btn" href="<?= e(url('admin/admins/create')) ?>">Add admin</a>
        <a class="btn" href="<?= e(url('admin/systems/create')) ?>">Add system</a>
        <a class="btn" href="<?= e(url('admin/servers/create')) ?>">Add server</a>
    </div>
</section>
