<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/procedures.php';
require_staff();
$error = '';
$building = $room = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add') {
            $building = field($_POST, 'building', 100);
            $room = field($_POST, 'room', 100);
            $stmt = db()->prepare('INSERT INTO Location (Building, RoomOrArea) VALUES (?, ?)');
            $stmt->execute([$building, $room]);
            flash('Location added.');
        } elseif ($action === 'rename') {
            $id = positive_id($_POST['id'] ?? null);
            $stmt = db()->prepare('UPDATE Location SET Building = ?, RoomOrArea = ? WHERE LocationID = ?');
            $stmt->execute([field($_POST, 'building', 100), field($_POST, 'room', 100), $id]);
            flash('Location updated.');
        } elseif ($action === 'delete') {
            $id = positive_id($_POST['id'] ?? null);
            // Foreign key RESTRICT blocks deleting a location that still has items.
            $stmt = db()->prepare('DELETE FROM Location WHERE LocationID = ?');
            $stmt->execute([$id]);
            flash($stmt->rowCount() === 1 ? 'Location deleted.' : 'Location not found.');
        } else {
            throw new InvalidArgumentException('Unknown action.');
        }
        redirect('staff/locations.php');
    } catch (InvalidArgumentException $ex) {
        $error = $ex->getMessage();
    } catch (PDOException $ex) {
        $error = ($ex->errorInfo[1] ?? 0) === 1451
            ? 'This location still has items assigned to it and cannot be deleted.'
            : db_error_message($ex, 'Unable to save this location.');
    }
}
$locations = db()->query('SELECT * FROM location_summary_view ORDER BY Building, RoomOrArea')->fetchAll();
$page_title = 'Locations';
require __DIR__ . '/../includes/header.php';
?>
<h1>Drop-off locations</h1>
<p>Places on campus where found items are held. A location can be deleted only when no items are assigned to it.</p>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
<div class="table-scroll"><table>
<thead><tr><th>Building</th><th>Room or area</th><th>Held</th><th>Awaiting pickup</th><th>All items</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($locations as $loc): ?>
<tr>
    <td colspan="2">
        <form method="post" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="rename">
            <input type="hidden" name="id" value="<?= e($loc['LocationID']) ?>">
            <input name="building" maxlength="100" required value="<?= e($loc['Building']) ?>" aria-label="Building">
            <input name="room" maxlength="100" required value="<?= e($loc['RoomOrArea']) ?>" aria-label="Room or area">
            <button type="submit" class="secondary">Save</button>
        </form>
    </td>
    <td><?= e($loc['ItemsHeld']) ?></td>
    <td><?= e($loc['AwaitingPickup']) ?></td>
    <td><?= e($loc['TotalItems']) ?></td>
    <td><?php if ((int)$loc['TotalItems'] === 0): ?>
        <form method="post" class="inline-form" data-confirm="Delete this location?">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= e($loc['LocationID']) ?>">
            <button type="submit" class="danger">Delete</button>
        </form>
    <?php else: ?>—<?php endif; ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>

<section class="form-panel">
<h2>Add a location</h2>
<form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <label>Building <input name="building" maxlength="100" required value="<?= e($building) ?>"></label>
    <label>Room or area <input name="room" maxlength="100" required value="<?= e($room) ?>"></label>
    <button type="submit">Add location</button>
</form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
