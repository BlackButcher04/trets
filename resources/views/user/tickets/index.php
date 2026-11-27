<?php

declare(strict_types=1);

use App\Enums\TicketStatus;
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Ticket record</p>
        <h1>My tickets</h1>
        <p class="muted">
            <?= e((string) $total) ?> ticket<?= $total === 1 ? '' : 's' ?>
            <?php if ($statusFilter !== null): ?>
                &middot; <?= e(TicketStatus::fromValue($statusFilter)->label()) ?>
            <?php endif; ?>
        </p>
    </div>
    <a class="btn btn--primary" href="<?= e(url('tickets/create')) ?>">Create ticket</a>
</div>

<form class="filters" method="get" action="<?= e(url('tickets')) ?>">
    <label class="field field--inline">
        <span>Status</span>
        <select name="status" onchange="this.form.submit()">
            <option value="">All statuses</option>
            <?php foreach (TicketStatus::cases() as $case): ?>
                <option value="<?= e($case->value) ?>"<?= $statusFilter === $case->value ? ' selected' : '' ?>>
                    <?= e($case->label()) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <noscript><button class="btn" type="submit">Filter</button></noscript>
</form>

<?php if ($tickets === []): ?>
    <div class="card empty-state">
        <h2>No tickets <?= $statusFilter !== null ? 'with that status' : 'yet' ?></h2>
        <p class="muted">When you report a problem it will appear here.</p>
        <a class="btn btn--primary" href="<?= e(url('tickets/create')) ?>">Create a ticket</a>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Ticket</th>
                    <th>Title</th>
                    <th>System</th>
                    <th>Issue type</th>
                    <th>Status</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tickets as $ticket): ?>
                    <?php $status = $ticket['ticket_status']; ?>
                    <tr>
                        <td>
                            <a class="ticket-id" href="<?= e(url('tickets/' . $ticket['ticket_id'])) ?>">
                                <?= e($ticket['ticket_id']) ?>
                            </a>
                        </td>
                        <td><?= e($ticket['ticket_title']) ?></td>
                        <td><?= e($ticket['system_name']) ?></td>
                        <td><?= e($ticket['issue_name']) ?></td>
                        <td><?php require BASE_PATH . '/resources/views/partials/status-badge.php'; ?></td>
                        <td class="muted"><?= e(format_datetime($ticket['ticket_create_date'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php require BASE_PATH . '/resources/views/partials/pagination.php'; ?>
<?php endif; ?>
