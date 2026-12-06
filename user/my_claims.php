<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_regular();
$stmt = db()->prepare('SELECT c.ClaimID, c.ClaimDate, c.Status, c.VerifiedDate,
    i.Description, i.Status AS ItemStatus, l.Building, l.RoomOrArea
    FROM Claim c JOIN Item i ON i.ItemID = c.ItemID
    LEFT JOIN Location l ON l.LocationID = i.LocationID
    WHERE c.UserID = ? ORDER BY c.ClaimDate DESC, c.ClaimID DESC');
$stmt->execute([$user['UserID']]);
$claims = $stmt->fetchAll();
$page_title = 'My claims';
require __DIR__ . '/../includes/header.php';
?>
<h1>My claims</h1>
<p>Track the claims you have submitted and their review status.</p>
<div class="table-scroll"><table>
<thead><tr><th>Item</th><th>Date submitted</th><th>Claim status</th><th>Reviewed</th><th>Pickup location</th></tr></thead>
<tbody>
<?php foreach ($claims as $claim): ?>
<tr>
    <td><?= e($claim['Description']) ?></td>
    <td><?= e($claim['ClaimDate']) ?></td>
    <td><span class="status status-<?= e($claim['Status']) ?>"><?= e($claim['Status']) ?></span></td>
    <td><?= e($claim['VerifiedDate'] ?? 'Not reviewed') ?></td>
    <td><?php if ($claim['Status'] === 'approved' && $claim['ItemStatus'] !== 'returned'): ?>
        <?= e($claim['Building'] . ', ' . $claim['RoomOrArea']) ?>
    <?php elseif ($claim['Status'] === 'approved' && $claim['ItemStatus'] === 'returned'): ?>
        Returned
    <?php else: ?>—<?php endif; ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php if (!$claims): ?><p>You have not submitted any claims.</p><?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
