<?php
declare(strict_types=1);

// "Tarangkahan" is Filipino for gate.
const APP_NAME = 'Tarangkahan';

/** Draw the gate: closed on public pages, open once an admin is signed in. */
function gate_drawing(bool $open): string
{
    $bars = $open ? [14, 20, 100, 106] : [22, 36, 50, 70, 84, 98];
    $svg = '<svg class="gate" viewBox="0 0 120 90" aria-hidden="true">'
        . '<path class="arch" d="M8 88V44a52 40 0 0 1 104 0v44"/>';
    foreach ($bars as $x) {
        $svg .= '<path class="bar-line" d="M' . $x . ' 88V' . ($open ? 44 : 34) . '"/>';
    }
    if (!$open) {
        $svg .= '<path class="bar-line" d="M12 58H108"/><circle class="lock" cx="60" cy="58" r="7"/>';
    }
    return $svg . '</svg>';
}

function page_header(string $title, bool $wide = false): void
{
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> &middot; <?= h(APP_NAME) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="top">
    <a class="brand" href="index.php"><?= gate_drawing(current_admin() !== null) ?>
        <span><?= h(APP_NAME) ?><small>University admin portal</small></span></a>
    <nav>
        <?php if (current_admin() !== null): ?>
            <a href="admin.php">Logbook</a>
            <form method="post" action="logout.php">
                <?= csrf_field() ?>
                <button type="submit" class="link">Log out</button>
            </form>
        <?php else: ?>
            <a href="login.php">Log in</a>
            <a href="signup.php">Sign up</a>
        <?php endif; ?>
    </nav>
</header>
<main class="<?= $wide ? 'wide' : 'narrow' ?>">
    <?php foreach (['success', 'error', 'notice'] as $kind): ?>
        <?php if (($message = flash_get($kind)) !== null): ?>
            <p class="flash <?= h($kind) ?>"><?= h($message) ?></p>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php
}

function page_footer(): void
{
    ?>
</main>
<footer>SIA01 Laboratory 2 &middot; synthetic data only</footer>
</body>
</html>
    <?php
}
