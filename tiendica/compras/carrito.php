<?php
require_once __DIR__ . '/../config_proyect/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$es_admin = false;
if (!empty($_SESSION['usuario'])) {
    require_once __DIR__ . '/../config_proyect/db.php';
    $stmt_rol = $pdo->prepare("SELECT rol FROM usuarios WHERE nombre = ?");
    $stmt_rol->execute([$_SESSION['usuario']]);
    $es_admin = ($stmt_rol->fetchColumn() === 'admin');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrito | animalia</title>
    <link rel="icon" type="image/png" href="../images/logo.png">
    <link rel="stylesheet" href="../styles/nature-theme.css">
    <link rel="stylesheet" href="../styles/menu.css">
    <link rel="stylesheet" href="../styles/compras.css">
    <script>
        window.usuario_activo = <?php echo !empty($_SESSION['usuario']) ? 'true' : 'false'; ?>;
        window.animaliaCsrfToken = <?php echo json_encode(csrf_token(), JSON_UNESCAPED_SLASHES); ?>;
    </script>
</head>
<body <?php echo get_body_attrs(); ?>>
    <header class="cart-header">
        <a href="../inicio.php" class="cart-brand" aria-label="Volver al inicio">
            <img src="../images/logo.png" alt="Logo Animalia">
            <span>animalia</span>
        </a>

        <?php if (!empty($_SESSION['usuario'])): ?>
            <div class="cart-header-actions">
                <button id="idiomaBtn" title="Cambiar idioma" class="icon-btn">
                    <img id="idiomaIcon" src="../images/languages.png" alt="Idioma" class="icon-img">
                </button>
                <button id="temaBtn" title="Cambiar tema" class="icon-btn">
                    <img id="temaIcon" src="../images/sun-moon.png" alt="Tema" class="icon-img">
                </button>
                <?php echo render_profile_chip('../'); ?>
            </div>
        <?php endif; ?>
    </header>

    <div id="menu_hamburguesa">
        <span></span>
        <span></span>
        <span></span>
    </div>

    <nav id="menu_movil" class="menu_desplegable">
        <ul>
            <li><a href="../inicio.php" class="traducible">Inicio</a></li>
            <li><a href="../compras/listaDeseos.php" class="traducible">Lista de Deseos</a></li>
            <li><a href="../login/registro.php" class="traducible">Registro</a></li>
            <li><a href="../contacto.php" class="traducible">Contacto</a></li>
            <?php if (!empty($_SESSION['usuario'])): ?>
                <li><a href="../login/perfil.php" class="traducible">Perfil</a></li>
            <?php endif; ?>
            <?php if ($es_admin): ?>
                <li><a href="../admin/admin_panel.php" class="traducible">Panel de control</a></li>
            <?php endif; ?>
            <?php if (!empty($_SESSION['usuario'])): ?>
                <li><a href="../login/logout.php" class="traducible">Cerrar sesion</a></li>
            <?php else: ?>
                <li><a href="../login/login.php" class="traducible">Iniciar Sesion</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <main id="carrito" class="cart-page">
        <section class="cart-title-row">
            <div>
                <h1 class="traducible" data-i18n-key="Carrito de compra">Carrito de compra</h1>
                <p id="cart-count" class="traducible" data-i18n-key="0 productos">0 productos</p>
            </div>
            <a href="../inicio.php" class="volver traducible" data-i18n-key="Seguir comprando">Seguir comprando</a>
        </section>

        <section class="cart-layout">
            <ul id="lista-carrito" aria-label="Productos del carrito"></ul>

            <aside class="cart-summary" aria-label="Resumen del carrito">
                <h2 class="traducible" data-i18n-key="Resumen">Resumen</h2>
                <div class="summary-row">
                    <span class="traducible" data-i18n-key="Total">Total</span>
                    <strong id="total">0,00 EUR</strong>
                </div>
                <div class="cart-actions">
                    <button id="btn-comprar" type="button" class="traducible" data-i18n-key="Comprar">Comprar</button>
                    <button id="vaciar-carrito" type="button" class="boton-vaciar traducible" data-i18n-key="Vaciar carrito">Vaciar carrito</button>
                </div>
            </aside>
        </section>
    </main>

    <script src="../js/app.js"></script>
    <script src="../js/carrito.js"></script>
    <?php render_site_footer('../'); ?>
</body>
</html>
