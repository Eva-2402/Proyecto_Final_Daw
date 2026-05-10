<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Comprueba si hay un usuario logueado
function isLogged(): bool {
    return !empty($_SESSION['usuario']);
}

// Comprueba si el usuario logueado es admin
function isAdmin(): bool {
    if (!isLogged()) return false;

    // $pdo debe estar disponible en el scope global (cargado por db.php)
    global $pdo;

    if (!isset($pdo)) {
        require_once __DIR__ . '/db.php';
    }

    $stmt = $pdo->prepare("SELECT rol FROM usuarios WHERE nombre = ?");
    $stmt->execute([$_SESSION['usuario']]);
    return $stmt->fetchColumn() === 'admin';
}

// Si el usuario no está logueado, redirige al login
function requireLogin(): void {
    if (!isLogged()) {
        header('Location: ../login/login.php');
        exit();
    }
}

// Si el usuario no es admin, redirige al inicio
function requireAdmin(): void {
    if (!isAdmin()) {
        header('Location: ../inicio.php');
        exit();
    }
}