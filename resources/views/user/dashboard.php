<?php

declare(strict_types=1);

use App\Core\Auth;

$user = Auth::user();
?>
<div class="page-head">
    <div>
        <p class="eyebrow">User dashboard</p>
        <h1>Welcome, <?= e($user['name'] ?? '') ?></h1>
    </div>
    <a class="btn btn--primary" href="<?= e(url('tickets/create')) ?>">Create ticket</a>
</div>

<section class="grid stats" aria-label="Ticket counts">
    <article class="card stat">
        <p class="stat__label">Open</p>
        <p class="stat__value"><?= e((string) $counts['open']) ?></p>
    </article>
    <article class="card stat">
        <p class="stat__label">In progress</p>
        <p class="stat__value"><?= e((string) $counts['in_progress']) ?></p>
    </article>
    <article class="card stat">
        <p class="stat__label">Resolved</p>
        <p class="stat__value"><?= e((string) $counts['resolved']) ?></p>
    </article>
    <article class="card stat">
        <p class="stat__label">All tickets</p>
        <p class="stat__value"><?= e((string) $counts['total']) ?></p>
    </article>
</section>

<section class="card">
    <div class="page-head page-head--tight">
        <h2>Recent tickets</h2>
        <a href="<?= e(url('tickets')) ?>">View all</a>
    </div>

    <?php if ($recent === []): ?>
        <p class="muted">You have not created a ticket yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Ticket</th>
                        <th>Title</th>
                        <th>System</th>
                        <th>Status</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent as $ticket): ?>
                        <?php $status = $ticket['ticket_status']; ?>
                        <tr>
                            <td>
                                <a class="ticket-id" href="<?= e(url('tickets/' . $ticket['ticket_id'])) ?>">
                                    <?= e($ticket['ticket_id']) ?>
                                </a>
                            </td>
                            <td><?= e($ticket['ticket_title']) ?></td>
                            <td><?= e($ticket['system_name']) ?></td>
                            <td><?php require BASE_PATH . '/resources/views/partials/status-badge.php'; ?></td>
                            <td class="muted"><?= e(format_datetime($ticket['ticket_create_date'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<form class="signout" method="post" action="<?= e(url('logout')) ?>">
    <?= csrf_field() ?>
    <button class="btn" type="submit">Sign out</button>
</form>
