<?php

declare(strict_types=1);

use App\Controllers\Admin\ActionLogController as AdminActionLogController;
use App\Controllers\Admin\AdministratorController as AdminAdministratorController;
use App\Controllers\Admin\ConfigurationController as AdminConfigurationController;
use App\Controllers\Admin\DashboardController as AdminDashboard;
use App\Controllers\Admin\DeploymentController as AdminDeploymentController;
use App\Controllers\Admin\IssueTypeController as AdminIssueTypeController;
use App\Controllers\Admin\RegistrationController as AdminRegistrationController;
use App\Controllers\Admin\ServerController as AdminServerController;
use App\Controllers\Admin\SystemController as AdminSystemController;
use App\Controllers\Admin\TechnicianController as AdminTechnicianController;
use App\Controllers\Admin\UserController as AdminUserController;
use App\Controllers\Auth\ForgotPasswordController;
use App\Controllers\Auth\LoginController;
use App\Controllers\Auth\SetPasswordController;
use App\Controllers\HealthController;
use App\Controllers\HomeController;
use App\Controllers\ProfileController;
use App\Controllers\Technician\QueueController;
use App\Controllers\Technician\ServerController as TechnicianServerController;
use App\Controllers\Technician\SystemController as TechnicianSystemController;
use App\Controllers\Technician\TicketController as TechnicianTicketController;
use App\Controllers\Technician\TicketExportController as TechnicianTicketExportController;
use App\Controllers\User\DashboardController as UserDashboard;
use App\Controllers\User\TicketController;
use App\Controllers\User\TicketExportController as UserTicketExportController;
use App\Middleware\AuthMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\PasswordChangeMiddleware;
use App\Middleware\RoleMiddleware;

/*
 * Route table
 * -----------
 * ['METHOD', '/path/{param}', [Controller::class, 'method'], [middleware, ...]]
 *
 * A middleware entry is either Class::class or [Class::class, 'argument'].
 * The planned routes for the remaining screens are documented in docs/routes.md.
 */
