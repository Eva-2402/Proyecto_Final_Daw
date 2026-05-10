<?php
require_once __DIR__ . '/../config_proyect/config.php';
// config.php ya inicia sesión; si no lo hace, lo hacemos aquí de forma segura
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirigir si ya está logueado
if (!empty($_SESSION['usuario'])) {
    header('Location: ../inicio.php');
    exit();
}

$error_login = $_SESSION['error_login'] ?? '';
if (!empty($error_login)) {
    unset($_SESSION['error_login']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('Iniciar Sesión'); ?> | Animalia</title>
    <link rel="icon"       type="image/png" href="../images/logo.png">
    <link rel="stylesheet" href="../styles/nature-theme.css">
    <link rel="stylesheet" href="../styles/menu.css">
    <link rel="stylesheet" href="../styles/login.css">
    <script>window.usuario_activo = false;</script>
</head>
<body <?php echo get_body_attrs(); ?>>

    <h1>animalia</h1>

    <div id="menu_hamburguesa">
        <span></span>
        <span></span>
        <span></span>
    </div>

    <nav id="menu_movil" class="menu_desplegable">
        <ul>
            <li><a href="../inicio.php"               class="traducible">Inicio</a></li>
            <li><a href="registro.php"                class="traducible">Registro</a></li>
            <li><a href="../compras/listaDeseos.php"  class="traducible">Lista de Deseos</a></li>
            <li><a href="../contacto.php"             class="traducible">Contacto</a></li>
        </ul>
    </nav>

    <main>
        <?php if (!empty($error_login)): ?>
            <p class="mensaje-error"><?php echo htmlspecialchars($error_login, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <form method="post" action="procesar_login.php">
            <?php echo csrf_input(); ?>
            <h2><?php echo t('Iniciar Sesión'); ?></h2>

            <label for="usuario"><?php echo t('Usuario'); ?></label>
            <input type="text"
                   id="usuario"
                   name="usuario"
                   required
                   autocomplete="username">

            <label for="password"><?php echo t('Contraseña'); ?></label>
            <input type="password"
                   id="password"
                   name="password"
                   required
                   autocomplete="current-password">

            <button type="submit"><?php echo t('Iniciar Sesión'); ?></button>
        </form>
    </main>

    <script src="../js/app.js"></script>
</body>
</html>
