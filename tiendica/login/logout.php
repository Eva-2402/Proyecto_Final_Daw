<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vaciar todos los datos de sesión
$_SESSION = [];

// Expirar la cookie de sesión en el navegador
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

// Destruir la sesión en el servidor
session_destroy();

header('Location: ../inicio.php');
exit();