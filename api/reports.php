
<?php

require_once __DIR__ . '/_db.php';
require_once __DIR__ . '/_response.php';
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_rules.php';

$user = currentUser();
$pdo = db();

switch ($_SERVER['REQUEST_METHOD']) {

    // ==========================================
    // GET: VIEW MISSED PICKUP REPORTS
    // ==========================================

    case 'GET':

        $role = $user['role'];

        // RESIDENT: View own reports only
        if ($role === 'resident') {

            if (isset($_GET['id'])) {

                $id = getId();

                $stmt = $pdo->prepare(
                    'SELECT * FROM missed_pickup_reports
                     WHERE id = ? AND resident_id = ?'
                );

                $stmt->execute([$id, $user['id']]);

                $report = $stmt->fetch();

                if (!$report) {
                    error('Report not found.', 404);
                }

                success($report);
            }

            $stmt = $pdo->prepare(
                'SELECT * FROM missed_pickup_reports
                 WHERE resident_id = ?
                 ORDER BY created_at DESC'
            );

            $stmt->execute([$user['id']]);

        }

        // ENVIRONMENT OFFICE: View all reports
        elseif ($role === 'environment_office') {

            $sql = '
                SELECT
                    r.*,
                    resident.full_name AS resident_name,
                    z.name AS zone_name,
                    crew.full_name AS assigned_crew_name
                FROM missed_pickup_reports r
                JOIN users resident
                    ON resident.id = r.resident_id
                JOIN zones z
                    ON z.id = r.zone_id
                LEFT JOIN users crew
                    ON crew.id = r.assigned_crew_id
            ';

            if (isset($_GET['id'])) {

                $id = getId();

                $stmt = $pdo->prepare(
                    $sql . ' WHERE r.id = ?'
                );

                $stmt->execute([$id]);

                $report = $stmt->fetch();

                if (!$report) {
                    error('Report not found.', 404);
                }

                success($report);
            }

            $stmt = $pdo->query(
                $sql . ' ORDER BY r.created_at DESC'
            );

        }

        // COLLECTION CREW: View assigned reports only
        elseif ($role === 'collection_crew') {

            $sql = '
                SELECT
                    r.*,
                    resident.full_name AS resident_name,
                    z.name AS zone_name
                FROM missed_pickup_reports r
                JOIN users resident
                    ON resident.id = r.resident_id
                JOIN zones z
                    ON z.id = r.zone_id
                WHERE r.assigned_crew_id = ?
            ';

            if (isset($_GET['id'])) {

                $id = getId();

                $stmt = $pdo->prepare(
                    $sql . ' AND r.id = ?'
                );

                $stmt->execute([$user['id'], $id]);

                $report = $stmt->fetch();

                if (!$report) {
                    error('Assigned report not found.', 404);
                }

                success($report);
            }

            $stmt = $pdo->prepare(
                $sql . ' ORDER BY r.created_at DESC'
            );

            $stmt->execute([$user['id']]);

        }

        else {
            error('Unauthorized access.', 403);
        }

        success($stmt->fetchAll());


    // ==========================================
    // POST: RESIDENT SUBMITS A REPORT
    // ==========================================

    case 'POST':

        requireResident($user);

        $input = getJsonInput();

        $reportDate = $input['report_date'] ?? '';

        if (
            !is_string($reportDate) ||
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $reportDate)
        ) {
            error('A valid report date is required (YYYY-MM-DD).', 422);
        }

        $date = DateTime::createFromFormat('!Y-m-d', $reportDate);

        if (
            !$date ||
            $date->format('Y-m-d') !== $reportDate ||
            $reportDate > date('Y-m-d')
        ) {
            error('Invalid report date.', 422);
        }

        if ($user['zone_id'] === null) {
            error('You do not have an assigned zone.', 403);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO missed_pickup_reports
             (zone_id, resident_id, status, report_date)
             VALUES (?, ?, "Open", ?)'
        );

        $stmt->execute([
            $user['zone_id'],
            $user['id'],
            $reportDate
        ]);

        success([
            'id' => (int)$pdo->lastInsertId(),
            'zone_id' => $user['zone_id'],
            'resident_id' => $user['id'],
            'status' => 'Open',
            'report_date' => $reportDate,
            'message' => 'Missed pickup report submitted successfully.'
        ], 201);


    // ==========================================
    // PUT: ASSIGN OR UPDATE A REPORT
    // ==========================================

    case 'PUT':

        $id = getId();
        $input = getJsonInput();

        // ENVIRONMENT OFFICE: Assign report to crew
        if ($user['role'] === 'environment_office') {

            if (
                count($input) !== 1 ||
                !array_key_exists('assigned_crew_id', $input)
            ) {
                error(
                    'Only the assigned_crew_id field can be updated.',
                    403
                );
            }

            $crewId = filter_var(
                $input['assigned_crew_id'],
                FILTER_VALIDATE_INT
            );

            if (!$crewId || $crewId <= 0) {
                error('A valid collection crew ID is required.', 422);
            }

            // Find report and its zone
            $stmt = $pdo->prepare(
                'SELECT id, zone_id, status
                 FROM missed_pickup_reports
                 WHERE id = ?'
            );

            $stmt->execute([$id]);

            $report = $stmt->fetch();

            if (!$report) {
                error('Report not found.', 404);
            }

            if ($report['status'] === 'Resolved') {
                error('Resolved reports cannot be reassigned.', 409);
            }

            // Verify crew role and matching zone
            $stmt = $pdo->prepare(
                'SELECT id
                 FROM users
                 WHERE id = ?
                   AND role = "collection_crew"
                   AND zone_id = ?'
            );

            $stmt->execute([
                $crewId,
                $report['zone_id']
            ]);

            if (!$stmt->fetch()) {
                error(
                    'The selected crew member is invalid or belongs to another zone.',
                    422
                );
            }

            $stmt = $pdo->prepare(
                'UPDATE missed_pickup_reports
                 SET assigned_crew_id = ?,
                     assigned_by = ?,
                     assigned_at = CURRENT_TIMESTAMP,
                     status = "Assigned"
                 WHERE id = ?'
            );

            $stmt->execute([
                $crewId,
                $user['id'],
                $id
            ]);

            success([
                'message' => 'Report assigned successfully.',
                'assigned_crew_id' => $crewId,
                'status' => 'Assigned'
            ]);
        }

        // COLLECTION CREW: Update assigned report status
        elseif ($user['role'] === 'collection_crew') {

            if (
                count($input) !== 1 ||
                !array_key_exists('status', $input)
            ) {
                error('Only the status field can be updated.', 403);
            }

            $newStatus = $input['status'];

            if (!in_array(
                $newStatus,
                ['In Progress', 'Resolved'],
                true
            )) {
                error('Invalid report status.', 422);
            }

            $stmt = $pdo->prepare(
                'SELECT id, status
                 FROM missed_pickup_reports
                 WHERE id = ?
                   AND assigned_crew_id = ?'
            );

            $stmt->execute([
                $id,
                $user['id']
            ]);

            $report = $stmt->fetch();

            if (!$report) {
                error(
                    'Report not found or not assigned to you.',
                    404
                );
            }

            // Enforce the correct status sequence
            if (
                $report['status'] === 'Assigned' &&
                $newStatus !== 'In Progress'
            ) {
                error(
                    'You must mark the report In Progress first.',
                    409
                );
            }

            if (
                $report['status'] === 'In Progress' &&
                $newStatus !== 'Resolved'
            ) {
                error(
                    'The report is already In Progress.',
                    409
                );
            }

            if ($report['status'] === 'Resolved') {
                error('This report is already resolved.', 409);
            }

            $stmt = $pdo->prepare(
                'UPDATE missed_pickup_reports
                 SET status = ?,
                     resolved_by = CASE
                         WHEN ? = "Resolved" THEN ?
                         ELSE resolved_by
                     END,
                     resolved_at = CASE
                         WHEN ? = "Resolved" THEN CURRENT_TIMESTAMP
                         ELSE NULL
                     END
                 WHERE id = ?
                   AND assigned_crew_id = ?'
            );

            $stmt->execute([
                $newStatus,
                $newStatus,
                $user['id'],
                $newStatus,
                $id,
                $user['id']
            ]);

            if ($stmt->rowCount() !== 1) {
                error('Report could not be updated.', 409);
            }

            success([
                'message' => 'Report status updated successfully.',
                'status' => $newStatus
            ]);
        }

        else {
            error('You are not authorized to update reports.', 403);
        }


    default:
        error('Method not allowed.', 405);
}
