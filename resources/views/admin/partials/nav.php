<?php

declare(strict_types=1);
?>
<nav class="admin-nav" aria-label="Administration">
    <a href="<?= e(url('admin')) ?>">Overview</a>
    <a href="<?= e(url('admin/users')) ?>">Users</a>
    <a href="<?= e(url('admin/technicians')) ?>">Technicians</a>
    <a href="<?= e(url('admin/admins')) ?>">Admins</a>
    <a href="<?= e(url('admin/systems')) ?>">Systems</a>
    <a href="<?= e(url('admin/servers')) ?>">Servers</a>
    <a href="<?= e(url('admin/deployments')) ?>">Deployments</a>
    <a href="<?= e(url('admin/issue-types')) ?>">Issue types</a>
    <a href="<?= e(url('admin/registrations')) ?>">Registrations</a>
    <a href="<?= e(url('admin/configuration')) ?>">Configuration</a>
    <a href="<?= e(url('admin/action-log')) ?>">Action log</a>
</nav>
