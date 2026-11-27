# Architecture

## Stack

| Layer | Choice |
|---|---|
| Language | PHP 8.2+ (running 8.4.27) |
| Framework | None - small PSR-4 application bootstrapped by `public/index.php` |
| Database | MariaDB 11.4 via PDO (prepared statements, exceptions, no emulation) |
| Views | Plain PHP templates, one layout per context |
| Front-end | Vanilla JS + hand-written CSS with custom-property tokens |
| Dependencies | Composer for autoload only; no runtime packages yet |

## Request lifecycle

1. `public/index.php` requires `app/bootstrap.php`.
2. Bootstrap defines `BASE_PATH`, loads the autoloader (Composer when installed,
   otherwise an equivalent PSR-4 fallback), reads `.env`, sets the timezone and
   installs the exception handler.
3. On web requests it sends the security headers and starts the session.
4. `routes/web.php` returns the route table.
5. `App\Core\Router` matches method + path, runs route middleware, then calls the
   controller with the `Request` and any `{param}` values.
6. The controller reads/writes through `Database`, then renders a view with
   `View::render()` (layout + view + partials).
7. Uncaught `HttpException` renders `errors/404` or `errors/500`; other throwables
   are logged to `storage/logs/app.log` and render `errors/500`.

## Folder responsibilities

| Path | Responsibility |
|---|---|
| `public/` | Web root. Front controller, `.htaccess`, CSS/JS/images. Nothing else is served. |
| `bin/` | CLI entry points (currently the auto-close job). |
| `app/Core/` | Framework primitives: Router, Request, Response, View, Session, Csrf, Auth, Database, Env, HttpException, Middleware contract. |
| `app/Controllers/` | One class per screen group, grouped by role (`Auth`, `User`, `Technician`, `Admin`). Thin: validate, call a service, render. |
| `app/Models/` | Table gateways. SQL lives here, always with prepared statements. |
| `app/Services/` | Business rules that span tables or have side effects (ticket creation, notifications, exports). |
| `app/Enums/` | Backed enums mirroring the database `ENUM` values. |
| `app/Middleware/` | Route guards (`AuthMiddleware`, `RoleMiddleware`) once auth exists. |
| `app/Support/` | Global helpers and small utilities. |
| `config/` | Plain PHP arrays: `app.php`, `database.php`. |
| `routes/web.php` | Route table. |
| `resources/views/` | Layouts, partials and screens, mirroring the controller folders. |
| `database/sql/` | `trets.sql` (schema, constraints, views, seeds) - the single schema source. |
| `storage/` | Logs, cache, uploaded attachments. Never web-accessible. |
| `docs/` | Architecture, route map, ERD. |
| `tests/` | CLI smoke tests (no test framework yet). |

## Conventions

- Namespace `App\...` maps to `app/...` (PSR-4).
- Escape every dynamic value in views with `e()`; never echo request data raw.
- Every state-changing form includes `csrf_field()` and its handler verifies
  `Csrf::check($request->input('_token'))`.
- Validation failures redirect back with `Session::flash('error', ...)` and the
  submitted values in `Session::put('_old', ...)`; views repopulate with `old()`.
- Uploaded files go to `storage/uploads/attachments/{ticket_id}/` and are served
  through a controller that checks ownership - never linked directly.
- Database identifiers are quoted with backticks; values always bound.
- Business rules live in services, not controllers or views.

## Security baseline

- PDO with `ATTR_EMULATE_PREPARES => false` and exception mode.
- Session cookie: HttpOnly, SameSite=Lax, Secure when HTTPS.
- `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` headers.
- `.env` is gitignored and outside the web root; `public/` is the only docroot.
- Passwords use `password_hash()` / `password_verify()` (bcrypt); a temporary
  password sets `must_change_password` and the guard forces `/password/set`
  before any other screen.
- Authentication state lives in the session (`App\Core\Auth`); the database
  lookup and lockout rules live in `App\Services\AuthService`.

## Schema changes

`database/sql/trets.sql` is the canonical current schema. Each change after the
baseline is a numbered folder in `database/sql/changes/` with the forward script
and `schema_after.sql`; applied changes are never edited. See
`database/sql/changes/README.md` for the ledger.

## Deliberately not here yet

Admin modules, notifications and exports. Those arrive feature by feature; each
one adds its controller, view, route, model and service in the folders above.

## Scheduled job

`bin/auto-close-tickets.php` reads `ticket.auto_close_days` from the
`configuration` table and closes resolved tickets past that window. It uses the
same bootstrap as the web app, logs a `TICKET_CLOSE` row with actor `SYSTEM`, and
is meant to run hourly from Windows Task Scheduler.
