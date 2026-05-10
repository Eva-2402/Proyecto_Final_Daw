<?php
require_once __DIR__ . '/../config_proyect/config.php';
require_once __DIR__ . '/../config_proyect/db.php';
require_once __DIR__ . '/../config_proyect/auth.php';

requireLogin();
requireAdmin();

$error = '';
$exito = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf($_POST['csrf_token'] ?? null);

    $nombre = trim($_POST['nombre'] ?? '');
    $precio = trim($_POST['precio'] ?? '');
    $id_tipo = (int)($_POST['id_tipo'] ?? 0);
    $imagen = '';

    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        $archivo = $_FILES['imagen'];
        if ($archivo['size'] > 2 * 1024 * 1024) {
            $error = 'La imagen no puede superar 2 MB.';
        } else {
            $mimePermitidos = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
                'image/webp' => 'webp',
            ];
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
            if (!isset($mimePermitidos[$mime])) {
                $error = 'La imagen debe ser JPG, PNG, GIF o WEBP.';
            } else {
                $nombreArchivo = uniqid('img_', true) . '.' . $mimePermitidos[$mime];
                $destino = __DIR__ . '/../images/' . $nombreArchivo;
                if (move_uploaded_file($archivo['tmp_name'], $destino)) {
                    $imagen = 'images/' . $nombreArchivo;
                } else {
                    $error = 'No se pudo guardar la imagen.';
                }
            }
        }
    }

    if (!$error && (!$nombre || !$precio || !$imagen || !$id_tipo)) {
        $error = 'Todos los campos son obligatorios.';
    } elseif (!$error && (!is_numeric($precio) || (float)$precio <= 0)) {
        $error = 'El precio debe ser un numero valido.';
    } elseif (!$error) {
        $stmt = $pdo->prepare(
            'INSERT INTO productos (nombre, imagen, precio, id_tipo) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$nombre, $imagen, (float)$precio, $id_tipo]);
        $exito = 'Producto agregado correctamente.';
    }
}

$tipos = $pdo->query('SELECT id_tipo, nombre FROM tipos_productos ORDER BY id_tipo')->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar producto | animalia</title>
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
            <li><a href="../inicio.php" class="traducible" data-i18n-key="Volver a inicio">Volver a inicio</a></li>
            <li><a href="../contacto.php" class="traducible" data-i18n-key="Contacto">Contacto</a></li>
            <li><a href="../login/perfil.php" class="traducible" data-i18n-key="Perfil">Perfil</a></li>
            <li><a href="../login/logout.php" class="traducible" data-i18n-key="Cerrar sesión">Cerrar sesión</a></li>
        </ul>
    </nav>

    <h1 class="traducible" data-i18n-key="Agregar nuevo producto">Agregar nuevo producto</h1>

    <?php if ($error): ?>
        <p class="mensaje-error"><?php echo e($error); ?></p>
    <?php endif; ?>

    <?php if ($exito): ?>
        <p class="mensaje-exito"><?php echo e($exito); ?></p>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <?php echo csrf_input(); ?>

        <label for="nombre">Nombre del producto:</label><br>
        <input type="text" id="nombre" name="nombre" required value="<?php echo e($_POST['nombre'] ?? ''); ?>"><br><br>

        <label for="id_tipo">Tipo de producto:</label><br>
        <select id="id_tipo" name="id_tipo" required>
            <?php foreach ($tipos as $tipo): ?>
                <option value="<?php echo (int)$tipo['id_tipo']; ?>" <?php echo (int)($_POST['id_tipo'] ?? 0) === (int)$tipo['id_tipo'] ? 'selected' : ''; ?>>
                    <?php echo e((string)$tipo['nombre']); ?>
                </option>
            <?php endforeach; ?>
        </select><br><br>

        <label for="precio">Precio (EUR):</label><br>
        <input type="number" id="precio" step="0.01" min="0.01" name="precio" required value="<?php echo e($_POST['precio'] ?? ''); ?>"><br><br>

        <label for="imagen">Imagen:</label><br>
        <input type="file" id="imagen" name="imagen" accept="image/png,image/jpeg,image/gif,image/webp" required><br><br>

        <button type="submit" class="traducible" data-i18n-key="Agregar Producto">Agregar Producto</button>
    </form>

    <p><a href="admin_panel.php" class="traducible" data-i18n-key="Volver al panel">Volver al panel</a></p>
    <script src="../js/app.js"></script>
    <?php render_site_footer('../'); ?>
</body>
</html>
