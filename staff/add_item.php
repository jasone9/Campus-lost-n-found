<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/procedures.php';
$user = require_staff();
$locations = all_locations();
$error = '';
$description = $category = $color = '';
$location_id = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    try {
        $description = field($_POST, 'description', 255);
        $category = field($_POST, 'category', 30);
        $color = field($_POST, 'color', 20);
        $location_id = location_id_or_null($_POST['location_id'] ?? null);
        if ($location_id === null) throw new InvalidArgumentException('Choose where the item is being held.');
        // Phase 4 procedure: inserts the item with status 'found' and today's date.
        call_procedure('add_found_item', [$description, $category, $color, date('Y-m-d'), null, $user['UserID'], $location_id]);
        flash('Found item logged.');
        redirect('staff/items.php?status=found');
    } catch (InvalidArgumentException $ex) {
        $error = $ex->getMessage();
    } catch (PDOException $ex) {
        $error = db_error_message($ex, 'Unable to log this item.');
    }
}
$page_title = 'Log a found item';
require __DIR__ . '/../includes/header.php';
?>
<section class="form-panel">
<h1>Log a found item</h1>
<p>Record an item that was turned in at a drop-off location. It will appear in the found items list for students.</p>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
<?php if (!$locations): ?>
    <p class="error">Add a drop-off location first.</p>
    <p><a class="button" href="<?= e(url('staff/locations.php')) ?>">Manage locations</a></p>
<?php else: ?>
<form method="post">
    <?= csrf_field() ?>
    <label>Description <textarea name="description" maxlength="255" required><?= e($description) ?></textarea></label>
    <label>Category <input name="category" maxlength="30" required value="<?= e($category) ?>" placeholder="Electronics, Accessories, Books..."></label>
    <label>Color <input name="color" maxlength="20" required value="<?= e($color) ?>"></label>
    <label>Held at <select name="location_id" required>
        <option value="">Choose a location</option>
        <?php foreach ($locations as $loc): ?>
        <option value="<?= e($loc['LocationID']) ?>" <?= $location_id === (int)$loc['LocationID'] ? 'selected' : '' ?>><?= e($loc['Building'] . ', ' . $loc['RoomOrArea']) ?></option>
        <?php endforeach; ?>
    </select></label>
    <button type="submit">Log item</button>
    <a href="<?= e(url('staff/items.php')) ?>">Cancel</a>
</form>
<?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
