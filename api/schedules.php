
<?php

require_once __DIR__ . "/_db.php";
require_once __DIR__ . "/_response.php";
require_once __DIR__ . "/_auth.php";
require_once __DIR__ . "/_rules.php";

$user = currentUser();
$pdo = db();

$method = $_SERVER["REQUEST_METHOD"];

// GET: View schedules
if ($method === "GET") {

    if (isset($_GET["id"])) {

        $id = getId();

        $stmt = $pdo->prepare("
            SELECT *
            FROM collection_schedules
            WHERE id = ?
        ");

        $stmt->execute([$id]);
        $schedule = $stmt->fetch();

        if (!$schedule) {
            error("Schedule not found.", 404);
        }

        requireZone($user, (int)$schedule["zone_id"]);

        success(["schedule" => $schedule]);
    }

    if ($user["role"] === "environment_office") {

        $stmt = $pdo->query("
            SELECT *
            FROM collection_schedules
            ORDER BY id ASC
        ");

        success(["schedules" => $stmt->fetchAll()]);
    }

    $stmt = $pdo->prepare("
        SELECT *
        FROM collection_schedules
        WHERE zone_id = ?
        ORDER BY id ASC
    ");

    $stmt->execute([(int)$user["zone_id"]]);

    success(["schedules" => $stmt->fetchAll()]);
}

// POST: Create schedule (Environment Office only)
if ($method === "POST") {

    requireEnvironmentOffice($user);

    $input = getJsonInput();

    $zoneId = filter_var(
        $input["zone_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $garbageType = trim($input["garbage_type"] ?? "");
    $collectionDay = trim($input["collection_day"] ?? "");

    if (!$zoneId || $garbageType === "" || $collectionDay === "") {
        error("Zone ID, garbage type, and collection day are required.", 422);
    }

    validateZone($pdo, (int)$zoneId);
    validateGarbageType($garbageType);
    validateCollectionDay($collectionDay);

    $stmt = $pdo->prepare("
        INSERT INTO collection_schedules
            (zone_id, garbage_type, collection_day)
        VALUES (?, ?, ?)
    ");

    $stmt->execute([
        (int)$zoneId,
        $garbageType,
        $collectionDay
    ]);

    success([
        "message" => "Schedule created successfully.",
        "id" => (int)$pdo->lastInsertId()
    ], 201);
}

// PUT: Update schedule
if ($method === "PUT") {

    $id = getId();

    $stmt = $pdo->prepare("
        SELECT *
        FROM collection_schedules
        WHERE id = ?
    ");

    $stmt->execute([$id]);
    $schedule = $stmt->fetch();

    if (!$schedule) {
        error("Schedule not found.", 404);
    }

    $input = getJsonInput();

    // Collection Crew can only update collection status
    if ($user["role"] === "collection_crew") {

        requireZone($user, (int)$schedule["zone_id"]);

        if (
            count($input) !== 1 ||
            !array_key_exists("collection_status", $input)
        ) {
            error("Crew can only update collection status.", 403);
        }

        $status = trim($input["collection_status"]);

        validateCollectionStatus($status);

        $stmt = $pdo->prepare("
            UPDATE collection_schedules
            SET
                collection_status = ?,
                status_updated_by = ?,
                status_updated_at = NOW()
            WHERE id = ?
        ");

        $stmt->execute([
            $status,
            (int)$user["id"],
            $id
        ]);

        success([
            "message" => "Collection status updated successfully."
        ]);
    }

    // Only Environment Office can update schedule details
    requireEnvironmentOffice($user);

    $zoneId = filter_var(
        $input["zone_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $garbageType = trim($input["garbage_type"] ?? "");
    $collectionDay = trim($input["collection_day"] ?? "");

    if (!$zoneId || $garbageType === "" || $collectionDay === "") {
        error("Zone ID, garbage type, and collection day are required.", 422);
    }

    validateZone($pdo, (int)$zoneId);
    validateGarbageType($garbageType);
    validateCollectionDay($collectionDay);

    $stmt = $pdo->prepare("
        UPDATE collection_schedules
        SET
            zone_id = ?,
            garbage_type = ?,
            collection_day = ?
        WHERE id = ?
    ");

    $stmt->execute([
        (int)$zoneId,
        $garbageType,
        $collectionDay,
        $id
    ]);

    success([
        "message" => "Schedule updated successfully."
    ]);
}

// DELETE: Delete schedule (Environment Office only)
if ($method === "DELETE") {

    requireEnvironmentOffice($user);

    $id = getId();

    $stmt = $pdo->prepare("
        SELECT id
        FROM collection_schedules
        WHERE id = ?
    ");

    $stmt->execute([$id]);

    if (!$stmt->fetch()) {
        error("Schedule not found.", 404);
    }

    $stmt = $pdo->prepare("
        DELETE FROM collection_schedules
        WHERE id = ?
    ");

    $stmt->execute([$id]);

    success([
        "message" => "Schedule deleted successfully."
    ]);
}

// Unsupported method
header("Allow: GET, POST, PUT, DELETE");
error("Method not allowed.", 405);
