<?php

require_once __DIR__ . '/_db.php';
require_once __DIR__ . '/_response.php';
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_rules.php';

$user = currentUser();
requireEnvironmentOffice($user);

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    error('Method not allowed.', 405);
}

$sql = '
    SELECT id, full_name, zone_id
    FROM users
    WHERE role = "collection_crew"
    ORDER BY zone_id, full_name
';

$stmt = $pdo->query($sql);
success($stmt->fetchAll());
