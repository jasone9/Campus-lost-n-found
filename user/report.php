<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_regular();
$error = '';
$description = $category = $color = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    try {
        $description = field($_POST, 'description', 255);
        $category = field($_POST, 'category', 30);
        $color = field($_POST, 'color', 20);
        $stmt = db()->prepare("INSERT INTO Item
            (Description, Category, Color, Status, DateReported, ReportedBy, LocationID)
            VALUES (?, ?, ?, 'lost', CURDATE(), ?, NULL)");
        $stmt->execute([$description, $category, $color, $user['UserID']]);
        flash('Lost item reported.');
        redirect('user/my_items.php');
    } catch (InvalidArgumentException $ex) {
        $error = $ex->getMessage();
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $error = 'Unable to save your report.';
    }
}
$page_title = 'Report a lost item';
require __DIR__ . '/../includes/header.php';
?>
<section class="form-panel">
<h1>Report a lost item</h1>
<p>Describe the item and include any details that will help staff identify it.</p>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post">
    <?= csrf_field() ?>
    <label>Description <textarea name="description" maxlength="255" required><?= e($description) ?></textarea></label>
    <label>Category <input name="category" maxlength="30" required value="<?= e($category) ?>" placeholder="Electronics, Accessories, Books..."></label>
    <label>Color <input name="color" maxlength="20" required value="<?= e($color) ?>"></label>
    <button type="submit">Submit report</button>
</form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
