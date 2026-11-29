<?php

require_once __DIR__ . '/_db.php';
require_once __DIR__ . '/_response.php';
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/_rules.php';

$user = currentUser();
requireEnvironmentOffice($user);

$pdo = db();

switch ($_SERVER['REQUEST_METHOD']) {

    case 'GET':

        if (isset($_GET['id'])) {
            $id = getId();

            $stmt = $pdo->prepare(
                'SELECT * FROM zones WHERE id = ?'
            );
            $stmt->execute([$id]);

            $zone = $stmt->fetch();

            if (!$zone) {
                error('Zone not found.', 404);
            }

            success($zone);
        }

        $stmt = $pdo->query(
            'SELECT * FROM zones ORDER BY id'
        );

        success($stmt->fetchAll());


    case 'POST':

        $input = getJsonInput();

        $name = trim($input['name'] ?? '');
        $description = trim($input['description'] ?? '');

        if ($name === '') {
            error('Zone name is required.', 422);
        }

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO zones (name, description)
                 VALUES (?, ?)'
            );

            $stmt->execute([
                $name,
                $description ?: null
            ]);

            success([
                'id' => (int)$pdo->lastInsertId(),
                'name' => $name,
                'description' => $description
            ], 201);

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                error('Zone name already exists.', 409);
            }

            throw $e;
        }


    case 'PUT':

        $id = getId();
        $input = getJsonInput();

        $stmt = $pdo->prepare(
            'SELECT id FROM zones WHERE id = ?'
        );
        $stmt->execute([$id]);

        if (!$stmt->fetch()) {
            error('Zone not found.', 404);
        }

        $name = trim($input['name'] ?? '');
        $description = trim($input['description'] ?? '');

        if ($name === '') {
            error('Zone name is required.', 422);
        }

        try {
            $stmt = $pdo->prepare(
                'UPDATE zones
                 SET name = ?, description = ?
                 WHERE id = ?'
            );

            $stmt->execute([
                $name,
                $description ?: null,
                $id
            ]);

            success(['message' => 'Zone updated successfully.']);

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                error('Zone name already exists.', 409);
            }

            throw $e;
        }


    case 'DELETE':

        $id = getId();

        $stmt = $pdo->prepare(
            'SELECT id FROM zones WHERE id = ?'
        );
        $stmt->execute([$id]);

        if (!$stmt->fetch()) {
            error('Zone not found.', 404);
        }

        try {
            $stmt = $pdo->prepare(
                'DELETE FROM zones WHERE id = ?'
            );
            $stmt->execute([$id]);

            success(['message' => 'Zone deleted successfully.']);

        } catch (PDOException $e) {
            error('Unable to delete this zone.', 409);
        }


    default:
        error('Method not allowed.', 405);
}