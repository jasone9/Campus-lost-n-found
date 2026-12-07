<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/procedures.php';
require_staff();
require_post();
try {
    $id = positive_id($_POST['id'] ?? null);
    $stmt = db()->prepare('SELECT COUNT(*) FROM Claim WHERE ItemID = ?');
    $stmt->execute([$id]);
    if ((int)$stmt->fetchColumn() > 0) {
        throw new InvalidArgumentException('This item has claims. Delete its denied claims first, or keep it for the record.');
    }
    // Phase 4 procedure; trg_item_after_delete copies the item into ItemHistory.
    call_procedure('delete_item', [$id]);
    flash('Item deleted.');
} catch (InvalidArgumentException $ex) {
    flash($ex->getMessage());
} catch (PDOException $ex) {
    flash(db_error_message($ex, 'Unable to delete this item.'));
}
redirect('staff/items.php');