return [
    ['GET', '/', [HomeController::class, 'index'], []],
    ['GET', '/health', [HealthController::class, 'index'], []],

    // Authentication - TRETS_01
    ['GET', '/login', [LoginController::class, 'show'], [GuestMiddleware::class]],
    ['POST', '/login', [LoginController::class, 'store'], [GuestMiddleware::class]],
    ['POST', '/logout', [LoginController::class, 'destroy'], [AuthMiddleware::class]],

    ['GET', '/forgot-password', [ForgotPasswordController::class, 'show'], [GuestMiddleware::class]],
    ['POST', '/forgot-password', [ForgotPasswordController::class, 'send'], [GuestMiddleware::class]],

    ['GET', '/password/set', [SetPasswordController::class, 'show'], [AuthMiddleware::class]],
    ['POST', '/password/set', [SetPasswordController::class, 'update'], [AuthMiddleware::class]],

    // Profile - TRETS_03
    ['GET', '/profile', [ProfileController::class, 'edit'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
    ]],
    ['POST', '/profile', [ProfileController::class, 'update'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
    ]],
    ['POST', '/profile/password', [ProfileController::class, 'password'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
    ]],

    // Tickets - TRETS_02 / TRETS_05
    ['GET', '/tickets', [TicketController::class, 'index'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'USER'],
    ]],
    ['GET', '/tickets/create', [TicketController::class, 'create'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'USER'],
    ]],
    ['POST', '/tickets', [TicketController::class, 'store'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'USER'],
    ]],
    ['GET', '/tickets/{ticket}', [TicketController::class, 'show'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
    ]],
    ['GET', '/tickets/{ticket}/download', [UserTicketExportController::class, 'download'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
    ]],
    ['GET', '/tickets/{ticket}/attachments/{attachment}', [TicketController::class, 'downloadAttachment'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
    ]],

    // Role landing pages (shells until the feature steps)
    ['GET', '/dashboard', [UserDashboard::class, 'index'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'USER'],
    ]],
    // Technician - TRETS_04
    ['GET', '/technician/queue', [QueueController::class, 'index'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'TECHNICIAN'],
    ]],
    ['GET', '/technician/tickets/{ticket}', [TechnicianTicketController::class, 'show'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'TECHNICIAN'],
    ]],
    ['GET', '/technician/tickets/{ticket}/download', [TechnicianTicketExportController::class, 'download'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'TECHNICIAN'],
    ]],
    ['POST', '/technician/tickets/{ticket}/accept', [TechnicianTicketController::class, 'accept'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'TECHNICIAN'],
    ]],
    ['POST', '/technician/tickets/{ticket}/resolve', [TechnicianTicketController::class, 'resolve'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'TECHNICIAN'],
    ]],
    ['GET', '/technician/tickets/{ticket}/attachments/{attachment}', [TechnicianTicketController::class, 'downloadAttachment'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'TECHNICIAN'],
    ]],
    ['GET', '/technician/systems', [TechnicianSystemController::class, 'index'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'TECHNICIAN'],
    ]],
    ['GET', '/technician/servers', [TechnicianServerController::class, 'index'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'TECHNICIAN'],
    ]],
    ['GET', '/admin', [AdminDashboard::class, 'index'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['GET', '/admin/action-log', [AdminActionLogController::class, 'index'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['GET', '/admin/action-log/download', [AdminActionLogController::class, 'download'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['GET', '/admin/users', [AdminUserController::class, 'index'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['GET', '/admin/users/create', [AdminUserController::class, 'create'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['POST', '/admin/users', [AdminUserController::class, 'store'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['GET', '/admin/users/{id}/edit', [AdminUserController::class, 'edit'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['POST', '/admin/users/{id}', [AdminUserController::class, 'update'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],

    ['GET', '/admin/technicians', [AdminTechnicianController::class, 'index'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['GET', '/admin/technicians/create', [AdminTechnicianController::class, 'create'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['POST', '/admin/technicians', [AdminTechnicianController::class, 'store'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['GET', '/admin/technicians/{id}/edit', [AdminTechnicianController::class, 'edit'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['POST', '/admin/technicians/{id}', [AdminTechnicianController::class, 'update'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],

    ['GET', '/admin/admins', [AdminAdministratorController::class, 'index'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['GET', '/admin/admins/create', [AdminAdministratorController::class, 'create'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['POST', '/admin/admins', [AdminAdministratorController::class, 'store'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['GET', '/admin/admins/{id}/edit', [AdminAdministratorController::class, 'edit'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['POST', '/admin/admins/{id}', [AdminAdministratorController::class, 'update'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],

    ['GET', '/admin/systems', [AdminSystemController::class, 'index'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['GET', '/admin/systems/create', [AdminSystemController::class, 'create'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['POST', '/admin/systems', [AdminSystemController::class, 'store'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['GET', '/admin/systems/{id}/edit', [AdminSystemController::class, 'edit'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['POST', '/admin/systems/{id}', [AdminSystemController::class, 'update'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],

    ['GET', '/admin/servers', [AdminServerController::class, 'index'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['GET', '/admin/servers/create', [AdminServerController::class, 'create'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['POST', '/admin/servers', [AdminServerController::class, 'store'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['GET', '/admin/servers/{id}/edit', [AdminServerController::class, 'edit'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['POST', '/admin/servers/{id}', [AdminServerController::class, 'update'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],

    ['GET', '/admin/deployments', [AdminDeploymentController::class, 'index'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['GET', '/admin/deployments/create', [AdminDeploymentController::class, 'create'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['POST', '/admin/deployments', [AdminDeploymentController::class, 'store'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['GET', '/admin/deployments/{id}/edit', [AdminDeploymentController::class, 'edit'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['POST', '/admin/deployments/{id}', [AdminDeploymentController::class, 'update'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],

    ['GET', '/admin/issue-types', [AdminIssueTypeController::class, 'index'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['GET', '/admin/issue-types/create', [AdminIssueTypeController::class, 'create'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['POST', '/admin/issue-types', [AdminIssueTypeController::class, 'store'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['GET', '/admin/issue-types/{id}/edit', [AdminIssueTypeController::class, 'edit'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['POST', '/admin/issue-types/{id}', [AdminIssueTypeController::class, 'update'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],

    ['GET', '/admin/registrations', [AdminRegistrationController::class, 'index'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['GET', '/admin/registrations/create', [AdminRegistrationController::class, 'create'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['POST', '/admin/registrations', [AdminRegistrationController::class, 'store'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['GET', '/admin/registrations/{id}/edit', [AdminRegistrationController::class, 'edit'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['POST', '/admin/registrations/{id}', [AdminRegistrationController::class, 'update'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],

    ['GET', '/admin/configuration', [AdminConfigurationController::class, 'edit'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
    ['POST', '/admin/configuration', [AdminConfigurationController::class, 'update'], [
        AuthMiddleware::class,
        PasswordChangeMiddleware::class,
        [RoleMiddleware::class, 'ADMIN'],
    ]],
];
