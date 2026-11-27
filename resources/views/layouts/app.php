<?php

declare(strict_types=1);

use App\Core\Auth;

$user = Auth::user();
$role = $user['role'] ?? null;
$current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$name = (string) ($user['name'] ?? '');
$roleLabel = match ($role) {
    'USER' => 'User portal',
    'TECHNICIAN' => 'Technician',
    'ADMIN' => 'Administration',
    default => '',
};

$initials = '';
foreach (preg_split('/\s+/', trim($name)) ?: [] as $part) {
    if ($part !== '') {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }

    if (mb_strlen($initials) >= 2) {
        break;
    }
}

$icons = [
    'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
    'ticket' => '<path d="M4 7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v3a2 2 0 0 0 0 4v3a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-3a2 2 0 0 0 0-4z"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
    'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2 21c0-3.5 3-5.5 7-5.5s7 2 7 5.5"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 15.5c2.5.6 4 2.4 4 5"/>',
    'server' => '<rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 7.5h.01M7 16.5h.01"/>',
    'layers' => '<path d="M12 3 3 8l9 5 9-5-9-5z"/><path d="m3 13 9 5 9-5"/>',
    'tag' => '<path d="M20 13 11 4H4v7l9 9 7-7z"/><circle cx="7.5" cy="7.5" r="1.2"/>',
    'link' => '<path d="M10 13a5 5 0 0 0 7 0l2-2a5 5 0 0 0-7-7l-1 1"/><path d="M14 11a5 5 0 0 0-7 0l-2 2a5 5 0 0 0 7 7l1-1"/>',
    'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1A1.7 1.7 0 0 0 4.6 9a1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
    'list' => '<path d="M8 6h13M8 12h13M8 18h13"/><path d="M3 6h.01M3 12h.01M3 18h.01"/>',
    'tool' => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L4 17v3h3l5.3-5.3a4 4 0 0 0 5.4-5.4l-2.3 2.3-2-2 2.3-2.3z"/>',
    'shield' => '<path d="M12 3 5 6v6c0 4 3 7 7 9 4-2 7-5 7-9V6l-7-3z"/><path d="m9.5 12 2 2 3.5-4"/>',
];

$icon = static function (string $key) use ($icons): string {
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
        . 'stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($icons[$key] ?? '')
        . '</svg>';
};

$nav = [];

