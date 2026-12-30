<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

$message = null;
$error = null;
$localLink = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = normalise_email((string) ($_POST['email'] ?? ''));

    if (limit_reached($pdo, 'reset_requested', $email, RESET_LIMIT)) {
        audit($pdo, 'reset_limited', audit_actor($email), 'too many reset requests');
        http_response_code(429);
        $error = 'Too many reset requests for this address. Wait ' . LIMIT_WINDOW_MINUTES . ' minutes, then try again.';
    } else {
        $message = 'If an account exists for that address, a password reset link has been generated.';
        $token = issue_reset_token($pdo, $email);

        // TEACHING FIXTURE ONLY: there is no mail server. In production, email
        // the link and never display or log the raw token.
        if ($token !== null) {
            $localLink = 'reset.php?token=' . rawurlencode($token);
        }
    }
}

page_header('Forgot password');
?>
<h1>Reset your password</h1>
<?php if ($error !== null): ?>
    <p class="flash error"><?= h($error) ?></p>
<?php endif; ?>
<?php if ($message !== null): ?>
    <p class="flash notice"><?= h($message) ?></p>
<?php endif; ?>
<?php if ($localLink !== null): ?>
    <div class="flash teaching">
        <strong>Teaching mode:</strong> no email was sent and the token is not written to the audit log.
        <a href="<?= h($localLink) ?>">Open the local reset link</a>.
    </div>
<?php endif; ?>

<form method="post" action="forgot.php" class="card">
    <?= csrf_field() ?>
    <label>Admin email
        <input type="email" name="email" value="<?= h($email) ?>" required autocomplete="username">
    </label>
    <button type="submit">Generate reset link</button>
</form>
<p class="muted"><a href="login.php">Back to login</a></p>
<?php page_footer(); ?>
