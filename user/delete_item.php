<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_regular();
require_post();
try {
    $id = positive_id($_POST['id'] ?? null);
    // Scope deletion to the logged-in user's own lost reports.
    // Foreign key RESTRICT prevents deleting any item with claims.
    $stmt = db()->prepare("DELETE FROM Item WHERE ItemID = ? AND ReportedBy = ? AND Status = 'lost'");
    $stmt->execute([$id, $user['UserID']]);
    flash($stmt->rowCount() === 1 ? 'Report deleted.' : 'Report not found or not eligible for deletion.');
} catch (InvalidArgumentException $ex) {
    flash($ex->getMessage());
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    flash(is_constraint_error($ex) ? 'This item has related claims and cannot be deleted.' : 'Unable to delete this report.');
}
redirect('user/my_items.php');
