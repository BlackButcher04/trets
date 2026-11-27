<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\Configuration;
use App\Services\ActionLogger;

final class ConfigurationController
{
    public function edit(Request $request): void
    {
        echo View::render('admin/configuration/edit', [
            'title' => 'Configuration',
            'config' => Configuration::all(),
            'priorities' => Configuration::priorities(),
        ]);
    }

    public function update(Request $request): void
    {
        if (! Csrf::check($request->input(Csrf::FIELD))) {
            abort(419, 'Your session expired. Please try again.');
        }

        $errors = [];
        $hours = [];
        $slaInput = (array) $request->input('sla', []);

        foreach (Configuration::priorities() as $priority) {
            $priorityId = (int) $priority['priority_id'];
            $value = isset($slaInput[$priorityId]) ? (int) $slaInput[$priorityId] : 0;

            if ($value < 1 || $value > 240) {
                $errors[] = 'The SLA for ' . $priority['priority_name'] . ' must be between 1 and 240 hours.';
            }

            $hours[$priorityId] = $value;
        }

        $autoClose = (int) $request->input('auto_close_days', 0);

        if ($autoClose < 1 || $autoClose > 365) {
            $errors[] = 'Auto-close days must be between 1 and 365.';
        }

        $maxMb = (int) $request->input('attachment_max_mb', 0);

        if ($maxMb < 1 || $maxMb > 100) {
            $errors[] = 'The attachment limit must be between 1 and 100 MB.';
        }

        $telegramEnabled = $request->input('telegram_enabled') !== null;
        $telegramToken = $request->string('telegram_bot_token');
        $telegramChat = $request->string('telegram_chat_id');

        if ($telegramEnabled && ($telegramToken === '' || $telegramChat === '')) {
            $errors[] = 'Telegram needs a bot token and a chat ID before it can be enabled.';
        }

        $mailEnabled = $request->input('mail_enabled') !== null;
        $mailHost = $request->string('mail_host');
        $mailPort = (int) $request->input('mail_port', 0);
        $mailFrom = $request->string('mail_from');

        if ($mailEnabled) {
            if ($mailHost === '') {
                $errors[] = 'Mail needs an SMTP host before it can be enabled.';
            }

            if ($mailPort < 1 || $mailPort > 65535) {
                $errors[] = 'The mail port must be between 1 and 65535.';
            }

            if (filter_var($mailFrom, FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = 'The sender address must be a valid email address.';
            }
        }

        if ($errors !== []) {
            Session::flash('error', implode(' ', $errors));
            redirect(url('admin/configuration'));
        }

        Configuration::updateSla($hours);
        Configuration::setMany([
            'ticket.auto_close_days' => (string) $autoClose,
            'ticket.attachment_max_mb' => (string) $maxMb,
            'notification.telegram.enabled' => $telegramEnabled ? '1' : '0',
            'notification.telegram.bot_token' => $telegramToken !== '' ? $telegramToken : null,
            'notification.telegram.default_chat_id' => $telegramChat !== '' ? $telegramChat : null,
            'notification.mail.enabled' => $mailEnabled ? '1' : '0',
            'mail.host' => $mailHost !== '' ? $mailHost : null,
            'mail.port' => (string) $mailPort,
            'mail.from_address' => $mailFrom !== '' ? $mailFrom : null,
        ], (int) Auth::id());

        ActionLogger::record(
            (int) Auth::id(),
            'ADMIN',
            'CONFIG_UPDATE',
            'CONFIGURATION',
            'Updated SLA, ticket and notification settings.'
        );

        Session::flash('status', 'Configuration saved.');
        redirect(url('admin/configuration'));
    }
}
