# Route map

`routes/web.php` is the source of truth. This file records what exists and what
the screens in the Figma handoff will need.

Middleware notation: `auth`, `guest`, `password.change`, `role:USER` etc. map to
the classes in `app/Middleware`.

## Implemented — steps 2–4

| Method | Path | Handler | Middleware | Screen | Use case |
|---|---|---|---|---|---|
| GET | `/` | `HomeController@index` | - | - | Redirects by session |
| GET | `/health` | `HealthController@index` | - | - | JSON health check |
| GET | `/login` | `LoginController@show` | guest | S-01 | TRETS_01 |
| POST | `/login` | `LoginController@store` | guest | S-01 | TRETS_01 |
| POST | `/logout` | `LoginController@destroy` | auth | - | TRETS_01 |
| GET | `/forgot-password` | `ForgotPasswordController@show` | guest | S-02 | TRETS_01 A-1 |
| POST | `/forgot-password` | `ForgotPasswordController@send` | guest | S-02 | TRETS_01 A-1 |
| GET | `/password/set` | `SetPasswordController@show` | auth | S-03 | TRETS_01 A-1 |
| POST | `/password/set` | `SetPasswordController@update` | auth | S-03 | TRETS_01 A-1 |
| GET | `/profile` | `ProfileController@edit` | auth, password.change | U-05 | TRETS_03 |
| POST | `/profile` | `ProfileController@update` | auth, password.change | U-05 | TRETS_03 |
| POST | `/profile/password` | `ProfileController@password` | auth, password.change | U-05 | TRETS_03 |
| GET | `/dashboard` | `User\DashboardController@index` | auth, password.change, role:USER | U-01 | TRETS_05 |
| GET | `/tickets` | `User\TicketController@index` | auth, password.change, role:USER | U-04 | TRETS_05 |
| GET | `/tickets/create` | `User\TicketController@create` | auth, password.change, role:USER | U-02 | TRETS_02 |
| POST | `/tickets` | `User\TicketController@store` | auth, password.change, role:USER | U-02 | TRETS_02 |
| GET | `/tickets/{ticket}` | `User\TicketController@show` | auth, password.change | U-03 | TRETS_05 |
| GET | `/tickets/{ticket}/download` | `User\TicketExportController@download` | auth, password.change | U-03 | TRETS_05 A-1 |
| GET | `/tickets/{ticket}/attachments/{attachment}` | `User\TicketController@downloadAttachment` | auth, password.change | U-03 | TRETS_05 |
| GET | `/technician/queue` | `Technician\QueueController@index` | auth, password.change, role:TECHNICIAN | T-01 | TRETS_04 |
| GET | `/technician/tickets/{ticket}` | `Technician\TicketController@show` | auth, password.change, role:TECHNICIAN | T-02 | TRETS_04 |
| GET | `/technician/tickets/{ticket}/download` | `Technician\TicketExportController@download` | auth, password.change, role:TECHNICIAN | T-03 | TRETS_05 A-1 |
| POST | `/technician/tickets/{ticket}/accept` | `Technician\TicketController@accept` | auth, password.change, role:TECHNICIAN | T-02 | TRETS_04 |
| POST | `/technician/tickets/{ticket}/resolve` | `Technician\TicketController@resolve` | auth, password.change, role:TECHNICIAN | T-03 | TRETS_04 |
| GET | `/technician/tickets/{ticket}/attachments/{attachment}` | `Technician\TicketController@downloadAttachment` | auth, password.change, role:TECHNICIAN | T-02/T-03 | TRETS_04 |
| GET | `/technician/systems` | `Technician\SystemController@index` | auth, password.change, role:TECHNICIAN | A-04 (read-only) | TRETS_08 |
| GET | `/technician/servers` | `Technician\ServerController@index` | auth, password.change, role:TECHNICIAN | A-03 (read-only) | TRETS_09 |
| GET | `/admin` | `Admin\DashboardController@index` | auth, password.change, role:ADMIN | A-01 | TRETS_11 |
| GET | `/admin/action-log` | `Admin\ActionLogController@index` | auth, password.change, role:ADMIN | A-07 | TRETS_11 |
| GET | `/admin/action-log/download` | `Admin\ActionLogController@download` | auth, password.change, role:ADMIN | A-07 | TRETS_11 A-1 |
| GET | `/admin/users` | `Admin\UserController@index` | auth, password.change, role:ADMIN | A-06 | TRETS_06 |
| GET | `/admin/users/create` | `Admin\UserController@create` | auth, password.change, role:ADMIN | F-06 | TRETS_06 |
| POST | `/admin/users` | `Admin\UserController@store` | auth, password.change, role:ADMIN | F-06 | TRETS_06 |
| GET | `/admin/users/{id}/edit` | `Admin\UserController@edit` | auth, password.change, role:ADMIN | F-06 | TRETS_06 |
| POST | `/admin/users/{id}` | `Admin\UserController@update` | auth, password.change, role:ADMIN | F-06 | TRETS_06 |
| GET | `/admin/technicians` | `Admin\TechnicianController@index` | auth, password.change, role:ADMIN | A-05 | TRETS_07 |
| GET | `/admin/technicians/create` | `Admin\TechnicianController@create` | auth, password.change, role:ADMIN | F-05 | TRETS_07 |
| POST | `/admin/technicians` | `Admin\TechnicianController@store` | auth, password.change, role:ADMIN | F-05 | TRETS_07 |
| GET | `/admin/technicians/{id}/edit` | `Admin\TechnicianController@edit` | auth, password.change, role:ADMIN | F-05 | TRETS_07 |
| POST | `/admin/technicians/{id}` | `Admin\TechnicianController@update` | auth, password.change, role:ADMIN | F-05 | TRETS_07 |
| GET | `/admin/admins` | `Admin\AdministratorController@index` | auth, password.change, role:ADMIN | A-08 | TRETS_06 |
| GET | `/admin/admins/create` | `Admin\AdministratorController@create` | auth, password.change, role:ADMIN | F-07 | TRETS_06 |
| POST | `/admin/admins` | `Admin\AdministratorController@store` | auth, password.change, role:ADMIN | F-07 | TRETS_06 |
| GET | `/admin/admins/{id}/edit` | `Admin\AdministratorController@edit` | auth, password.change, role:ADMIN | F-07 | TRETS_06 |
| POST | `/admin/admins/{id}` | `Admin\AdministratorController@update` | auth, password.change, role:ADMIN | F-07 | TRETS_06 |
| GET | `/admin/systems` | `Admin\SystemController@index` | auth, password.change, role:ADMIN | A-04 | TRETS_08 |
| GET | `/admin/systems/create` | `Admin\SystemController@create` | auth, password.change, role:ADMIN | F-01 | TRETS_08 |
| POST | `/admin/systems` | `Admin\SystemController@store` | auth, password.change, role:ADMIN | F-01 | TRETS_08 |
| GET | `/admin/systems/{id}/edit` | `Admin\SystemController@edit` | auth, password.change, role:ADMIN | F-01 | TRETS_08 |
| POST | `/admin/systems/{id}` | `Admin\SystemController@update` | auth, password.change, role:ADMIN | F-01 | TRETS_08 |
| GET | `/admin/servers` | `Admin\ServerController@index` | auth, password.change, role:ADMIN | A-03 | TRETS_09 |
| GET | `/admin/servers/create` | `Admin\ServerController@create` | auth, password.change, role:ADMIN | F-02 | TRETS_09 |
| POST | `/admin/servers` | `Admin\ServerController@store` | auth, password.change, role:ADMIN | F-02 | TRETS_09 |
| GET | `/admin/servers/{id}/edit` | `Admin\ServerController@edit` | auth, password.change, role:ADMIN | F-02 | TRETS_09 |
| POST | `/admin/servers/{id}` | `Admin\ServerController@update` | auth, password.change, role:ADMIN | F-02 | TRETS_09 |
| GET | `/admin/deployments` | `Admin\DeploymentController@index` | auth, password.change, role:ADMIN | F-03 | TRETS_08 / TRETS_09 |
| GET | `/admin/deployments/create` | `Admin\DeploymentController@create` | auth, password.change, role:ADMIN | F-03 | TRETS_08 / TRETS_09 |
| POST | `/admin/deployments` | `Admin\DeploymentController@store` | auth, password.change, role:ADMIN | F-03 | TRETS_08 / TRETS_09 |
| GET | `/admin/deployments/{id}/edit` | `Admin\DeploymentController@edit` | auth, password.change, role:ADMIN | F-03 | TRETS_08 / TRETS_09 |
| POST | `/admin/deployments/{id}` | `Admin\DeploymentController@update` | auth, password.change, role:ADMIN | F-03 | TRETS_08 / TRETS_09 |
| GET | `/admin/issue-types` | `Admin\IssueTypeController@index` | auth, password.change, role:ADMIN | F-04 | TRETS_10 |
| GET | `/admin/issue-types/create` | `Admin\IssueTypeController@create` | auth, password.change, role:ADMIN | F-04 | TRETS_10 |
| POST | `/admin/issue-types` | `Admin\IssueTypeController@store` | auth, password.change, role:ADMIN | F-04 | TRETS_10 |
| GET | `/admin/issue-types/{id}/edit` | `Admin\IssueTypeController@edit` | auth, password.change, role:ADMIN | F-04 | TRETS_10 |
| POST | `/admin/issue-types/{id}` | `Admin\IssueTypeController@update` | auth, password.change, role:ADMIN | F-04 | TRETS_10 |
| GET | `/admin/registrations` | `Admin\RegistrationController@index` | auth, password.change, role:ADMIN | F-08 | TRETS_02 |
| GET | `/admin/registrations/create` | `Admin\RegistrationController@create` | auth, password.change, role:ADMIN | F-08 | TRETS_02 |
| POST | `/admin/registrations` | `Admin\RegistrationController@store` | auth, password.change, role:ADMIN | F-08 | TRETS_02 |
| GET | `/admin/registrations/{id}/edit` | `Admin\RegistrationController@edit` | auth, password.change, role:ADMIN | F-08 | TRETS_02 |
| POST | `/admin/registrations/{id}` | `Admin\RegistrationController@update` | auth, password.change, role:ADMIN | F-08 | TRETS_02 |
| GET | `/admin/configuration` | `Admin\ConfigurationController@edit` | auth, password.change, role:ADMIN | A-02 | TRETS_10 |
| POST | `/admin/configuration` | `Admin\ConfigurationController@update` | auth, password.change, role:ADMIN | A-02 | TRETS_10 |

Account screens are split by role, one page each: **A-06 `/admin/users`** lists
customer (`USER`) accounts only, **A-05 `/admin/technicians`** lists technicians, and
**A-08 `/admin/admins`** lists administrators. Each page creates and edits its own
role; none of them can create another role.

