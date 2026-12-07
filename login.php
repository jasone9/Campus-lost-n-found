<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/procedures.php';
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
        // Prefer the Phase 5 login procedure when installed.
        try {
            $rows = call_procedure('login_user', [$email, $password]);
            $account = $rows[0] ?? null;
        } catch (PDOException $ex) {
            // Allow login on databases where the new procedure has not been loaded yet.
            if ((int)($ex->errorInfo[1] ?? 0) !== 1305) throw $ex;
            $stmt = db()->prepare('SELECT UserID, Password, Role FROM `User` WHERE Email = ?');
            $stmt->execute([$email]);
            $account = $stmt->fetch();
            if (!$account || !password_matches($account['Password'], $password)) {
                $account = null;
            }
        }
        if ($account) {
            session_regenerate_id(true);
            $_SESSION = ['user_id' => (int)$account['UserID']];
            redirect('index.php');
        }
        $error = 'Invalid email or password.';
    } catch (InvalidArgumentException $ex) {
        $error = $ex->getMessage();
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $error = 'Unable to log in. Try again later.';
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
<p>New here? <a href="<?= e(url('register.php')) ?>">Create a regular user account</a>.</p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
