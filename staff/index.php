<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_staff();
$counts = db()->query("SELECT
    SUM(Status = 'found') AS held,
    SUM(Status = 'claimed') AS pickup,
    SUM(Status = 'lost') AS lost,
    SUM(Status = 'returned') AS returned
    FROM Item")->fetch();
$pending = db()->query('SELECT ClaimID, Description, ClaimantName, DaysPending
    FROM pending_claims_view ORDER BY DaysPending DESC, ClaimID LIMIT 5')->fetchAll();
$pending_total = (int)db()->query('SELECT COUNT(*) FROM pending_claims_view')->fetchColumn();
$oldest = db()->query('SELECT ItemID, Description, Building, DaysWaiting
    FROM unclaimed_items_view ORDER BY DaysWaiting DESC LIMIT 5')->fetchAll();
$page_title = 'Staff dashboard';
require __DIR__ . '/../includes/header.php';
?>
<p class="eyebrow">Staff workspace</p>
<h1>Welcome, <?= e($user['FirstName']) ?></h1>
<div class="card-grid">
    <a class="tile" href="<?= e(url('staff/claims.php')) ?>"><h2><?= $pending_total ?></h2><p>Claims waiting for review</p></a>
    <a class="tile" href="<?= e(url('staff/items.php?status=found')) ?>"><h2><?= (int)$counts['held'] ?></h2><p>Found items held</p></a>
    <a class="tile" href="<?= e(url('staff/items.php?status=claimed')) ?>"><h2><?= (int)$counts['pickup'] ?></h2><p>Approved, awaiting pickup</p></a>
    <a class="tile" href="<?= e(url('staff/items.php?status=lost')) ?>"><h2><?= (int)$counts['lost'] ?></h2><p>Open lost reports</p></a>
</div>
<p>
    <a class="button" href="<?= e(url('staff/add_item.php')) ?>">Log a found item</a>
    <a class="button secondary" href="<?= e(url('staff/locations.php')) ?>">Manage locations</a>
</p>

<h2>Oldest pending claims</h2>
<?php if ($pending): ?>
<div class="table-scroll"><table>
<thead><tr><th>Item</th><th>Claimant</th><th>Days pending</th></tr></thead>
<tbody>
<?php foreach ($pending as $claim): ?>
<tr><td><?= e($claim['Description']) ?></td><td><?= e($claim['ClaimantName']) ?></td><td><?= e($claim['DaysPending']) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<p><a href="<?= e(url('staff/claims.php')) ?>">Review all claims</a></p>
<?php else: ?><p>No claims are waiting for review.</p><?php endif; ?>

<h2>Found items held the longest</h2>
<?php if ($oldest): ?>
<div class="table-scroll"><table>
<thead><tr><th>Item</th><th>Location</th><th>Days waiting</th></tr></thead>
<tbody>
<?php foreach ($oldest as $item): ?>
<tr><td><a href="<?= e(url('staff/edit_item.php?id=' . $item['ItemID'])) ?>"><?= e($item['Description']) ?></a></td><td><?= e($item['Building']) ?></td><td><?= e($item['DaysWaiting']) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?><p>No found items are being held.</p><?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
