
<?php

function respond(int $status, array $data): never
{
    http_response_code($status);

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode($data);
    exit;
}

function success(array $data = [], int $status = 200): never
{
    respond($status, [
        'success' => true,
        'data' => $data
    ]);
}

function error(string $message, int $status = 400): never
{
    respond($status, [
        'success' => false,
        'message' => $message
    ]);
}

function getJsonInput(): array
{
    $input = json_decode(
        file_get_contents('php://input'),
        true
    );

    if (!is_array($input)) {
        error('Invalid JSON request body.', 400);
    }

    return $input;
}

function getId(): int
{
    $id = filter_var(
        $_GET['id'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$id || $id < 1) {
        error('A valid ID is required.', 400);
    }

    return $id;
}
