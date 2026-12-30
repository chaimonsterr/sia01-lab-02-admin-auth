<?php
declare(strict_types=1);

/**
 * My own tests for the parts I added to the starter code.
 * Run: php tests/my_tests.php
 */

require __DIR__ . '/../helpers.php';
require __DIR__ . '/../auth.php';

const EMAIL = 'registrar@university.example';
const PASSWORD = 'CampusGate2026';

$failed = 0;

function new_db(): PDO
{
    $pdo = new PDO('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec(file_get_contents(__DIR__ . '/schema.sqlite.sql'));
    return $pdo;
}

function report(string $name, bool $passed): void
{
    global $failed;
    echo ($passed ? 'PASS ' : 'FAIL ') . $name . "\n";
    $failed += $passed ? 0 : 1;
}

function reset_is_rejected(PDO $pdo, string $token): bool
{
    try {
        reset_password_with_token($pdo, $token, 'AnotherGate2026');
        return false;
    } catch (DomainException) {
        return true;
    }
}

// 1. The limit starts at the 5th failure, not before.
$pdo = new_db();
create_admin($pdo, EMAIL, PASSWORD);
for ($i = 1; $i <= 4; $i++) {
    verify_credentials($pdo, EMAIL, 'WrongPass12345');
}
$afterFour = limit_reached($pdo, 'login_failure', EMAIL, LOGIN_LIMIT);
verify_credentials($pdo, EMAIL, 'WrongPass12345');
$afterFive = limit_reached($pdo, 'login_failure', EMAIL, LOGIN_LIMIT);
report('login limit starts after 5 failures', !$afterFour && $afterFive);

// 2. One locked address does not lock another one.
report('another address is not limited', !limit_reached($pdo, 'login_failure', 'dean@university.example', LOGIN_LIMIT));

// 3. Old failures stop counting once they leave the 15-minute window.
$pdo->exec("UPDATE audit_log SET created_at = '" . gmdate('Y-m-d H:i:s', time() - 16 * 60) . "'");
report('failures older than 15 minutes do not count', !limit_reached($pdo, 'login_failure', EMAIL, LOGIN_LIMIT));

// 4. A successful login clears the count.
$pdo = new_db();
create_admin($pdo, EMAIL, PASSWORD);
for ($i = 1; $i <= 4; $i++) {
    verify_credentials($pdo, EMAIL, 'WrongPass12345');
}
verify_credentials($pdo, EMAIL, PASSWORD);
verify_credentials($pdo, EMAIL, 'WrongPass12345');
report('a successful login clears the count', !limit_reached($pdo, 'login_failure', EMAIL, LOGIN_LIMIT));

// 5. Unknown addresses reach the reset limit the same way as known ones.
$pdo = new_db();
for ($i = 1; $i <= 3; $i++) {
    issue_reset_token($pdo, 'nobody@university.example');
}
report('unknown address also reaches the reset limit', limit_reached($pdo, 'reset_requested', 'nobody@university.example', RESET_LIMIT));

// 6. Using one link closes the other unused links.
$pdo = new_db();
create_admin($pdo, EMAIL, PASSWORD);
$first = issue_reset_token($pdo, EMAIL);
$second = issue_reset_token($pdo, EMAIL);
reset_password_with_token($pdo, $second, 'FreshGate2026');
report('using one link closes the older link', reset_is_rejected($pdo, $first));

// 7. A password typed in the email box is not saved in the log.
$pdo = new_db();
verify_credentials($pdo, 'MySecretPass99', 'x');
$actor = $pdo->query('SELECT actor FROM audit_log')->fetchColumn();
report('text that is not an email is not logged', $actor === '(not a university email)');

// 8. The made-up hash costs the same work as a real one and matches nothing.
$real = password_get_info(password_hash(PASSWORD, PASSWORD_DEFAULT));
$dummy = password_get_info(dummy_hash());
report('dummy hash has the same type and cost as a real hash', $real === $dummy && !password_verify(PASSWORD, dummy_hash()));

echo $failed === 0 ? "\nAll 8 of my tests passed.\n" : "\n{$failed} test(s) failed.\n";
exit($failed === 0 ? 0 : 1);
