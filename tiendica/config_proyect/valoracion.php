<?php
// ─── Cabeceras JSON al principio ─────────────────
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config_proyect/config.php';
require_once __DIR__ . '/../config_proyect/db.php';
require_once __DIR__ . '/../config_proyect/auth.php';

// ─── Autenticación ────────────────────────────────────────────────────────────
if (!isLogged() || !isset($_SESSION['id_usuario'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autenticado']);
    exit();
}

// ─── Solo aceptar POST ────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit();
}

if (!csrf_is_valid($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    echo json_encode(['error' => 'Solicitud no valida']);
    exit();
}

// ─── Validación de parámetros ────────────────────────────────────────────────
if (!isset($_POST['id_producto'], $_POST['valor'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Datos incompletos']);
    exit();
}

$id_producto = (int)$_POST['id_producto'];
$valor       = (int)$_POST['valor'];
$id_usuario  = (int)$_SESSION['id_usuario'];

if ($id_producto <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Producto inválido']);
    exit();
}

if ($valor < 1 || $valor > 5) {
    http_response_code(400);
    echo json_encode(['error' => 'La valoración debe estar entre 1 y 5']);
    exit();
}

// ─── Comprobar voto duplicado ────────────────────────────────────────────────
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM valoraciones WHERE id_producto = ? AND id_usuario = ?"
);
$stmt->execute([$id_producto, $id_usuario]);

if ($stmt->fetchColumn() > 0) {
    http_response_code(409);
    echo json_encode(['error' => 'Ya has valorado este producto']);
    exit();
}

// ─── Guardar voto y devolver nueva media ─────────────────────────────────────
try {
    $stmt = $pdo->prepare(
        "INSERT INTO valoraciones (id_producto, id_usuario, valor) VALUES (?, ?, ?)"
    );
    $stmt->execute([$id_producto, $id_usuario, $valor]);

    $stmt = $pdo->prepare(
        "SELECT ROUND(AVG(valor), 2) AS media, COUNT(*) AS total
         FROM valoraciones
         WHERE id_producto = ?"
    );
    $stmt->execute([$id_producto]);
    $result = $stmt->fetch();

    echo json_encode([
        'media' => (float)$result['media'],
        'total' => (int)$result['total'],
    ]);

} catch (PDOException $e) {
    error_log('Error valoracion.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error interno del servidor']);
}
