<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect('index.php');
$error = '';
$first = $last = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    try {
        $first = field($_POST, 'first_name', 50);
        $last = field($_POST, 'last_name', 50);
        $email = field($_POST, 'email', 100);
        $password = $_POST['password'] ?? '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Enter a valid email.');
        if (!is_string($password) || strlen($password) < 8 || strlen($password) > 128) {
            throw new InvalidArgumentException('Use a password between 8 and 128 bytes.');
        }
        $stmt = db()->prepare("INSERT INTO `User` (FirstName, LastName, Email, Password, Role) VALUES (?, ?, ?, ?, 'regular')");
        $stmt->execute([$first, $last, $email, hash('sha256', $password)]);
        flash('Account created. You can now log in.');
        redirect('login.php');
    } catch (InvalidArgumentException $ex) {
        $error = $ex->getMessage();
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $error = is_constraint_error($ex) ? 'This email is already registered.' : 'Unable to create account.';
    }
}
$page_title = 'Register';
require __DIR__ . '/includes/header.php';
?>
<section class="form-panel">
<h1>Create a regular user account</h1>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post">
    <?= csrf_field() ?>
    <label>First name <input name="first_name" maxlength="50" value="<?= e($first) ?>" required></label>
    <label>Last name <input name="last_name" maxlength="50" value="<?= e($last) ?>" required></label>
    <label>Email <input name="email" type="email" maxlength="100" value="<?= e($email) ?>" required></label>
    <label>Password (at least 8 characters) <input name="password" type="password" minlength="8" maxlength="128" required autocomplete="new-password"></label>
    <button type="submit">Register</button>
</form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
