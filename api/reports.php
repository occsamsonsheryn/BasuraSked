<?php

require_once __DIR__ . '/_db.php';
require_once __DIR__ . '/_response.php';
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_rules.php';

$user = currentUser();
$pdo = db();

switch ($_SERVER['REQUEST_METHOD']) {

    case 'GET':

        if ($user['role'] === 'resident') {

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

        } elseif ($user['role'] === 'environment_office') {

            if (isset($_GET['id'])) {

                $id = getId();

                $stmt = $pdo->prepare(
                    'SELECT * FROM missed_pickup_reports WHERE id = ?'
                );

                $stmt->execute([$id]);

                $report = $stmt->fetch();

                if (!$report) {
                    error('Report not found.', 404);
                }

                success($report);
            }

            $stmt = $pdo->query(
                'SELECT r.*, u.full_name AS resident_name,
                        z.name AS zone_name
                 FROM missed_pickup_reports r
                 JOIN users u ON u.id = r.resident_id
                 JOIN zones z ON z.id = r.zone_id
                 ORDER BY r.created_at DESC'
            );

        } else {

            error('Collection crew cannot access missed pickup reports.', 403);
        }

        success($stmt->fetchAll());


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

        // Zone and resident ID are obtained from authentication.
        // Never trust IDs supplied by the React application.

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


    case 'PUT':

        requireEnvironmentOffice($user);

        $id = getId();
        $input = getJsonInput();

        // Only the status field is accepted.
        if (
            count($input) !== 1 ||
            !array_key_exists('status', $input)
        ) {
            error('Only the status field can be updated.', 403);
        }

        if ($input['status'] !== 'Resolved') {
            error('The Environment Office can only resolve reports.', 409);
        }

        $stmt = $pdo->prepare(
            'SELECT id, status
             FROM missed_pickup_reports
             WHERE id = ?'
        );

        $stmt->execute([$id]);

        $report = $stmt->fetch();

        if (!$report) {
            error('Report not found.', 404);
        }

        if ($report['status'] === 'Resolved') {
            error('This report has already been resolved.', 409);
        }

        $stmt = $pdo->prepare(
            'UPDATE missed_pickup_reports
             SET status = "Resolved",
                 resolved_by = ?,
                 resolved_at = CURRENT_TIMESTAMP
             WHERE id = ? AND status = "Open"'
        );

        $stmt->execute([$user['id'], $id]);

        if ($stmt->rowCount() !== 1) {
            error('Report could not be resolved.', 409);
        }

        success([
            'message' => 'Missed pickup report resolved successfully.',
            'status' => 'Resolved'
        ]);


    default:
        error('Method not allowed.', 405);
}