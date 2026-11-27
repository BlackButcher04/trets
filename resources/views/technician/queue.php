<?php

declare(strict_types=1);
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Technician</p>
        <h1>Ticket queue</h1>
    </div>
</div>

<div class="tabs" data-tabs>
    <button class="tab is-active" type="button" data-tab="available">
        Available (<?= e((string) count($available)) ?>)
    </button>
    <button class="tab" type="button" data-tab="mine">
        Mine (<?= e((string) count($mine)) ?>)
    </button>
</div>

<section class="queue-panel" data-panel="available">
    <?php
    $rows = $available;
    $showStatus = false;
    $emptyTitle = 'No tickets waiting';
    $emptyText = 'Every open ticket has already been accepted.';
    require BASE_PATH . '/resources/views/technician/partials/queue-table.php';
    ?>
</section>

<section class="queue-panel" data-panel="mine">
    <?php
    $rows = $mine;
    $showStatus = true;
    $emptyTitle = 'Nothing assigned to you';
    $emptyText = 'Accept a ticket from the Available tab to start working on it.';
    require BASE_PATH . '/resources/views/technician/partials/queue-table.php';
    ?>
</section>
