<?php

declare(strict_types=1);
?>
<?php require BASE_PATH . '/resources/views/partials/errors.php'; ?>

<?php if ($systems === []): ?>
    <div class="card empty-state">
        <h2>No registered systems</h2>
        <p class="muted">
            Your account is not registered for an active system yet. Contact the
            administrator to be registered before creating a ticket.
        </p>
    </div>
<?php else: ?>
    <form class="form card" method="post" action="<?= e(url('tickets')) ?>"
          enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>

        <div class="form-section">
            <div class="form-section__head">
                <h2>Ticket details</h2>
                <p>Tell us which system is affected and what went wrong.</p>
            </div>

            <label class="field">
                <span>Affected system</span>
                <select name="system_id" data-system-select required>
                    <option value="">Choose a system</option>
                    <?php foreach ($systems as $system): ?>
                        <option value="<?= e((string) $system['system_id']) ?>"
                            <?= (string) old('system_id') === (string) $system['system_id'] ? 'selected' : '' ?>>
                            <?= e($system['system_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="field">
                <span>Issue type</span>
                <select name="issue_id" data-issue-select required>
                    <option value="">Choose an issue type</option>
                    <?php foreach ($issueTypes as $issue): ?>
                        <option value="<?= e((string) $issue['issue_id']) ?>"
                                data-system="<?= e((string) $issue['system_id']) ?>"
                            <?= (string) old('issue_id') === (string) $issue['issue_id'] ? 'selected' : '' ?>>
                            <?= e($issue['issue_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="field">
                <span>Title</span>
                <input type="text" name="ticket_title" maxlength="150" required
                       value="<?= e(old('ticket_title')) ?>"
                       placeholder="Short summary of the problem">
            </label>

            <label class="field">
                <span>Description</span>
                <textarea name="description" rows="7" required
                          placeholder="What happened, when it started, and what you expected."><?= e(old('description')) ?></textarea>
            </label>
        </div>

        <div class="form-section">
            <div class="form-section__head">
                <h2>Attachments</h2>
                <p>Optional evidence — screenshots, logs or documents.</p>
            </div>

            <label class="field">
                <span>Supporting files</span>
                <input type="file" name="attachments[]" multiple
                       accept=".pdf,.docx,.xlsx,.jpg,.jpeg,.png">
                <span class="field__hint">
                    PDF, DOCX, XLSX, JPG or PNG. Maximum 10 MB per file.
                </span>
            </label>
        </div>

        <div class="actions">
            <button class="btn btn--primary" type="submit">Submit ticket</button>
            <a class="btn" href="<?= e(url('tickets')) ?>">Cancel</a>
        </div>
    </form>
<?php endif; ?>
