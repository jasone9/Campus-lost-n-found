<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/procedures.php';
$user = require_staff();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    try {
        $claim_id = positive_id($_POST['claim_id'] ?? null);
        $action = $_POST['action'] ?? '';
        if ($action === 'approve' || $action === 'deny') {
            $decision = $action === 'approve' ? 'approved' : 'denied';
            // Phase 5 procedure: updates the claim, the item and competing claims in one transaction.
            call_procedure('review_claim', [$claim_id, $user['UserID'], $decision]);
            flash($decision === 'approved'
                ? 'Claim approved. The item is marked claimed and other pending claims were denied.'
                : 'Claim denied.');
        } elseif ($action === 'delete') {
            // Only denied claims can be removed; approved claims are the record of who got the item.
            $stmt = db()->prepare("DELETE FROM Claim WHERE ClaimID = ? AND Status = 'denied'");
            $stmt->execute([$claim_id]);
            flash($stmt->rowCount() === 1 ? 'Denied claim deleted.' : 'Only denied claims can be deleted.');
        } else {
            throw new InvalidArgumentException('Unknown action.');
        }
    } catch (InvalidArgumentException $ex) {
        flash($ex->getMessage());
    } catch (PDOException $ex) {
        flash(db_error_message($ex, 'Unable to update this claim.'));
    }
    redirect('staff/claims.php');
}

$pending = db()->query('SELECT p.*, COUNT(*) OVER (PARTITION BY p.ItemID) AS CompetingClaims
    FROM pending_claims_view p ORDER BY p.DaysPending DESC, p.ClaimID')->fetchAll();
$reviewed = db()->query("SELECT c.ClaimID, c.Status, c.ClaimDate, c.VerifiedDate,
        i.ItemID, i.Description,
        CONCAT(u.FirstName, ' ', u.LastName) AS ClaimantName,
        CONCAT(s.FirstName, ' ', s.LastName) AS VerifiedByName
    FROM Claim c
    JOIN Item i ON i.ItemID = c.ItemID
    JOIN `User` u ON u.UserID = c.UserID
    JOIN `User` s ON s.UserID = c.VerifiedBy
    WHERE c.Status <> 'pending'
    ORDER BY c.VerifiedDate DESC, c.ClaimID DESC
    LIMIT 50")->fetchAll();
$page_title = 'Claims';
require __DIR__ . '/../includes/header.php';
?>
<h1>Claims</h1>
<p>Compare each claimant's proof with the item before approving. Approving a claim marks the item claimed and denies the other pending claims on it.</p>

<h2>Waiting for review (<?= count($pending) ?>)</h2>
<?php if ($pending): ?>
<div class="table-scroll"><table>
<thead><tr><th>Item</th><th>Claimant</th><th>Proof of ownership</th><th>Submitted</th><th>Days pending</th><th>Decision</th></tr></thead>
<tbody>
<?php foreach ($pending as $claim): ?>
<tr>
    <td>
        <a href="<?= e(url('staff/edit_item.php?id=' . $claim['ItemID'])) ?>"><?= e($claim['Description']) ?></a>
        <br><small><?= e($claim['Category']) ?></small>
        <?php if ((int)$claim['CompetingClaims'] > 1): ?><br><span class="status status-pending"><?= (int)$claim['CompetingClaims'] ?> competing claims</span><?php endif; ?>
    </td>
    <td><?= e($claim['ClaimantName']) ?><br><small><?= e($claim['ClaimantEmail']) ?></small></td>
    <td><?= e($claim['ProofDetails']) ?></td>
    <td><?= e($claim['ClaimDate']) ?></td>
    <td><?= e($claim['DaysPending']) ?></td>
    <td>
        <form method="post" class="inline-form" data-confirm="Approve this claim? Other pending claims on this item will be denied.">
            <?= csrf_field() ?>
            <input type="hidden" name="claim_id" value="<?= e($claim['ClaimID']) ?>">
            <button type="submit" name="action" value="approve">Approve</button>
        </form>
        <form method="post" class="inline-form" data-confirm="Deny this claim?">
            <?= csrf_field() ?>
            <input type="hidden" name="claim_id" value="<?= e($claim['ClaimID']) ?>">
            <button type="submit" name="action" value="deny" class="danger">Deny</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?><p>No claims are waiting for review.</p><?php endif; ?>

<h2>Recently reviewed</h2>
<?php if ($reviewed): ?>
<div class="table-scroll"><table>
<thead><tr><th>Item</th><th>Claimant</th><th>Status</th><th>Reviewed</th><th>Reviewed by</th><th></th></tr></thead>
<tbody>
<?php foreach ($reviewed as $claim): ?>
<tr>
    <td><a href="<?= e(url('staff/edit_item.php?id=' . $claim['ItemID'])) ?>"><?= e($claim['Description']) ?></a></td>
    <td><?= e($claim['ClaimantName']) ?></td>
    <td><span class="status status-<?= e($claim['Status']) ?>"><?= e($claim['Status']) ?></span></td>
    <td><?= e($claim['VerifiedDate']) ?></td>
    <td><?= e($claim['VerifiedByName']) ?></td>
    <td><?php if ($claim['Status'] === 'denied'): ?>
        <form method="post" class="inline-form" data-confirm="Delete this denied claim?">
            <?= csrf_field() ?>
            <input type="hidden" name="claim_id" value="<?= e($claim['ClaimID']) ?>">
            <button type="submit" name="action" value="delete" class="secondary">Delete</button>
        </form>
    <?php endif; ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?><p>No claims have been reviewed yet.</p><?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