if ($role === 'USER') {
    $nav = [
        ['label' => 'Dashboard', 'href' => url('dashboard'), 'icon' => 'grid', 'active' => $current === '/dashboard'],
        ['label' => 'My tickets', 'href' => url('tickets'), 'icon' => 'ticket', 'active' => $current === '/tickets' || (str_starts_with($current, '/tickets/') && ! str_starts_with($current, '/tickets/create'))],
        ['label' => 'Create a ticket', 'href' => url('tickets/create'), 'icon' => 'plus', 'active' => $current === '/tickets/create'],
        ['label' => 'Profile', 'href' => url('profile'), 'icon' => 'user', 'active' => $current === '/profile'],
    ];
} elseif ($role === 'TECHNICIAN') {
    $nav = [
        ['label' => 'Ticket queue', 'href' => url('technician/queue'), 'icon' => 'ticket', 'active' => $current === '/technician/queue' || str_starts_with($current, '/technician/tickets')],
        ['label' => 'System info', 'href' => url('technician/systems'), 'icon' => 'layers', 'active' => str_starts_with($current, '/technician/systems')],
        ['label' => 'Server info', 'href' => url('technician/servers'), 'icon' => 'server', 'active' => str_starts_with($current, '/technician/servers')],
        ['label' => 'Profile', 'href' => url('profile'), 'icon' => 'user', 'active' => $current === '/profile'],
    ];
} elseif ($role === 'ADMIN') {
    $nav = [
        ['label' => 'Overview', 'href' => url('admin'), 'icon' => 'grid', 'active' => $current === '/admin'],
        ['label' => 'Users', 'href' => url('admin/users'), 'icon' => 'users', 'active' => str_starts_with($current, '/admin/users')],
        ['label' => 'Technicians', 'href' => url('admin/technicians'), 'icon' => 'tool', 'active' => str_starts_with($current, '/admin/technicians')],
        ['label' => 'Admins', 'href' => url('admin/admins'), 'icon' => 'shield', 'active' => str_starts_with($current, '/admin/admins')],
        ['label' => 'Systems', 'href' => url('admin/systems'), 'icon' => 'layers', 'active' => str_starts_with($current, '/admin/systems')],
        ['label' => 'Servers', 'href' => url('admin/servers'), 'icon' => 'server', 'active' => str_starts_with($current, '/admin/servers')],
        ['label' => 'Deployments', 'href' => url('admin/deployments'), 'icon' => 'link', 'active' => str_starts_with($current, '/admin/deployments')],
        ['label' => 'Issue types', 'href' => url('admin/issue-types'), 'icon' => 'tag', 'active' => str_starts_with($current, '/admin/issue-types')],
        ['label' => 'Registrations', 'href' => url('admin/registrations'), 'icon' => 'link', 'active' => str_starts_with($current, '/admin/registrations')],
        ['label' => 'Configuration', 'href' => url('admin/configuration'), 'icon' => 'settings', 'active' => str_starts_with($current, '/admin/configuration')],
        ['label' => 'Action log', 'href' => url('admin/action-log'), 'icon' => 'list', 'active' => str_starts_with($current, '/admin/action-log')],
        ['label' => 'Profile', 'href' => url('profile'), 'icon' => 'user', 'active' => $current === '/profile'],
    ];
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title ?? 'Home') ?> &middot; <?= e(config('app.name', 'TRETS')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="app-body">
<a class="skip-link" href="#main">Skip to content</a>

<?php if ($user !== null): ?>
    <div class="app-shell">
        <aside class="sidebar" id="sidebar">
            <a class="sidebar__brand" href="<?= e(url(Auth::home())) ?>">
                <span class="brand-mark">T</span>
                <span>
                    <strong>TRETS</strong>
                    <small><?= e($roleLabel) ?></small>
                </span>
            </a>

            <nav class="sidebar__nav" aria-label="Main">
                <?php foreach ($nav as $item): ?>
                    <a class="nav-item<?= $item['active'] ? ' is-active' : '' ?>" href="<?= e($item['href']) ?>">
                        <?= $icon($item['icon']) ?>
                        <span><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="sidebar__user">
                <span class="avatar"><?= e($initials) ?></span>
                <div class="sidebar__user-info">
                    <strong><?= e($name) ?></strong>
                    <small><?= e($roleLabel) ?></small>
                </div>
            </div>
        </aside>

        <div class="app-main">
            <header class="topbar">
                <div class="topbar__left">
                    <button class="menu-toggle" type="button" data-menu-toggle aria-label="Toggle menu">
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M4 7h16M4 12h16M4 17h16"/>
                        </svg>
                    </button>
                    <h1><?= e($title ?? 'Dashboard') ?></h1>
                </div>

                <div class="topbar__right">
                    <span class="avatar" title="<?= e($name) ?>"><?= e($initials) ?></span>
                    <form method="post" action="<?= e(url('logout')) ?>">
                        <?= csrf_field() ?>
                        <button class="link-button" type="submit">Sign out</button>
                    </form>
                </div>
            </header>

            <main id="main" class="content">
                <?php require BASE_PATH . '/resources/views/partials/flash.php'; ?>
                <?= $content ?>
            </main>
        </div>
    </div>
<?php else: ?>
    <div class="public-shell">
        <header class="public-header">
            <a class="sidebar__brand" href="<?= e(url('/')) ?>">
                <span class="brand-mark">T</span>
                <span>
                    <strong>TRETS</strong>
                    <small>Ticket reporting tracking system</small>
                </span>
            </a>
            <a class="btn" href="<?= e(url('login')) ?>">Sign in</a>
        </header>
        <main id="main" class="public-content">
            <?php require BASE_PATH . '/resources/views/partials/flash.php'; ?>
            <?= $content ?>
        </main>
    </div>
<?php endif; ?>

<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
