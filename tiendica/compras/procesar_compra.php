<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config_proyect/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ─── Método HTTP ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'mensaje' => 'Método no permitido']);
    exit();
}

// ─── Autenticación ────────────────────────────────────────────────────────────
if (empty($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'mensaje' => 'Debes iniciar sesión para comprar.']);
    exit();
}

// ─── Leer y validar el body JSON ─────────────────────────────────────────────
$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'mensaje' => 'Formato de datos inválido.']);
    exit();
}

$carrito = $input['carrito'] ?? [];

if (empty($carrito) || !is_array($carrito)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'mensaje' => 'El carrito está vacío.']);
    exit();
}

if (count($carrito) > 200) {
    http_response_code(400);
    echo json_encode(['success' => false, 'mensaje' => 'El carrito contiene demasiados productos.']);
    exit();
}

require_once __DIR__ . '/../config_proyect/db.php';

// ─── Obtener id_usuario ───────────────────────────────────────────────────────
$stmt = $pdo->prepare('SELECT id_usuario FROM usuarios WHERE nombre = ?');
$stmt->execute([$_SESSION['usuario']]);
$id_usuario = $stmt->fetchColumn();

if (!$id_usuario) {
    http_response_code(404);
    echo json_encode(['success' => false, 'mensaje' => 'Usuario no encontrado.']);
    exit();
}

// ─── Validar y calcular total desde la BD ─
$ids_productos = array_filter(array_map(fn($item) => (int)($item['id_producto'] ?? 0), $carrito));
$ids_productos = array_unique(array_filter($ids_productos));

if (empty($ids_productos)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'mensaje' => 'No hay productos válidos en el carrito.']);
    exit();
}

$placeholders  = implode(',', array_fill(0, count($ids_productos), '?'));
$stmt_precios  = $pdo->prepare("SELECT id_producto, precio FROM productos WHERE id_producto IN ($placeholders)");
$stmt_precios->execute(array_values($ids_productos));
$precios_bd    = $stmt_precios->fetchAll(PDO::FETCH_KEY_PAIR); // [id_producto => precio]

if (count($precios_bd) !== count($ids_productos)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'mensaje' => 'El carrito contiene productos que ya no existen.']);
    exit();
}

$csrf_header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!csrf_is_valid($csrf_header)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'mensaje' => 'Solicitud no valida.']);
    exit();
}

// ─── Transacción ─────────────────────────────────────────────────────────────
try {
    $pdo->beginTransaction();

    $total = 0.0;
    $lineas_insertadas = 0;

    // Insertar venta con total provisional
    $stmt_venta = $pdo->prepare('INSERT INTO ventas (id_usuario, total) VALUES (?, ?)');
    $stmt_venta->execute([$id_usuario, 0]);
    $id_venta = (int)$pdo->lastInsertId();

    $stmt_det = $pdo->prepare(
        'INSERT INTO detalle_ventas (id_venta, id_producto, cantidad, precio_unitario) VALUES (?, ?, ?, ?)'
    );

    foreach ($carrito as $item) {
        $id_producto = (int)($item['id_producto'] ?? 0);
        $cantidad    = min(99, max(1, (int)($item['cantidad'] ?? 1)));

        // Solo procesar productos que existan en la BD
        if ($id_producto <= 0 || !isset($precios_bd[$id_producto])) {
            continue;
        }

        $precio_unitario = (float)$precios_bd[$id_producto];
        $total          += $precio_unitario * $cantidad;

        $stmt_det->execute([$id_venta, $id_producto, $cantidad, $precio_unitario]);
        $lineas_insertadas++;
    }

    if ($lineas_insertadas === 0) {
        throw new RuntimeException('Compra sin lineas validas.');
    }

    // Actualizar el total real en la venta
    $pdo->prepare('UPDATE ventas SET total = ? WHERE id_venta = ?')
        ->execute([round($total, 2), $id_venta]);

    $pdo->commit();

    unset($_SESSION['carrito']);

    echo json_encode([
        'success'  => true,
        'mensaje'  => '¡Compra realizada con éxito!',
        'id_venta' => $id_venta,
        'total'    => round($total, 2),
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    error_log('Error procesar_compra.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'mensaje' => 'Error interno al procesar la compra.']);
}
