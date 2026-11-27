<?php

declare(strict_types=1);

$cfg = static function (string $key, string $default = '') use ($config): string {
    $value = $config[$key] ?? $default;

    return e((string) $value);
};

$telegramEnabled = ($config['notification.telegram.enabled'] ?? '0') === '1';
$mailEnabled = ($config['notification.mail.enabled'] ?? '0') === '1';
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Administration</p>
        <h1>Configuration</h1>
        <p class="muted">SLA, ticket limits and notification channels (TRETS_10).</p>
    </div>
</div>

<?php require BASE_PATH . '/resources/views/admin/partials/nav.php'; ?>

<form class="form" method="post" action="<?= e(url('admin/configuration')) ?>" novalidate>
    <?= csrf_field() ?>

    <section class="card">
        <h2>SLA per priority</h2>
        <p class="muted">Between 1 and 240 hours. Applies to tickets created after saving.</p>

        <div class="form-grid">
            <?php foreach ($priorities as $priority): ?>
                <label class="field">
                    <span><?= e($priority['priority_name']) ?> (hours)</span>
                    <input type="number" name="sla[<?= e((string) $priority['priority_id']) ?>]"
                           min="1" max="240" required
                           value="<?= e((string) $priority['sla_hours']) ?>">
                </label>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="card">
        <h2>Ticket settings</h2>

        <div class="form-grid">
            <label class="field">
                <span>Auto-close after (days)</span>
                <input type="number" name="auto_close_days" min="1" max="365" required
                       value="<?= $cfg('ticket.auto_close_days', '7') ?>">
            </label>

            <label class="field">
                <span>Attachment limit (MB per file)</span>
                <input type="number" name="attachment_max_mb" min="1" max="100" required
                       value="<?= $cfg('ticket.attachment_max_mb', '10') ?>">
            </label>
        </div>
    </section>

    <section class="card">
        <h2>Telegram notifications</h2>

        <label class="checkbox">
            <input type="checkbox" name="telegram_enabled" value="1"<?= $telegramEnabled ? ' checked' : '' ?>>
            <span>Send new-ticket alerts through the Telegram bot</span>
        </label>

        <div class="form-grid">
            <label class="field">
                <span>Bot token</span>
                <input type="text" name="telegram_bot_token" value="<?= $cfg('notification.telegram.bot_token') ?>">
            </label>

            <label class="field">
                <span>Default chat ID</span>
                <input type="text" name="telegram_chat_id" value="<?= $cfg('notification.telegram.default_chat_id') ?>">
            </label>
        </div>
    </section>

    <section class="card">
        <h2>Mail notifications</h2>

        <label class="checkbox">
            <input type="checkbox" name="mail_enabled" value="1"<?= $mailEnabled ? ' checked' : '' ?>>
            <span>Send notifications through the Mailer</span>
        </label>

        <div class="form-grid">
            <label class="field">
                <span>SMTP host</span>
                <input type="text" name="mail_host" value="<?= $cfg('mail.host') ?>">
            </label>

            <label class="field">
                <span>SMTP port</span>
                <input type="number" name="mail_port" min="1" max="65535" value="<?= $cfg('mail.port', '587') ?>">
            </label>

            <label class="field">
                <span>Sender address</span>
                <input type="email" name="mail_from" value="<?= $cfg('mail.from_address') ?>">
            </label>
        </div>
    </section>

    <div class="actions">
        <button class="btn btn--primary" type="submit">Save configuration</button>
    </div>
</form>
