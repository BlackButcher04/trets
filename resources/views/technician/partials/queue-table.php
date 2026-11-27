<?php

declare(strict_types=1);

/** @var list<array<string, mixed>> $rows @var bool $showStatus @var string $emptyTitle @var string $emptyText */
?>
<?php if ($rows === []): ?>
    <div class="card empty-state">
        <h2><?= e($emptyTitle) ?></h2>
        <p class="muted"><?= e($emptyText) ?></p>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Ticket</th>
                    <th>Title</th>
                    <th>System</th>
                    <th>Priority</th>
                    <?php if ($showStatus): ?><th>Status</th><?php endif; ?>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>
                            <a class="ticket-id" href="<?= e(url('technician/tickets/' . $row['ticket_id'])) ?>">
                                <?= e($row['ticket_id']) ?>
                            </a>
                        </td>
                        <td><?= e($row['ticket_title']) ?></td>
                        <td><?= e($row['system_name']) ?></td>
                        <td><?= e($row['priority_name']) ?></td>
                        <?php if ($showStatus): ?>
                            <?php $status = $row['ticket_status']; ?>
                            <td><?php require BASE_PATH . '/resources/views/partials/status-badge.php'; ?></td>
                        <?php endif; ?>
                        <td class="muted"><?= e(format_datetime($row['ticket_create_date'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
