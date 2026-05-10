<?php
// Panel de administración: listado y gestión de productos
// Requiere login y permisos de administrador
require_once __DIR__ . '/../config_proyect/config.php';
require_once __DIR__ . '/../config_proyect/db.php';
require_once __DIR__ . '/../config_proyect/auth.php';

requireLogin();
requireAdmin();

$stmt = $pdo->query("SELECT * FROM productos");
$productos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>panel de control</title>
    <link rel="stylesheet" href="../styles/nature-theme.css">
    <link rel="stylesheet" href="../styles/menu.css">
    <link rel="stylesheet" href="../styles/admin.css">
    <link rel="icon" type="image/png" href="../images/logo.png">
    <script>window.usuario_activo = <?php echo !empty($_SESSION['usuario']) ? 'true' : 'false'; ?>;</script>
</head>
<body <?php echo get_body_attrs(); ?>>
    <?php if (!empty($_SESSION['usuario'])): ?>
    <div style="display: flex; align-items: center; gap: 1rem;">
        <button id="idiomaBtn" title="Cambiar idioma" class="icon-btn">
            <img id="idiomaIcon" src="../images/languages.png" alt="Idioma" class="icon-img">
        </button>
        <button id="temaBtn" title="Cambiar tema" class="icon-btn">
            <img id="temaIcon" src="../images/sun-moon.png" alt="Tema" class="icon-img">
        </button>
        <?php echo render_profile_chip('../'); ?>
    </div>
    <?php endif; ?>
    <!-- Menú hamburguesa global -->
    <div id="menu_hamburguesa">
        <span></span>
        <span></span>
        <span></span>
    </div>
    <nav id="menu_movil" class="menu_desplegable">
        <ul>
            <li><a href="admin_panel.php" class="traducible" data-i18n-key="Inicio admin">Inicio admin</a></li>
            <li><a href="agregar.php" class="traducible" data-i18n-key="Agregar producto">Agregar producto</a></li>
            <li><a href="../inicio.php" class="traducible" data-i18n-key="Volver a tienda">Volver a tienda</a></li>
            <li><a href="../contacto.php" class="traducible" data-i18n-key="Contacto">Contacto</a></li>
            <li><a href="../login/perfil.php" class="traducible" data-i18n-key="Perfil">Perfil</a></li>
            <li><a href="../login/logout.php" class="traducible" data-i18n-key="Cerrar sesión">Cerrar sesión</a></li>
        </ul>
    </nav>
    <h1 class="traducible" data-i18n-key="Panel de Administración">Panel de Administración</h1>
    <div class="admin-actions">
        <a href="agregar.php" class="btn traducible" data-i18n-key="Agregar producto">Agregar producto</a>
    </div>
    <div class="admin-table">
        <table>
            <tr>
                <th class="traducible" data-i18n-key="ID">ID</th>
                <th class="traducible" data-i18n-key="Nombre">Nombre</th>
                <th class="traducible" data-i18n-key="Imagen">Imagen</th>
                <th class="traducible" data-i18n-key="Precio">Precio</th>
                <th class="traducible" data-i18n-key="Acciones">Acciones</th>
            </tr>

            <?php foreach ($productos as $p): ?>
            <tr>
                <td><?= $p['id_producto'] ?></td>
                <td class="traducible" data-i18n-key="<?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><img src="../<?= htmlspecialchars($p['imagen']) ?>" width="60"></td>
                <td><?= $p['precio'] ?> €</td>
                <td>
                    <a href="modificar.php?id=<?= $p['id_producto'] ?>" class="traducible" data-i18n-key="Modificar">Modificar</a> |
                    <a href="eliminar.php?id=<?= $p['id_producto'] ?>" class="traducible" data-i18n-key="Eliminar">Eliminar</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
    <script src="../js/app.js"></script>
    <?php render_site_footer('../'); ?>
</body>
</html>



