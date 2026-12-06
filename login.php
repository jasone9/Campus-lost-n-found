<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect('index.php');
$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    try {
        $email = field($_POST, 'email', 100);
        $password = $_POST['password'] ?? '';
        if (!is_string($password) || strlen($password) > 1024) {
            throw new InvalidArgumentException('Invalid email or password.');
        }
        // Existing Phase 3 accounts use SHA-256; also accept password_hash() hashes.
        $stmt = db()->prepare('SELECT UserID, Password, Role FROM `User` WHERE Email = ?');
        $stmt->execute([$email]);
        $account = $stmt->fetch();
        $valid = false;
        if ($account) {
            $stored = $account['Password'];
            $valid = preg_match('/^[a-f0-9]{64}$/i', $stored)
                ? hash_equals(strtolower($stored), hash('sha256', $password))
                : password_verify($password, $stored);
        }
        if ($valid) {
            session_regenerate_id(true);
            $_SESSION = ['user_id' => (int)$account['UserID']];
            redirect('index.php');
        }
        $error = 'Invalid email or password.';
    } catch (InvalidArgumentException $ex) {
        $error = $ex->getMessage();
    }
}
$page_title = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<section class="form-panel">
<h1>Log in</h1>
<p>Sign in to report, find, or manage lost items.</p>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post">
    <?= csrf_field() ?>
    <label>Email <input name="email" type="email" maxlength="100" value="<?= e($email) ?>" required autocomplete="username"></label>
    <label>Password <input name="password" type="password" required autocomplete="current-password"></label>
    <button type="submit">Log in</button>
</form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
