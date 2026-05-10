<?php
require_once __DIR__ . '/../config_proyect/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit();
}

require_valid_csrf($_POST['csrf_token'] ?? null);

// ─── Protección básica contra fuerza bruta ────────────────────────────────────
$max_intentos  = 5;
$ventana_seg   = 900; // 15 minutos
$ahora         = time();

if (!isset($_SESSION['login_intentos'])) {
    $_SESSION['login_intentos']   = 0;
    $_SESSION['login_primer_fallo'] = $ahora;
}

// Resetear ventana si ya expiró
if (($ahora - $_SESSION['login_primer_fallo']) > $ventana_seg) {
    $_SESSION['login_intentos']     = 0;
    $_SESSION['login_primer_fallo'] = $ahora;
}

if ($_SESSION['login_intentos'] >= $max_intentos) {
    $restante = $ventana_seg - ($ahora - $_SESSION['login_primer_fallo']);
    $_SESSION['error_login'] = 'Demasiados intentos fallidos. Espera ' . ceil($restante / 60) . ' minuto(s).';
    header('Location: login.php');
    exit();
}

// ─── Validación de campos ─────────────────────────────────────────────────────
$usuario  = trim($_POST['usuario']  ?? '');
$password = $_POST['password'] ?? '';

if ($usuario === '' || $password === '') {
    $_SESSION['error_login'] = 'Todos los campos son obligatorios.';
    header('Location: login.php');
    exit();
}

// ─── Consulta a la BD ─────────────────────────────────────────────────────────
require_once __DIR__ . '/../config_proyect/db.php';

$stmt = $pdo->prepare("SELECT id_usuario, nombre, password FROM usuarios WHERE nombre = ? OR email = ?");
$stmt->execute([$usuario, $usuario]);
$usuario_db = $stmt->fetch(PDO::FETCH_ASSOC);

if ($usuario_db && password_verify($password, $usuario_db['password'])) {
    // Login correcto → resetear contador de intentos
    $_SESSION['login_intentos']     = 0;
    $_SESSION['login_primer_fallo'] = 0;

    session_regenerate_id(true);

    $_SESSION['usuario']    = $usuario_db['nombre'];
    $_SESSION['id_usuario'] = $usuario_db['id_usuario'];

    header('Location: ../inicio.php');
    exit();
}

// Login fallido
$_SESSION['login_intentos']++;
$_SESSION['error_login'] = 'Usuario o contraseña incorrectos. Por favor, inténtalo de nuevo.';
header('Location: login.php');
exit();
