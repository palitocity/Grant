<?php
declare(strict_types=1);

// Run from the Grant project directory with: php scripts/production-setup.php
// Creates/resets an administrator and imports 30 recipient names from winners.csv.
if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

require_once dirname(__DIR__) . '/config/database.php';

$username = trim((string) (getenv('GRANT_ADMIN_USERNAME') ?: 'siteadmin'));
$displayName = trim((string) (getenv('GRANT_ADMIN_NAME') ?: 'Site Administrator'));
if ($username === '' || $displayName === '') {
    fwrite(STDERR, "Set GRANT_ADMIN_USERNAME and GRANT_ADMIN_NAME to non-empty values.\n");
    exit(1);
}

$namesFile = __DIR__ . '/winners.csv';
if (!is_file($namesFile) || !is_readable($namesFile)) {
    fwrite(STDERR, "Create scripts/winners.csv with exactly 30 authorized public display names, one per line. No changes made.\n");
    exit(1);
}
$names = array_values(array_filter(array_map('trim', file($namesFile, FILE_IGNORE_NEW_LINES)), static fn($name) => $name !== ''));
if (count($names) !== 30 || count(array_unique($names)) !== 30) {
    fwrite(STDERR, "scripts/winners.csv must contain exactly 30 unique, non-empty names (one per line). No changes made.\n");
    exit(1);
}
foreach ($names as $name) {
    if (mb_strlen($name) > 150) {
        fwrite(STDERR, "Each public display name must be 150 characters or fewer. No changes made.\n");
        exit(1);
    }
}

fwrite(STDOUT, "New password for {$username} (12+ characters): ");
$password = trim((string) fgets(STDIN));
if (strlen($password) < 12 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/\d/', $password) || !preg_match('/[^A-Za-z0-9]/', $password)) {
    fwrite(STDERR, "Use at least 12 characters with upper, lower, number, and symbol. No changes made.\n");
    exit(1);
}

$db = db();
$db->begin_transaction();
try {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare('INSERT INTO admins (username,password_hash,display_name,must_change_password,is_active) VALUES (?,?,?,0,1) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),display_name=VALUES(display_name),must_change_password=0,is_active=1');
    $stmt->bind_param('sss', $username, $hash, $displayName);
    $stmt->execute();

    $grantIds = [];
    $result = $db->query("SELECT id FROM grant_types WHERE status='active' ORDER BY id");
    while ($row = $result->fetch_assoc()) $grantIds[] = (int) $row['id'];
    if (!$grantIds) throw new RuntimeException('No active grant types found; import the Grant seed data first.');

    $winner = $db->prepare("INSERT INTO winners (application_id,grant_type_id,public_display_name,status,award_date,success_note,is_public,created_by) SELECT NULL,?,?, 'Awarded', ?, NULL, 1, a.id FROM admins a WHERE a.username=? AND NOT EXISTS (SELECT 1 FROM winners w WHERE w.public_display_name=? AND w.grant_type_id=? AND w.award_date=?) LIMIT 1");
    foreach ($names as $index => $name) {
        $grantId = $grantIds[$index % count($grantIds)];
        $date = date('Y-m-d', strtotime('-' . (30 - $index) . ' days'));
        $winner->bind_param('issssis', $grantId, $name, $date, $username, $name, $grantId, $date);
        $winner->execute();
    }

    $db->commit();
    fwrite(STDOUT, "Admin '{$username}' is active with a new password. Recipient records inserted where missing: " . count($names) . ".\n");
} catch (Throwable $e) {
    $db->rollback();
    fwrite(STDERR, "Setup failed; transaction rolled back: " . $e->getMessage() . "\n");
    exit(1);
}
