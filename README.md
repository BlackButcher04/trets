# TRETS - Ticket Reporting Tracking System

Helpdesk ticketing for the systems an organisation has purchased: customers raise
tickets against a system they are registered for, technicians resolve them, and
admins manage systems, servers, accounts, SLA and notifications.

Built in plain PHP 8.2+ (no framework) against MariaDB 11.4.

> **Status: feature complete.** Sign-in, ticket intake, technician flow, the
> admin catalogue, action log with Excel/PDF export, ticket-record export,
> profile management and notifications are all working. The remaining work is
> deployment configuration (real SMTP/Telegram credentials) and review.

## Requirements

- PHP **8.2+** with `pdo_mysql` and `mbstring` (this machine: 8.4.27)
- MariaDB **11.4**
- Composer (optional - only for PSR-4 autoloading; a fallback autoloader is built in)
- Apache with `mod_rewrite`, or the PHP built-in server

## Quick start

```bash
# 1a. Fresh database (creates the schema, 15 tables, 2 views and demo data)
mariadb -u root -p < database/sql/trets.sql

# 1b. Existing database: apply pending changes instead (see database/sql/changes/)
mariadb -u root -p trets < database/sql/changes/001_2026-11-27_add_must_change_password/001_2026-11-27_add_must_change_password.sql

# 2. Configuration
cp .env.example .env        # then set DB_USERNAME / DB_PASSWORD

# 3. Optional: generate the Composer autoloader
composer dump-autoload

# 4. Run - Apache (recommended, see "Hosting with Laragon Apache")
#    http://localhost:8080
#    ...or the built-in server (add its host to APP_ALLOWED_HOSTS):
php -S 127.0.0.1:8000 -t public
```

On Windows/PowerShell, import SQL through HeidiSQL, or:

```powershell
Get-Content .\database\sql\trets.sql -Raw | & "C:\Program Files\MariaDB 11.4\bin\mariadb.exe" -u root -p
```

Open <http://localhost:8080> (Apache) or <http://127.0.0.1:8000> (built-in
server); the health endpoint is `/health` and returns `503` until the database is
reachable. Add whichever host you browse to `APP_ALLOWED_HOSTS`; `APP_URL` is only
the fallback for hosts that are not listed (see "Hosts and tunnels").

### Hosting with Laragon Apache

Apache serves `public/` through
`C:\laragon\etc\apache2\sites-enabled\trets.conf` (a copy is kept in
[`docs/laragon-vhost.conf`](docs/laragon-vhost.conf)). It listens on **port 8080**
so no Windows hosts-file edit is needed:

```
http://localhost:8080
```

with `.env`:

```ini
APP_URL=http://localhost:8080
```

Restart Apache after editing the vhost (Laragon tray: Stop, then Start). Note
that `httpd -k restart` only works for a Windows service, and Laragon runs Apache
as a console process.

If you prefer `http://trets.test`, add `127.0.0.1 trets.test` to
`C:\Windows\System32\drivers\etc\hosts` (needs administrator), change `Listen 8080`
to `Listen 80` and the vhost port to 80, set `APP_URL=http://trets.test`, then
restart Apache.

## Signing in

Demo accounts (password for all: `Password123!`):

| Role | Username | Lands on |
|---|---|---|
| Admin | `admin` | `/admin` |
| Technician | `tech.haziq`, `tech.siti` | `/technician/queue` |
| User | `user.ahmad`, `user.weiling` | `/dashboard` |

- Five consecutive failures lock the account for one hour (`lockout_until`);
  a successful sign-in clears the counter.
- **Forgot password** emails a 12-character temporary password. With
  `MAIL_DRIVER=log` (the default) it is written to `storage/logs/mail.log`
  instead of being sent.
- The next sign-in with that temporary password is forced to `/password/set`
  before any other screen opens.
- Password policy: at least 8 characters, one uppercase, one lowercase, one digit.

## Technician flow

- **Queue** (`/technician/queue`): *Available* lists open unassigned tickets;
  *Mine* lists tickets assigned to you (open, in progress, resolved).
- **Accept** claims the ticket atomically and moves it to *In Progress*.
- **Resolve** requires a solution (up to 2,000 characters) and accepts the same
  attachment types as creation.
- **System info** (`/technician/systems`): read-only view of the system catalogue;
  creating and editing stay admin-only.
- **Server info** (`/technician/servers`): read-only view of the server inventory;
  creating and editing stay admin-only.
