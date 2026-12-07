<?php
// TEMPORARY - delete after use. Put in api/ and open /api/debug.php
header('Content-Type: text/plain; charset=utf-8');
ini_set('display_errors', '1');
error_reporting(E_ALL);

echo "PHP: " . PHP_VERSION . "\n";

try {
    require_once __DIR__ . '/_db.php';
    echo "DB connect: OK\n";
} catch (Throwable $e) {
    echo "DB connect FAILED: " . $e->getMessage() . "\n"; exit;
}

try {
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables: " . (implode(', ', $tables) ?: '(none - database is empty)') . "\n";
    $n = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    echo "Users in table: $n\n";
    $u = $pdo->query("SELECT email, role FROM users")->fetchAll();
    foreach ($u as $r) echo " - {$r['email']} ({$r['role']})\n";
} catch (Throwable $e) {
    echo "QUERY FAILED: " . $e->getMessage() . "\n";
}

try {
    session_start();
    echo "Session: OK (" . session_save_path() . ")\n";
} catch (Throwable $e) {
    echo "Session FAILED: " . $e->getMessage() . "\n";
}