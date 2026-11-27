<?php

declare(strict_types=1);

use App\Enums\TicketStatus;

$ticketStatus = TicketStatus::fromValue((string) ($status ?? 'OPEN'));
?>
<span class="status status--<?= e($ticketStatus->tone()) ?>"><?= e($ticketStatus->label()) ?></span>
