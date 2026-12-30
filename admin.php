<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

$admin = require_admin();

// What each event name means in plain words, and which colour group it is in.
const EVENT_LABELS = [
    'admin_signup' => ['Account created', 'ok'],
    'login_success' => ['Let in', 'ok'],
    'login_failure' => ['Turned away', 'bad'],
    'login_limited' => ['Blocked: too many logins', 'bad'],
    'reset_requested' => ['Reset link requested', 'info'],
    'reset_limited' => ['Blocked: too many resets', 'bad'],
    'reset_completed' => ['Password changed', 'info'],
    'logout' => ['Signed out', 'info'],
];

// Count each event from the last 24 hours for the three totals.
$stmt = $pdo->prepare('SELECT event, COUNT(*) FROM audit_log WHERE created_at > ? GROUP BY event');
$stmt->execute([gmdate('Y-m-d H:i:s', time() - 86400)]);
$counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
$letIn = $counts['login_success'] ?? 0;
$stopped = ($counts['login_failure'] ?? 0) + ($counts['login_limited'] ?? 0) + ($counts['reset_limited'] ?? 0);
$changed = $counts['reset_completed'] ?? 0;

$logs = $pdo->query('SELECT event, actor, ip, created_at, detail FROM audit_log ORDER BY id DESC LIMIT 20')->fetchAll();

page_header('Gate logbook', true);
?>
<h1>Gate logbook</h1>
<p>Signed in as <strong><?= h($admin['email']) ?></strong>.</p>

<dl class="totals">
    <div><dt>Let in</dt><dd><?= h((string) $letIn) ?></dd></div>
    <div><dt>Turned away or blocked</dt><dd><?= h((string) $stopped) ?></dd></div>
    <div><dt>Passwords changed</dt><dd><?= h((string) $changed) ?></dd></div>
</dl>
<p class="muted">Totals cover the last 24 hours.</p>

<section>
    <h2>Last 20 events</h2>
    <p class="muted">Times are UTC. Passwords and raw reset tokens are never recorded.</p>
    <div class="scroll">
    <table>
        <thead><tr><th>Time</th><th>What happened</th><th>Who</th><th>IP</th><th>Detail</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $log): ?>
            <?php [$label, $group] = EVENT_LABELS[$log['event']] ?? [$log['event'], 'info']; ?>
            <tr>
                <td class="time"><?= h($log['created_at']) ?></td>
                <td><span class="tag <?= h($group) ?>"><?= h($label) ?></span><br><code><?= h($log['event']) ?></code></td>
                <td><?= h($log['actor'] ?? '') ?></td>
                <td><?= h($log['ip']) ?></td>
                <td><?= h($log['detail'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
<?php page_footer(); ?>
