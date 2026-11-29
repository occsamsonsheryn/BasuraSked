
<?php

header("Content-Type: application/json; charset=utf-8");

// Check allowed HTTP methods.
function check_method(array $allowed): void
{
    $method = $_SERVER["REQUEST_METHOD"];

    if (!in_array($method, $allowed, true)) {
        header("Allow: " . implode(", ", $allowed));
        error("Method not allowed.", 405);
    }
}

// Role permissions.
function requireResident(array $user): void
{
    if ($user["role"] !== "resident") {
        error("Only residents can perform this action.", 403);
    }
}

function requireEnvironmentOffice(array $user): void
{
    if ($user["role"] !== "environment_office") {
        error("Only the Environment Office can perform this action.", 403);
    }
}

function requireZone(array $user, int $zoneId): void
{
    if (
        $user["role"] !== "environment_office" &&
        (int)$user["zone_id"] !== $zoneId
    ) {
        error("You do not have access to this zone.", 403);
    }
}

// Validate that a zone exists.
function validateZone(PDO $pdo, int $zoneId): void
{
    $stmt = $pdo->prepare(
        "SELECT id FROM zones WHERE id = ?"
    );

    $stmt->execute([$zoneId]);

    if (!$stmt->fetch()) {
        error("Invalid zone.", 422);
    }
}

// Validate garbage type.
function validateGarbageType(string $type): void
{
    $allowed = [
        "Biodegradable",
        "Non-Biodegradable",
        "Recyclable",
        "Residual"
    ];

    if (!in_array($type, $allowed, true)) {
        error("Invalid garbage type.", 422);
    }
}

// Validate collection day.
function validateCollectionDay(string $day): void
{
    $allowed = [
        "Monday",
        "Tuesday",
        "Wednesday",
        "Thursday",
        "Friday",
        "Saturday",
        "Sunday"
    ];

    if (!in_array($day, $allowed, true)) {
        error("Invalid collection day.", 422);
    }
}

// Validate collection status.
function validateCollectionStatus(string $status): void
{
    $allowed = [
        "Pending",
        "In Progress",
        "Completed"
    ];

    if (!in_array($status, $allowed, true)) {
        error("Invalid collection status.", 422);
    }
}
