<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(array $body, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

try {
    $action = $_GET['action'] ?? '';

    if ($action === 'settings' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        respond(['configuracion' => applicationConfiguration()->load()]);
    }

    if ($action === 'settings' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($input)) {
            throw new InvalidArgumentException('El cuerpo de la solicitud debe ser un objeto JSON.');
        }
        respond(['configuracion' => applicationConfiguration()->save($input)]);
    }

    $controller = applicationController();
    if ($action === 'dashboard' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        respond($controller->dashboard());
    }
    if ($action === 'students' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        respond($controller->students());
    }
    if ($action === 'student' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id < 1) {
            throw new InvalidArgumentException('El identificador del alumno no es válido.');
        }
        $student = $controller->student($id);
        if ($student === null) {
            respond(['error' => 'No se encontró el alumno solicitado.'], 404);
        }
        respond($student);
    }

    respond(['error' => 'La operación solicitada no existe.'], 404);
} catch (InvalidArgumentException $exception) {
    respond(['error' => $exception->getMessage()], 422);
} catch (JsonException $exception) {
    respond(['error' => 'El cuerpo de la solicitud no contiene JSON válido.'], 400);
} catch (PDOException $exception) {
    error_log('Error de base de datos en presentismo: ' . $exception->getMessage());
    respond(['error' => 'No se pudo consultar MySQL. Verifica la conexión y las tablas alumnos y presentismo.'], 503);
} catch (Throwable $exception) {
    error_log('Error en la aplicación de presentismo: ' . $exception->getMessage());
    respond(['error' => 'No se pudo completar la operación. Revisa la configuración y los registros del servidor.'], 500);
}
