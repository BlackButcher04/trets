<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;

/**
 * TRETS_05 visibility: creator, the assigned technician, or an admin.
 */
final class TicketAccess
{
    /**
     * @param  array<string, mixed>  $ticket
     */
    public static function canView(array $ticket): bool
    {
        $user = Auth::user();

        if ($user === null) {
            return false;
        }

        if (($user['role'] ?? '') === 'ADMIN') {
            return true;
        }

        if ((int) ($ticket['created_by_user_id'] ?? 0) === (int) $user['user_id']) {
            return true;
        }

        if (($user['role'] ?? '') === 'TECHNICIAN') {
            if (($ticket['assigned_tech_id'] ?? null) !== null) {
                return (int) $ticket['assigned_tech_id'] === (int) $user['user_id'];
            }

            // Unassigned tickets are visible to every technician so one can accept it.
            return ($ticket['ticket_status'] ?? '') === 'OPEN';
        }

        return false;
    }
}
