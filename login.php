<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

if (current_admin() !== null) {
    redirect('admin.php');
}

$error = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = normalise_email((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (limit_reached($pdo, 'login_failure', $email, LOGIN_LIMIT)) {
        // Stop here: the password is not even checked.
        audit($pdo, 'login_limited', audit_actor($email), 'too many failed logins');
        http_response_code(429);
        $error = 'Too many attempts for this address. Wait ' . LIMIT_WINDOW_MINUTES . ' minutes, then try again.';
    } else {
        $admin = verify_credentials($pdo, $email, $password);
        if ($admin !== null) {
            session_regenerate_id(true);
            $_SESSION['admin'] = $admin;
            redirect('admin.php');
        }
        $error = 'Invalid email or password.';
    }
}

page_header('Log in');
?>
<h1>Log in</h1>
<?php if ($error !== null): ?>
    <p class="flash error"><?= h($error) ?></p>
<?php endif; ?>

<form method="post" action="login.php" class="card">
    <?= csrf_field() ?>
    <label>Admin email
        <input type="email" name="email" value="<?= h($email) ?>" required autocomplete="username">
    </label>
    <label>Password
        <input type="password" name="password" required autocomplete="current-password">
    </label>
    <button type="submit">Log in</button>
</form>
<p class="muted"><a href="forgot.php">Forgot your password?</a> &middot; <a href="signup.php">Create an account</a></p>
<?php page_footer(); ?>
