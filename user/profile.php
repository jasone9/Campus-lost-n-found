<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_regular();
$error = '';
$first = $user['FirstName'];
$last = $user['LastName'];
$email = $user['Email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $connection = db();
    try {
        $first = field($_POST, 'first_name', 50);
        $last = field($_POST, 'last_name', 50);
        $email = field($_POST, 'email', 100);
        $new_password = $_POST['new_password'] ?? '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Enter a valid email address.');
        }
        if (!is_string($new_password) || ($new_password !== '' &&
            (strlen($new_password) < 8 || strlen($new_password) > 128))) {
            throw new InvalidArgumentException('Use a new password between 8 and 128 bytes.');
        }
        $connection->beginTransaction();
        $stmt = $connection->prepare("SELECT Password FROM `User` WHERE UserID = ? AND Role = 'regular' FOR UPDATE");
        $stmt->execute([$user['UserID']]);
        $stored = $stmt->fetchColumn();
        if ($stored === false || !password_matches($stored, $_POST['current_password'] ?? '')) {
            throw new InvalidArgumentException('Your current password is incorrect.');
        }
        $password = $new_password === '' ? $stored : hash('sha256', $new_password);
        $stmt = $connection->prepare("UPDATE `User` SET FirstName = ?, LastName = ?, Email = ?, Password = ?
            WHERE UserID = ? AND Role = 'regular'");
        $stmt->execute([$first, $last, $email, $password, $user['UserID']]);
        $connection->commit();
        flash('Profile updated.');
        redirect('user/profile.php');
    } catch (InvalidArgumentException $ex) {
        if ($connection->inTransaction()) $connection->rollBack();
        $error = $ex->getMessage();
    } catch (PDOException $ex) {
        if ($connection->inTransaction()) $connection->rollBack();
        error_log($ex->getMessage());
        $error = is_constraint_error($ex) ? 'This email is already registered.' : 'Unable to update profile.';
    }
}

$page_title = 'My profile';
require __DIR__ . '/../includes/header.php';
?>
<section class="form-panel">
<h1>My profile</h1>
<p>View and update your own account details. Your role is regular.</p>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post">
    <?= csrf_field() ?>
    <label>First name <input name="first_name" maxlength="50" required value="<?= e($first) ?>"></label>
    <label>Last name <input name="last_name" maxlength="50" required value="<?= e($last) ?>"></label>
    <label>Email <input name="email" type="email" maxlength="100" required value="<?= e($email) ?>"></label>
    <label>Current password <input name="current_password" type="password" required autocomplete="current-password"></label>
    <label>New password (leave blank to keep your current password)
        <input name="new_password" type="password" minlength="8" maxlength="128" autocomplete="new-password">
    </label>
    <button type="submit">Save profile</button>
</form>
<p><a href="<?= e(url('user/delete_account.php')) ?>">Delete my account</a></p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
