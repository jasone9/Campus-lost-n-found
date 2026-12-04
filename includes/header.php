<?php
/*
 * Shared page header and navigation (issue #9).
 *
 * Before including this file a page may set:
 *   $pageTitle  string  title shown in the browser tab and used as the page name
 *   $extraHead  string  extra HTML for <head> (for example a Chart.js <script> tag)
 *
 * It reads the login from $_SESSION['user_id'], $_SESSION['name'] and
 * $_SESSION['role']. These names are an assumption until issue #1 is merged.
 * Change them here if auth.php uses different keys.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$base      = defined('BASE_URL') ? BASE_URL : '';
$pageTitle = $pageTitle ?? 'Campus Lost and Found';
$extraHead = $extraHead ?? '';
$role      = $_SESSION['role'] ?? null;
$userName  = $_SESSION['name'] ?? '';

/* Navigation per user group. Edit the paths here if pages move. */
$navLinks = [
    'guest' => [
        'Log in'   => '/login.php',
        'Register' => '/register.php',
    ],
    'regular' => [
        'Browse found items' => '/user/browse.php',
        'Post lost item'     => '/user/post_lost.php',
        'My claims'          => '/user/my_claims.php',
        'Profile'            => '/user/profile.php',
    ],
    'staff' => [
        'Found items'    => '/staff/items.php',
        'Add found item' => '/staff/add_found.php',
        'Claims'         => '/staff/claims.php',
        'History'        => '/staff/history.php',
        'Reports'        => '/reports/report.php',
    ],
];
$navKey  = $role === 'staff' ? 'staff' : ($role === 'regular' ? 'regular' : 'guest');
$current = $_SERVER['SCRIPT_NAME'] ?? '';

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle) ?> | Campus Lost and Found</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;600&display=swap">
    <link rel="stylesheet" href="<?= h($base) ?>/assets/css/style.css">
    <script src="<?= h($base) ?>/assets/js/table.js" defer></script>
    <script src="<?= h($base) ?>/assets/js/validate.js" defer></script>
    <?= $extraHead ?>
</head>
<body>
<header class="site-header">
    <div class="bar">
        <a class="brand" href="<?= h($base) ?>/index.php">Campus <span>Lost</span> &amp; Found</a>
        <nav class="site-nav" aria-label="Main">
            <ul>
                <?php foreach ($navLinks[$navKey] as $text => $path): ?>
                    <li>
                        <a href="<?= h($base . $path) ?>"
                           <?= $current === $base . $path ? 'aria-current="page"' : '' ?>><?= h($text) ?></a>
                    </li>
                <?php endforeach; ?>
                <?php if ($role): ?>
                    <li><a href="<?= h($base) ?>/logout.php">Log out</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>
<?php if ($role): ?>
    <div class="user-bar">
        <div class="bar">
            <span>Signed in as <strong><?= h($userName) ?></strong>
                <span class="role-badge <?= h($role) ?>"><?= h($role) ?></span></span>
            <span><?= h(date('l, F j, Y')) ?></span>
        </div>
    </div>
<?php endif; ?>
<main class="container">
