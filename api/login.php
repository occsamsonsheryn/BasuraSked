
<?php

require_once __DIR__ . "/_db.php";
require_once __DIR__ . "/_response.php";
require_once __DIR__ . "/_auth.php";
require_once __DIR__ . "/_rules.php";

check_method(["POST"]);

// Get JSON request body
$input = getJsonInput();

// Get login credentials
$email = trim($input["email"] ?? "");
$password = $input["password"] ?? "";

// Validate required fields
if ($email === "" || $password === "") {
    error("Email and password are required.", 422);
}

// Find user by email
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

// Verify email and password
if (!$user || !password_verify($password, $user["password_hash"])) {
    error("Invalid email or password.", 401);
}

// Create a new session ID
session_regenerate_id(true);

// Remove password hash from response
unset($user["password_hash"]);

// Convert IDs to integers
$user["id"] = (int) $user["id"];

$user["zone_id"] = $user["zone_id"] === null
    ? null
    : (int) $user["zone_id"];

// Store authenticated user in session
$_SESSION["user"] = $user;

// Return successful response
success([
    "message" => "Login successful.",
    "user" => $user
]);
