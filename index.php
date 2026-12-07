<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
if ($user['Role'] === 'staff') redirect('staff/index.php');
$page_title = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<p class="eyebrow">Student & faculty workspace</p>
<h1>Welcome, <?= e($user['FirstName']) ?></h1>
<p class="muted">Find belongings, report lost items and track your claims.</p>
<?php if ($user['Role'] === 'regular'): ?>
<div class="card-grid">
    <a class="tile" href="<?= e(url('user/browse.php')) ?>"><h2>Browse found items</h2><p>Search items turned in on campus.</p></a>
    <a class="tile" href="<?= e(url('user/report.php')) ?>"><h2>Report a lost item</h2><p>Tell us what you lost.</p></a>
    <a class="tile" href="<?= e(url('user/my_items.php')) ?>"><h2>My reports</h2><p>Manage your own lost item reports.</p></a>
    <a class="tile" href="<?= e(url('user/my_claims.php')) ?>"><h2>My claims</h2><p>Check the status of your claims.</p></a>
    <a class="tile" href="<?= e(url('user/profile.php')) ?>"><h2>My profile</h2><p>Manage your account information.</p></a>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
