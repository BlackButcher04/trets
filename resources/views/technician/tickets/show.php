<?php

declare(strict_types=1);

/** @var array<string, mixed> $ticket @var bool $canAccept @var bool $canResolve */
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Technician</p>
        <h1><?= e($ticket['ticket_id']) ?></h1>
    </div>
    <div class="actions">
        <a class="btn" href="<?= e(url('technician/tickets/' . $ticket['ticket_id'] . '/download?format=xls')) ?>">Excel</a>
        <a class="btn" href="<?= e(url('technician/tickets/' . $ticket['ticket_id'] . '/download?format=pdf')) ?>">PDF</a>
        <a class="btn" href="<?= e(url('technician/queue')) ?>">Back to queue</a>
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
                    <a href="<?= e(url('technician/tickets/' . $ticket['ticket_id'] . '/attachments/' . $attachment['attachment_id'])) ?>">
                        <?= e($attachment['file_name']) ?>
                    </a>
                    <span class="muted">
                        <?= e($attachment['file_type']) ?>
                        &middot; <?= e(format_bytes((int) $attachment['file_size_bytes'])) ?>
                        &middot; <?= e($attachment['upload_stage'] === 'RESOLUTION' ? 'Resolution' : 'Creation') ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php if ($canAccept): ?>
    <section class="card">
        <h2>Accept this ticket</h2>
        <p class="muted">
            Accepting assigns the ticket to you and moves it to In Progress.
        </p>
        <form method="post" action="<?= e(url('technician/tickets/' . $ticket['ticket_id'] . '/accept')) ?>">
            <?= csrf_field() ?>
            <button class="btn btn--primary" type="submit">Accept this ticket</button>
        </form>
    </section>
<?php elseif ($canResolve): ?>
    <section class="card">
        <h2>Resolve ticket</h2>

        <form class="form" method="post"
              action="<?= e(url('technician/tickets/' . $ticket['ticket_id'] . '/resolve')) ?>"
              enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>

            <label class="field">
                <span>Solution</span>
                <textarea name="resolved_notes" rows="6" maxlength="2000" required
                          placeholder="What was wrong and what did you change?"></textarea>
                <span class="field__hint">Required, up to 2,000 characters.</span>
            </label>

            <label class="field">
                <span>Supporting documents (optional)</span>
                <input type="file" name="attachments[]" multiple
                       accept=".pdf,.docx,.xlsx,.jpg,.jpeg,.png">
                <span class="field__hint">
                    PDF, DOCX, XLSX, JPG or PNG. Maximum 10 MB per file.
                </span>
            </label>

            <div class="actions">
                <button class="btn btn--primary" type="submit">Resolve ticket</button>
            </div>
        </form>
    </section>
<?php endif; ?>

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
