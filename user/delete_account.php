<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_regular();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $connection = db();
    try {
        $connection->beginTransaction();
        $stmt = $connection->prepare("SELECT Password FROM `User` WHERE UserID = ? AND Role = 'regular' FOR UPDATE");
        $stmt->execute([$user['UserID']]);
        $stored = $stmt->fetchColumn();
        if ($stored === false || !password_matches($stored, $_POST['password'] ?? '')) {
            throw new InvalidArgumentException('Your password is incorrect.');
        }
        // RESTRICT protects item and claim records. Never delete those records automatically.
        $stmt = $connection->prepare("DELETE FROM `User` WHERE UserID = ? AND Role = 'regular'");
        $stmt->execute([$user['UserID']]);
        if ($stmt->rowCount() !== 1) {
            throw new InvalidArgumentException('Unable to delete this account.');
        }
        $connection->commit();
        $_SESSION = [];
        session_regenerate_id(true);
        flash('Your account has been deleted.');
        redirect('login.php');
    } catch (InvalidArgumentException $ex) {
        if ($connection->inTransaction()) $connection->rollBack();
        $error = $ex->getMessage();
    } catch (PDOException $ex) {
        if ($connection->inTransaction()) $connection->rollBack();
        error_log($ex->getMessage());
        $error = is_constraint_error($ex)
            ? 'Your account has related reports or claims. These must be resolved before it can be deleted.'
            : 'Unable to delete your account.';
    }
}
$page_title = 'Delete my account';
require __DIR__ . '/../includes/header.php';
?>
<section class="form-panel">
<h1>Delete my account</h1>
<p>This permanently deletes your account. Accounts with related reports or claims cannot be deleted until those records are resolved.</p>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" data-confirm="Permanently delete your account?">
    <?= csrf_field() ?>
    <label>Confirm your password <input name="password" type="password" required autocomplete="current-password"></label>
    <button type="submit" class="danger">Delete my account</button>
    <a href="<?= e(url('user/profile.php')) ?>">Cancel</a>
</form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
