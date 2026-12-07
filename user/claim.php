<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_regular();
try {
    $id = positive_id($_GET['id'] ?? null);
} catch (InvalidArgumentException $ex) {
    http_response_code(400);
    exit('Invalid item ID.');
}
$stmt = db()->prepare('SELECT * FROM unclaimed_items_view WHERE ItemID = ?');
$stmt->execute([$id]);
$item = $stmt->fetch();
if (!$item) {
    http_response_code(404);
    exit('This found item is no longer available.');
}
$error = $proof = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $connection = db();
    try {
        $proof = field($_POST, 'proof_details', 500);
        $connection->beginTransaction();
        $stmt = $connection->prepare('SELECT Status FROM Item WHERE ItemID = ? FOR UPDATE');
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() !== 'found') {
            throw new InvalidArgumentException('This item is no longer available to claim.');
        }
        $stmt = $connection->prepare("INSERT INTO Claim
            (UserID, ItemID, ClaimDate, Status, ProofDetails)
            VALUES (?, ?, CURDATE(), 'pending', ?)");
        $stmt->execute([$user['UserID'], $id, $proof]);
        $connection->commit();
        flash('Claim submitted. Staff will review your proof.');
        redirect('user/my_claims.php');
    } catch (InvalidArgumentException $ex) {
        if ($connection->inTransaction()) $connection->rollBack();
        $error = $ex->getMessage();
    } catch (PDOException $ex) {
        if ($connection->inTransaction()) $connection->rollBack();
        error_log($ex->getMessage());
        $error = is_constraint_error($ex) ? 'You have already claimed this item, or it is no longer available.' : 'Unable to submit your claim.';
    }
}
$page_title = 'Claim item';
require __DIR__ . '/../includes/header.php';
?>
<section class="form-panel">
<h1>Claim item</h1>
<h2><?= e($item['Description']) ?></h2>
<p><?= e($item['Category']) ?> · <?= e($item['Color']) ?></p>
<p><?= e($item['Building']) ?>, <?= e($item['RoomOrArea']) ?></p>
<p>Explain how you can prove the item belongs to you. Do not include passwords, PINs or sensitive account information.</p>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" action="<?= e(url('user/claim.php?id=' . $id)) ?>">
    <?= csrf_field() ?>
    <label>Proof of ownership <textarea name="proof_details" maxlength="500" required><?= e($proof) ?></textarea></label>
    <button type="submit">Submit claim</button>
    <a href="<?= e(url('user/browse.php')) ?>">Cancel</a>
</form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
