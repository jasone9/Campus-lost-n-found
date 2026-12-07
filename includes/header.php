<?php
require_once __DIR__ . '/auth.php';
$user = current_user();
$page_title = $page_title ?? 'Campus Lost and Found';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($page_title) ?> | Campus Lost and Found</title>
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">

</head>
<body>
<header class="site-header">
    <a class="brand" href="<?= e(url('index.php')) ?>"><span class="brand-mark">CF</span><span>Campus Lost &amp; Found<small>CSUB · Database Systems</small></span></a>
    <nav aria-label="Main navigation">
    <?php if (!$user): ?>
        <a href="<?= e(url('login.php')) ?>">Log in</a>
        <a href="<?= e(url('register.php')) ?>">Register</a>
    <?php elseif ($user['Role'] === 'regular'): ?>
        <a href="<?= e(url('user/browse.php')) ?>">Found items</a>
        <a href="<?= e(url('user/report.php')) ?>">Report lost</a>
        <a href="<?= e(url('user/my_items.php')) ?>">My reports</a>
        <a href="<?= e(url('user/my_claims.php')) ?>">My claims</a>
        <a href="<?= e(url('user/profile.php')) ?>">My profile</a>
    <?php else: ?>
        <a href="<?= e(url('staff/index.php')) ?>">Dashboard</a>
        <a href="<?= e(url('staff/items.php')) ?>">Items</a>
        <a href="<?= e(url('staff/claims.php')) ?>">Claims</a>
        <a href="<?= e(url('reports/index.php')) ?>">Reports</a>
        <a href="<?= e(url('staff/history.php')) ?>">History</a>
    <?php endif; ?>
    <?php if ($user): ?>
        <form method="post" action="<?= e(url('logout.php')) ?>" class="inline-form">
            <?= csrf_field() ?>
            <button type="submit" class="secondary">Log out</button>
        </form>
    <?php endif; ?>
    </nav>
</header>
<main class="container">
<?php if ($message = take_flash()): ?>
    <p role="status" class="notice"><?= e($message) ?></p>
<?php endif; ?>
