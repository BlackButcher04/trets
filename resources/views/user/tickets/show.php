<?php

declare(strict_types=1);

/** @var array<string, mixed> $ticket */
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Ticket record</p>
        <h1><?= e($ticket['ticket_id']) ?></h1>
    </div>
    <div class="actions">
        <a class="btn" href="<?= e(url('tickets/' . $ticket['ticket_id'] . '/download?format=xls')) ?>">Excel</a>
        <a class="btn" href="<?= e(url('tickets/' . $ticket['ticket_id'] . '/download?format=pdf')) ?>">PDF</a>
        <a class="btn" href="<?= e(url('tickets')) ?>">Back to my tickets</a>
    </div>
</div>

<section class="card">
    <div class="ticket-head">
        <div>
            <h2><?= e($ticket['ticket_title']) ?></h2>
            <p class="muted">
                Created <?= e(format_datetime($ticket['ticket_create_date'])) ?>
                by <?= e($ticket['created_by_name']) ?>
            </p>
        </div>
        <?php $status = $ticket['ticket_status']; ?>
        <?php require BASE_PATH . '/resources/views/partials/status-badge.php'; ?>
    </div>

    <dl class="meta-grid">
        <div><dt>System</dt><dd><?= e($ticket['system_name']) ?></dd></div>
        <div><dt>Issue type</dt><dd><?= e($ticket['issue_name']) ?></dd></div>
        <div>
            <dt>Priority</dt>
            <dd><?= e($ticket['priority_name']) ?> (<?= e((string) $ticket['sla_hours']) ?> h SLA)</dd>
        </div>
        <div>
            <dt>Assigned technician</dt>
            <dd><?= e($ticket['assigned_tech_name'] ?? 'Unassigned') ?></dd>
        </div>
    </dl>

    <h3>Description</h3>
    <div class="prose"><?= nl2br(e($ticket['description'])) ?></div>

    <?php if (($ticket['resolved_notes'] ?? null) !== null): ?>
        <h3>Resolution</h3>
        <div class="prose"><?= nl2br(e($ticket['resolved_notes'])) ?></div>
    <?php endif; ?>
</section>

<section class="card">
    <h2>Attachments</h2>

    <?php if ($attachments === []): ?>
        <p class="muted">No attachments were uploaded.</p>
    <?php else: ?>
        <ul class="attachment-list">
            <?php foreach ($attachments as $attachment): ?>
                <li>
                    <a href="<?= e(url('tickets/' . $ticket['ticket_id'] . '/attachments/' . $attachment['attachment_id'])) ?>">
                        <?= e($attachment['file_name']) ?>
                    </a>
                    <span class="muted">
                        <?= e($attachment['file_type']) ?>
                        &middot; <?= e(format_bytes((int) $attachment['file_size_bytes'])) ?>
                        &middot; <?= e(format_datetime($attachment['uploaded_at'])) ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section class="card">
    <h2>Timeline</h2>
    <ol class="timeline">
        <li>
            <span>Created</span>
            <time><?= e(format_datetime($ticket['ticket_create_date'])) ?></time>
        </li>
        <?php if (($ticket['ticket_resolve_date'] ?? null) !== null): ?>
            <li>
                <span>Resolved</span>
                <time><?= e(format_datetime($ticket['ticket_resolve_date'])) ?></time>
            </li>
        <?php endif; ?>
        <?php if (($ticket['ticket_close_date'] ?? null) !== null): ?>
            <li>
                <span>Closed</span>
                <time><?= e(format_datetime($ticket['ticket_close_date'])) ?></time>
            </li>
        <?php endif; ?>
    </ol>
</section>
