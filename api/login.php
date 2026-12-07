
<?php

require_once __DIR__ . "/_db.php";
require_once __DIR__ . "/_response.php";
require_once __DIR__ . "/_auth.php";
require_once __DIR__ . "/_rules.php";

check_method(["POST"]);

$input = getJsonInput();

$email = trim($input["email"] ?? "");
$password = $input["password"] ?? "";


if ($email === "" || $password === "") {
    error("Email and password are required.", 422);
}


$stmt = $pdo->prepare("
    SELECT
        id,
        full_name,
        email,
        password_hash,
        role,
        zone_id
    FROM users
    WHERE email = ?
    LIMIT 1
");

$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user["password_hash"])) {
    error("Invalid email or password.", 401);
}

session_regenerate_id(true);

unset($user["password_hash"]);


$user["id"] = (int) $user["id"];

$user["zone_id"] = $user["zone_id"] === null
    ? null
    : (int) $user["zone_id"];

$_SESSION["user"] = $user;

success([
    "message" => "Login successful.",
    "user" => $user
]);
