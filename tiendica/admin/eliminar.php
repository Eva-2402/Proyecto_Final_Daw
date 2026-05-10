<?php
require_once __DIR__ . '/../config_proyect/config.php';
require_once __DIR__ . '/../config_proyect/db.php';
require_once __DIR__ . '/../config_proyect/auth.php';

requireLogin();
requireAdmin();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: admin_panel.php');
    exit();
}

$stmt = $pdo->prepare('SELECT id_producto, nombre FROM productos WHERE id_producto = ?');
$stmt->execute([$id]);
$producto = $stmt->fetch();
if (!$producto) {
    header('Location: admin_panel.php');
    exit();
}

$eliminado = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf($_POST['csrf_token'] ?? null);

    if (isset($_POST['cancelar'])) {
        header('Location: admin_panel.php');
        exit();
    }

    if (isset($_POST['confirmar'])) {
        $stmt = $pdo->prepare(
            'SELECT
                (SELECT COUNT(*) FROM detalle_ventas WHERE id_producto = ?) AS ventas,
                (SELECT COUNT(*) FROM valoraciones WHERE id_producto = ?) AS valoraciones'
        );
        $stmt->execute([$id, $id]);
        $uso = $stmt->fetch();

        if ((int)$uso['ventas'] > 0 || (int)$uso['valoraciones'] > 0) {
            $error = 'No se puede eliminar: el producto tiene ventas o valoraciones asociadas.';
        } else {
            $stmt = $pdo->prepare('DELETE FROM productos WHERE id_producto = ?');
            $stmt->execute([$id]);
            $eliminado = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eliminar producto | animalia</title>
    <link rel="stylesheet" href="../styles/nature-theme.css">
    <link rel="stylesheet" href="../styles/menu.css">
    <link rel="stylesheet" href="../styles/admin.css">
    <link rel="icon" type="image/png" href="../images/logo.png">
    <script>window.usuario_activo = <?php echo !empty($_SESSION['usuario']) ? 'true' : 'false'; ?>;</script>
</head>
<body <?php echo get_body_attrs(); ?>>
    <?php if (!empty($_SESSION['usuario'])): ?>
    <div style="display: flex; align-items: center; gap: 1rem;">
        <?php echo render_session_controls('../'); ?>
    </div>
    <?php endif; ?>

    <div id="menu_hamburguesa"><span></span><span></span><span></span></div>
    <nav id="menu_movil" class="menu_desplegable">
        <ul>
            <li><a href="admin_panel.php" class="traducible" data-i18n-key="Inicio admin">Inicio admin</a></li>
            <li><a href="agregar.php" class="traducible" data-i18n-key="Agregar producto">Agregar producto</a></li>
            <li><a href="../inicio.php" class="traducible" data-i18n-key="Volver a tienda">Volver a tienda</a></li>
            <li><a href="../contacto.php" class="traducible" data-i18n-key="Contacto">Contacto</a></li>
            <li><a href="../login/logout.php" class="traducible" data-i18n-key="Cerrar sesión">Cerrar sesión</a></li>
        </ul>
    </nav>

    <div class="modal-alert">
        <div class="modal-content">
            <?php if ($eliminado): ?>
                <p class="mensaje-exito">Producto eliminado correctamente.</p>
                <div class="modal-buttons">
                    <a href="admin_panel.php"><button class="traducible" data-i18n-key="Volver al panel">Volver al panel</button></a>
                </div>
            <?php else: ?>
                <h2 class="traducible" data-i18n-key="Eliminar producto">Eliminar producto</h2>
                <?php if ($error): ?>
                    <p class="mensaje-error"><?php echo e($error); ?></p>
                <?php else: ?>
                    <p>Estas seguro de que quieres eliminar "<?php echo e((string)$producto['nombre']); ?>"?</p>
                <?php endif; ?>
                <form method="post">
                    <?php echo csrf_input(); ?>
                    <div class="modal-buttons">
                        <?php if (!$error): ?>
                            <button name="confirmar" type="submit" class="traducible" data-i18n-key="Sí, eliminar">Sí, eliminar</button>
                        <?php endif; ?>
                        <button name="cancelar" type="submit" class="traducible" data-i18n-key="Cancelar">Cancelar</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <script src="../js/app.js"></script>
    <?php render_site_footer('../'); ?>
</body>
</html>
