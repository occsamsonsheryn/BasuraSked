<?php

// Loads DB settings from ONE of these (first one found):
//   1. ../../config.php   -> created on the server (staging/production)
//   2. config.local.php   -> your laptop (git-ignored)

function load_db_config(): array
{
    $server = __DIR__ . '/../../config.php';
    if (is_file($server)) {
        return require $server;
    }

    $local = __DIR__ . '/config.local.php';
    if (is_file($local)) {
        return require $local;
    }

    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'No database config found.']);
    exit;
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $c = load_db_config();

        try {
            $pdo = new PDO(
                "mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4",
                $c['db_user'],
                $c['db_pass'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            // Real reason goes to the server error log, not the browser
            error_log('DB connection failed: ' . $e->getMessage());

            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => 'Database connection failed.',
                'debug' => $e->getMessage()
            ]);
            exit;
        }
    }

    return $pdo;
}

    $pdo = db();