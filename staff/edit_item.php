<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/procedures.php';
require_staff();
try {
    $id = positive_id($_GET['id'] ?? null);
} catch (InvalidArgumentException $ex) {
    http_response_code(400);
    exit('Invalid item ID.');
}

// Status changes staff may make here. found -> claimed only happens by approving a claim.
const STATUS_TRANSITIONS = [
    'lost' => ['found'],
    'found' => [],
    'claimed' => ['returned'],
    'returned' => [],
];

function load_item(int $id): ?array {
    $stmt = db()->prepare('SELECT ItemID, Description, Category, Color, Status, DateReported, LocationID FROM Item WHERE ItemID = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

$item = load_item($id);
if (!$item) {
    http_response_code(404);
    exit('Item not found.');
}
$locations = all_locations();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'details') {
            $description = field($_POST, 'description', 255);
            $category = field($_POST, 'category', 30);
            $color = field($_POST, 'color', 20);
            $location_id = $item['Status'] === 'lost' ? null : location_id_or_null($_POST['location_id'] ?? null);
            if ($item['Status'] !== 'lost' && $location_id === null) {
                throw new InvalidArgumentException('Found, claimed and returned items need a location.');
            }
            $stmt = db()->prepare('UPDATE Item SET Description = ?, Category = ?, Color = ?, LocationID = ? WHERE ItemID = ? AND Status = ?');
            $stmt->execute([$description, $category, $color, $location_id, $id, $item['Status']]);
            flash('Item details saved.');
        } elseif ($action === 'status') {
            $new_status = $_POST['status'] ?? '';
            if (!in_array($new_status, STATUS_TRANSITIONS[$item['Status']], true)) {
                throw new InvalidArgumentException('That status change is not allowed.');
            }
            if ($new_status === 'found') {
                // Save the new status and location together, so neither can be left incomplete.
                $location_id = location_id_or_null($_POST['location_id'] ?? null);
                if ($location_id === null) throw new InvalidArgumentException('Choose where the item is being held.');
                $stmt = db()->prepare("UPDATE Item SET Status = 'found', LocationID = ? WHERE ItemID = ? AND Status = 'lost'");
                $stmt->execute([$location_id, $id]);
                if ($stmt->rowCount() !== 1) throw new InvalidArgumentException('The item status has already changed.');
            } else {
                // Phase 4 procedure; trg_item_after_update logs the change in ItemHistory.
                call_procedure('update_item_status', [$id, $new_status]);
            }
            flash('Status changed to ' . $new_status . '.');
        } else {
            throw new InvalidArgumentException('Unknown action.');
        }
        redirect('staff/edit_item.php?id=' . $id);
    } catch (InvalidArgumentException $ex) {
        $error = $ex->getMessage();
    } catch (PDOException $ex) {
        $error = db_error_message($ex, 'Unable to save changes.');
    }
    $item = load_item($id) ?? $item;
}

$stmt = db()->prepare("SELECT c.ClaimID, c.ClaimDate, c.Status, c.ProofDetails,
    CONCAT(u.FirstName, ' ', u.LastName) AS ClaimantName, u.Email
    FROM Claim c JOIN `User` u ON u.UserID = c.UserID
    WHERE c.ItemID = ? ORDER BY c.ClaimDate, c.ClaimID");
$stmt->execute([$id]);
$claims = $stmt->fetchAll();
$next_statuses = STATUS_TRANSITIONS[$item['Status']];
$page_title = 'Edit item';
require __DIR__ . '/../includes/header.php';
?>
<p><a href="<?= e(url('staff/items.php')) ?>">← All items</a></p>
<h1>Item #<?= e($item['ItemID']) ?></h1>
<p>Status: <span class="status status-<?= e($item['Status']) ?>"><?= e($item['Status']) ?></span> · Reported <?= e($item['DateReported']) ?></p>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>

<section class="form-panel">
<h2>Details</h2>
<form method="post" action="<?= e(url('staff/edit_item.php?id=' . $id)) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="details">
    <label>Description <textarea name="description" maxlength="255" required><?= e($item['Description']) ?></textarea></label>
    <label>Category <input name="category" maxlength="30" required value="<?= e($item['Category']) ?>"></label>
    <label>Color <input name="color" maxlength="20" required value="<?= e($item['Color']) ?>"></label>
    <?php if ($item['Status'] !== 'lost'): ?>
    <label>Location <select name="location_id" required>
        <option value="">None</option>
        <?php foreach ($locations as $loc): ?>
        <option value="<?= e($loc['LocationID']) ?>" <?= (int)$item['LocationID'] === (int)$loc['LocationID'] ? 'selected' : '' ?>><?= e($loc['Building'] . ', ' . $loc['RoomOrArea']) ?></option>
        <?php endforeach; ?>
    </select></label>
    <?php else: ?>
    <p>Lost items have no drop-off location until marked found.</p>
    <?php endif; ?>
    <button type="submit">Save details</button>
</form>
</section>

<section class="form-panel">
<h2>Change status</h2>
<?php if ($next_statuses): ?>
<form method="post" action="<?= e(url('staff/edit_item.php?id=' . $id)) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="status">
    <label>New status <select name="status" required>
        <?php foreach ($next_statuses as $value): ?>
        <option value="<?= e($value) ?>"><?= e(ucfirst($value)) ?></option>
        <?php endforeach; ?>
    </select></label>
    <?php if ($item['Status'] === 'lost'): ?>
    <label>Held at <select name="location_id" required>
        <option value="">Choose a location</option>
        <?php foreach ($locations as $loc): ?>
        <option value="<?= e($loc['LocationID']) ?>"><?= e($loc['Building'] . ', ' . $loc['RoomOrArea']) ?></option>
        <?php endforeach; ?>
    </select></label>
    <?php endif; ?>
    <button type="submit">Change status</button>
</form>
<?php elseif ($item['Status'] === 'found'): ?>
<p>This item becomes claimed when you approve a claim on the <a href="<?= e(url('staff/claims.php')) ?>">Claims</a> page.</p>
<?php else: ?>
<p>This item has been returned to its owner. No further status changes are possible.</p>
<?php endif; ?>
</section>

<h2>Claims on this item</h2>
<?php if ($claims): ?>
<div class="table-scroll"><table>
<thead><tr><th>Claimant</th><th>Date</th><th>Proof</th><th>Status</th></tr></thead>
<tbody>
<?php foreach ($claims as $claim): ?>
<tr>
    <td><?= e($claim['ClaimantName']) ?><br><small><?= e($claim['Email']) ?></small></td>
    <td><?= e($claim['ClaimDate']) ?></td>
    <td><?= e($claim['ProofDetails']) ?></td>
    <td><span class="status status-<?= e($claim['Status']) ?>"><?= e($claim['Status']) ?></span></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?><p>No claims on this item.</p><?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
