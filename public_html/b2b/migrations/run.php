<?php
/**
 * CLI-only migration runner for AskVisa B2B.
 *
 * Usage:  php run.php
 *
 * - Refuses to run under HTTP (web requests).
 * - Iterates *.sql files in this directory in sorted order.
 * - Tracks applied migrations in a `_migrations` table.
 * - Re-running is idempotent (skips already-applied files).
 *
 * Created by T16.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo 'Forbidden: CLI only.';
    exit(1);
}

require_once dirname(__DIR__) . '/auth.php';

$db = getDB();

// Ensure _migrations tracking table exists
$db->exec("CREATE TABLE IF NOT EXISTS _migrations (
    filename VARCHAR(255) NOT NULL PRIMARY KEY,
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
)");

// Get already-applied migrations
$applied = [];
$rows = $db->query("SELECT filename FROM _migrations")->fetchAll(PDO::FETCH_COLUMN);
foreach ($rows as $f) {
    $applied[$f] = true;
}

// Find all *.sql files in this directory, sorted
$dir = __DIR__;
$files = glob($dir . '/*.sql');
sort($files);

$count = 0;
foreach ($files as $file) {
    $basename = basename($file);
    if (isset($applied[$basename])) {
        echo "[SKIP]  $basename (already applied)\n";
        continue;
    }

    echo "[APPLY] $basename ... ";
    $sql = file_get_contents($file);

    try {
        // Execute multi-statement SQL
        $db->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
        $db->exec($sql);
        $db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

        // Record migration
        $stmt = $db->prepare("INSERT INTO _migrations (filename) VALUES (?)");
        $stmt->execute([$basename]);

        echo "OK\n";
        $count++;
    } catch (PDOException $e) {
        echo "FAILED\n";
        echo "  Error: " . $e->getMessage() . "\n";
        exit(1);
    }
}

if ($count === 0) {
    echo "\nAll migrations are up to date.\n";
} else {
    echo "\nApplied $count migration(s) successfully.\n";
}
