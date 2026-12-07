<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_regular();
try {
    $id = positive_id($_GET['id'] ?? null);
} catch (InvalidArgumentException $ex) {
    http_response_code(400);
    exit('Invalid item ID.');
}
$stmt = db()->prepare("SELECT Description, Category, Color FROM Item
    WHERE ItemID = ? AND ReportedBy = ? AND Status = 'lost'");
$stmt->execute([$id, $user['UserID']]);
$item = $stmt->fetch();
if (!$item) {
    http_response_code(404);
    exit('Editable report not found.');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    try {
        $item = [
            'Description' => field($_POST, 'description', 255),
            'Category' => field($_POST, 'category', 30),
            'Color' => field($_POST, 'color', 20),
        ];
        $connection = db();
        $connection->beginTransaction();
        $stmt = $connection->prepare("SELECT ItemID FROM Item WHERE ItemID = ? AND ReportedBy = ? AND Status = 'lost' FOR UPDATE");
        $stmt->execute([$id, $user['UserID']]);
        if (!$stmt->fetch()) throw new InvalidArgumentException('This report is no longer editable.');
        $stmt = $connection->prepare("UPDATE Item SET Description = ?, Category = ?, Color = ?
            WHERE ItemID = ? AND ReportedBy = ? AND Status = 'lost'");
        $stmt->execute([$item['Description'], $item['Category'], $item['Color'], $id, $user['UserID']]);
        $connection->commit();
        flash('Report updated.');
        redirect('user/my_items.php');
    } catch (InvalidArgumentException $ex) {
        if (db()->inTransaction()) db()->rollBack();
        $error = $ex->getMessage();
    } catch (PDOException $ex) {
        if (db()->inTransaction()) db()->rollBack();
        error_log($ex->getMessage());
        $error = 'Unable to update this report.';
    }
}
$page_title = 'Edit lost report';
require __DIR__ . '/../includes/header.php';
?>
<section class="form-panel">
<h1>Edit lost report</h1>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" action="<?= e(url('user/edit_item.php?id=' . $id)) ?>">
    <?= csrf_field() ?>
    <label>Description <textarea name="description" maxlength="255" required><?= e($item['Description']) ?></textarea></label>
    <label>Category <input name="category" maxlength="30" value="<?= e($item['Category']) ?>" required></label>
    <label>Color <input name="color" maxlength="20" value="<?= e($item['Color']) ?>" required></label>
    <button type="submit">Save changes</button>
    <a href="<?= e(url('user/my_items.php')) ?>">Cancel</a>
</form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
