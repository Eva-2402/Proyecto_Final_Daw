<?php
// ─── Configuración de base de datos ──────────────────────────────────────────
$servidor_bd = getenv('DB_HOST')    ?: 'localhost';
$nombre_bd   = getenv('DB_NAME')    ?: 'tiendica';
$usuario_bd  = getenv('DB_USER')    ?: 'root';
$clave_bd    = getenv('DB_PASS')    ?: '';
$charset_bd  = 'utf8mb4';

// ─── Conexión PDO ─────────────────────────────────────────────────────────────
try {
    $pdo = new PDO(
        "mysql:host=$servidor_bd;dbname=$nombre_bd;charset=$charset_bd",
        $usuario_bd,
        $clave_bd,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );

    // Alias por compatibilidad con contacto.php (que usaba $conexion_bd)
    $conexion_bd = $pdo;

} catch (PDOException $e) {
    error_log('Error de conexión BD: ' . $e->getMessage());
    http_response_code(503);
    die('No se pudo conectar con la base de datos. Inténtalo más tarde.');
}