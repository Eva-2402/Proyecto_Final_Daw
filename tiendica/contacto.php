<?php
require_once __DIR__ . '/config_proyect/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$msg = '';

// Procesamiento del formulario 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf($_POST['csrf_token'] ?? null);
    require_once 'config_proyect/db.php';

    $nombre  = trim($_POST['nombre']  ?? '');
    $email   = trim($_POST['email']   ?? '');
    $mensaje = trim($_POST['mensaje'] ?? '');

    if ($nombre && filter_var($email, FILTER_VALIDATE_EMAIL) && $mensaje) {
        try {
            $stmt = $pdo->prepare('INSERT INTO contacto (nombre, email, mensaje) VALUES (?, ?, ?)');
            $stmt->execute([$nombre, $email, $mensaje]);
            $msg = '<span class="msg-ok">¡Gracias por contactarnos! Pronto te responderemos.</span>';
        } catch (Exception $e) {
            error_log('Error contacto.php: ' . $e->getMessage());
            $msg = '<span class="msg-error">Error al guardar el mensaje. Intenta de nuevo.</span>';
        }
    } else {
        $msg = '<span class="msg-error">Por favor, completa todos los campos con datos válidos.</span>';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contacto | animalia</title>
    <link rel="icon"       type="image/png" href="images/logo.png">
    <link rel="stylesheet" href="styles/nature-theme.css">
    <link rel="stylesheet" href="styles/menu.css">
    <link rel="stylesheet" href="styles/mapa.css">
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script>window.usuario_activo = <?php echo !empty($_SESSION['usuario']) ? 'true' : 'false'; ?>;</script>
</head>
<body <?php echo get_body_attrs(); ?>>

    <?php if (!empty($_SESSION['usuario'])): ?>
    <div style="display: flex; align-items: center; gap: 1rem;">
        <?php echo render_session_controls(''); ?>
    </div>
    <?php endif; ?>

    <h2 class="traducible" data-i18n-key="Contáctanos">Contáctanos</h2>

    <div id="menu_hamburguesa">
        <span></span>
        <span></span>
        <span></span>
    </div>

    <nav id="menu_movil" class="menu_desplegable">
        <ul>
            <li><a href="inicio.php" class="traducible" data-i18n-key="Inicio">Inicio</a></li>
            <li><a href="compras/carrito.php" class="traducible" data-i18n-key="Carrito">Carrito</a></li>
            <li><a href="compras/listaDeseos.php" class="traducible" data-i18n-key="Lista de Deseos">Lista de Deseos</a></li>
            <?php if (!empty($_SESSION['usuario'])): ?>
                <li><a href="login/perfil.php" class="traducible" data-i18n-key="Perfil">Perfil</a></li>
            <?php else: ?>
                <li><a href="login/registro.php" class="traducible" data-i18n-key="Registro">Registro</a></li>
            <?php endif; ?>
            <?php if (!empty($_SESSION['usuario'])): ?>
                <li><a href="login/logout.php" class="traducible" data-i18n-key="Cerrar sesion">Cerrar sesion</a></li>
            <?php else: ?>
                <li><a href="login/login.php" class="traducible" data-i18n-key="Iniciar Sesion">Iniciar Sesion</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <div class="map-wrapper">
        <div id="map"></div>
        <div id="geo-box">
            Latitud: <span class="geo-lat">--</span> |
            Longitud: <span class="geo-lon">--</span>
        </div>
    </div>

    <form id="contacto-form" method="post" novalidate>
        <?php echo csrf_input(); ?>
        <h3 class="traducible" data-i18n-key="Formulario de contacto">Formulario de contacto</h3>

        <label for="nombre">Nombre:</label>
        <input type="text" id="nombre" name="nombre" required
               value="<?php echo htmlspecialchars($_POST['nombre'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

        <label for="email">Correo electrónico:</label>
        <input type="email" id="email" name="email" required
               value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

        <label for="mensaje">Mensaje:</label>
        <textarea id="mensaje" name="mensaje" rows="5" required><?php
            echo htmlspecialchars($_POST['mensaje'] ?? '', ENT_QUOTES, 'UTF-8');
        ?></textarea>

        <button type="submit" class="traducible" data-i18n-key="Enviar">Enviar</button>

<div id="form-msg" role="alert">
    <?php if (!empty($msg)) echo $msg; ?>
</div>
    </form>

    <a href="inicio.php" class="traducible" data-i18n-key="Volver al inicio">Volver al inicio</a>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="js/app.js"></script>
    <?php render_site_footer(''); ?>

</body>
</html>