- **Auto-close**: resolved tickets become *Closed* after
  `ticket.auto_close_days` (7 in the seed). Schedule it hourly:

```powershell
schtasks /Create /SC HOURLY /TN "TRETS auto-close" /TR "\"C:\laragon\bin\php\php-8.4.27-Win32-vs17-x64\php.exe\" \"C:\laragon\www\trets\bin\auto-close-tickets.php\""
```

## Structure

```
public/            web root: front controller, .htaccess, assets
bin/               CLI jobs (auto-close-tickets.php)
app/Core/          Router, Request, Response, View, Session, Csrf, Database, Env, Auth
app/Controllers/   Auth / User / Technician / Admin screens
app/Models/        table gateways (User, Ticket, System, IssueType, …)
app/Services/      AuthService, PasswordResetService, TicketService, ResolutionService,
                   TicketExportService, NotificationService, TicketCloser, ActionLogger
app/Enums/         TicketStatus
app/Middleware/    Auth, Guest, PasswordChange, Role guards
app/Support/       helpers, Validator, PasswordPolicy, Mailer
config/            app.php, database.php, mail.php
routes/web.php     route table (12 routes)
resources/views/   layouts, partials and role screens
database/sql/      trets.sql + changes/ (versioned schema changes)
storage/           logs, cache, uploaded attachments (never web-accessible)
docs/              architecture, route map
tests/             CLI smoke test
```

## Schema changes

`database/sql/trets.sql` is the canonical **current** schema (fresh installs).
Every change after the baseline is a numbered folder under
`database/sql/changes/` containing the forward script and `schema_after.sql`
(the full schema after the change). The ledger is `database/sql/changes/README.md`.

Applied changes are never edited; corrections are a new number.

## Versioning

Every commit carries an annotated Git tag, and **that tag is the version number**
of the commit. The current version is also written to [`VERSION`](VERSION).

- Format: `vMAJOR.MINOR.PATCH`, one patch bump per commit; `v1.0.0` is the
  baseline (the first complete system).
- Tag a new commit before pushing it:

  ```bash
  git tag -a v1.0.6 -m "v1.0.6"
  git push origin main --follow-tags
  ```

- The repo hook `.githooks/pre-push` (activated by `core.hooksPath`) **refuses to
  push an untagged commit**, so the rule cannot be skipped by accident.
- Versions are additive: tags are never moved or deleted, and history is never
  rewritten to renumber an existing commit.

## Hosts and tunnels

Absolute URLs (links, form actions, redirects and password-reset links) are built
from the **request host** when it appears in `APP_ALLOWED_HOSTS`, and from
`APP_URL` otherwise. That lets one instance answer on several addresses at once —
a LAN or VPN address, `localhost`, and a temporary public tunnel:

```ini
APP_ALLOWED_HOSTS=localhost:8080,127.0.0.1:8080,100.104.165.107:8080,*.trycloudflare.com
```

- An entry without a port matches any port; `*.example.com` matches any subdomain.
- A host that is not listed falls back to `APP_URL`, so a spoofed `Host` header
  cannot redirect a user or point a reset link at another site.
- `X-Forwarded-Proto` is trusted only when the request arrives from loopback —
  that is a local tunnel, which terminates TLS for you, so links stay `https`.
- Sharing a demo outside your network:

  ```bash
  cloudflared tunnel --url http://localhost:8080
  ```

  Use the printed `https://….trycloudflare.com` URL. It changes on every run.

Leaving `APP_ALLOWED_HOSTS` empty restores the previous behaviour (every URL from
`APP_URL`).

## Commands

| Command | Purpose |
|---|---|
| `php -S 127.0.0.1:8000 -t public` | Development server |
| `php tests/smoke.php` | Boot + config + database check |
| `php bin/auto-close-tickets.php` | Close resolved tickets past the configured period |
| `composer dump-autoload` | Regenerate the autoloader (optional) |

## Notes

- Attachment rule follows Use Case Spec rev. 27 Nov 2026 and ERD notes v3:
  **10 MB per file, no count cap**.
- `docs/routes.md` is the target route map; the implemented rows are marked there.
- Design tokens in `public/assets/css/app.css` follow the Figma design system
  (`01 · Design System`): brand `#1D4ED8`, canvas `#F6F8FB`, Inter, 8px controls,
  12px cards, 248px sidebar.
