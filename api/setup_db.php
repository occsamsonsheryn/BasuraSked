<?php
// TEMPORARY - one-time import of ../database.sql into the CURRENT database.
// Put in api/, push, open /api/setup_db.php?run=1  then DELETE this file.
header('Content-Type: text/plain; charset=utf-8');
ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/_db.php';   // gives $pdo (staging DB from config.php)

$exists = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
if ($exists) { echo "Table 'users' already exists. Nothing to do.\n"; exit; }

if (($_GET['run'] ?? '') !== '1') { echo "Add ?run=1 to the URL to import.\n"; exit; }

$sql = file_get_contents(__DIR__ . '/../database.sql');
if ($sql === false) { echo "Cannot read ../database.sql\n"; exit; }

$statements = preg_split('/;[ \t]*\r?\n/', $sql);
$ran = 0;
foreach ($statements as $st) {
    $st = trim($st);
    if ($st === '') continue;
    if (preg_match('/^(--[^\n]*\n\s*)*(CREATE DATABASE|USE)\b/i', $st)) continue; // not needed here
    try {
        $pdo->exec($st);
        $ran++;
    } catch (Throwable $e) {
        echo "FAILED: " . $e->getMessage() . "\n--- statement ---\n" . substr($st, 0, 200) . "\n";
        exit;
    }
}
echo "Done. $ran statements ran.\n";
echo "Tables: " . implode(', ', $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN)) . "\n";
echo "Users: " . $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() . "\n";