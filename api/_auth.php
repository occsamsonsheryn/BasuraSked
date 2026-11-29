
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_login(): array
{
    if (!isset($_SESSION["user"])) {
        error("Please log in first.", 401);
    }

    return $_SESSION["user"];
}

function currentUser(): array
{
    return require_login();
}

function require_role(array $allowed_roles): array
{
    $user = require_login();

    if (!in_array($user["role"], $allowed_roles, true)) {
        error("You do not have permission.", 403);
    }

    return $user;
}
