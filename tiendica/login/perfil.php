<?php
require_once __DIR__ . '/../config_proyect/config.php';
require_once __DIR__ . '/../config_proyect/db.php';
require_once __DIR__ . '/../config_proyect/auth.php';

requireLogin();

$usuario = current_user_data();
if (!$usuario) {
    header('Location: logout.php');
    exit();
}

$errores = [];
$exito = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf($_POST['csrf_token'] ?? null);
    $nombre    = trim($_POST['nombre']    ?? '');
    $apellidos = trim($_POST['apellidos'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $telefono  = trim($_POST['telefono']  ?? '');
    $email     = trim($_POST['email']     ?? '');
    $password  = $_POST['password'] ?? '';
    $fotoPerfil = (string)($usuario['foto_perfil'] ?? '');

    if ($nombre === '' || $apellidos === '' || $direccion === '' || $telefono === '' || $email === '') {
        $errores[] = 'Nombre, apellidos, direccion, telefono y correo son obligatorios.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'El correo no tiene un formato valido.';
    }
    if (!preg_match('/^[0-9+() .-]{7,20}$/', $telefono)) {
        $errores[] = 'El telefono movil no tiene un formato valido.';
    }
    if ($password !== '' && strlen($password) < 8) {
        $errores[] = 'La nueva contrasena debe tener al menos 8 caracteres.';
    }

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM usuarios
         WHERE (nombre = ? OR email = ?) AND id_usuario <> ?"
    );
    $stmt->execute([$nombre, $email, (int)$usuario['id_usuario']]);
    if ($stmt->fetchColumn() > 0) {
        $errores[] = 'El nombre o el correo ya pertenecen a otra cuenta.';
    }

    if (!empty($_FILES['foto_perfil']['name'])) {
        $archivo = $_FILES['foto_perfil'];
        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            $errores[] = 'No se pudo subir la foto de perfil.';
        } elseif ($archivo['size'] > 2 * 1024 * 1024) {
            $errores[] = 'La foto no puede superar 2 MB.';
        } else {
            $mimePermitidos = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($archivo['tmp_name']);
            if (!isset($mimePermitidos[$mime])) {
                $errores[] = 'La foto debe ser JPG, PNG o WEBP.';
            } else {
                $nombreArchivo = 'perfil_' . (int)$usuario['id_usuario'] . '_' . bin2hex(random_bytes(6)) . '.' . $mimePermitidos[$mime];
                $destinoRelativo = 'images/perfiles/' . $nombreArchivo;
                $destinoAbsoluto = __DIR__ . '/../' . $destinoRelativo;
                if (!move_uploaded_file($archivo['tmp_name'], $destinoAbsoluto)) {
                    $errores[] = 'No se pudo guardar la foto de perfil.';
                } else {
                    $fotoPerfil = $destinoRelativo;
                }
            }
        }
    }

    if (!$errores) {
        if ($password !== '') {
            $stmt = $pdo->prepare(
                "UPDATE usuarios
                 SET nombre = ?, apellidos = ?, direccion = ?, telefono = ?, email = ?, password = ?, foto_perfil = ?
                 WHERE id_usuario = ?"
            );
            $stmt->execute([
                $nombre,
                $apellidos,
                $direccion,
                $telefono,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $fotoPerfil,
                (int)$usuario['id_usuario'],
            ]);
        } else {
            $stmt = $pdo->prepare(
                "UPDATE usuarios
                 SET nombre = ?, apellidos = ?, direccion = ?, telefono = ?, email = ?, foto_perfil = ?
                 WHERE id_usuario = ?"
            );
            $stmt->execute([$nombre, $apellidos, $direccion, $telefono, $email, $fotoPerfil, (int)$usuario['id_usuario']]);
        }

        $_SESSION['usuario'] = $nombre;
        $exito = 'Perfil actualizado correctamente.';
        $usuario = current_user_data();
    }
}

$foto = profile_photo_url($usuario, '../');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil | animalia</title>
    <link rel="icon" type="image/png" href="../images/logo.png">
    <link rel="stylesheet" href="../styles/nature-theme.css">
    <link rel="stylesheet" href="../styles/menu.css">
    <link rel="stylesheet" href="../styles/login.css">
    <link rel="stylesheet" href="../styles/perfil.css">
    <script>window.usuario_activo = true;</script>
</head>
<body <?php echo get_body_attrs(); ?>>
    <header class="profile-header">
        <a href="../inicio.php" class="profile-brand">
            <img src="../images/logo.png" alt="Logo Animalia">
            <span>animalia</span>
        </a>
        <div class="profile-header-actions">
            <?php echo render_session_controls('../'); ?>
        </div>
    </header>

    <div id="menu_hamburguesa"><span></span><span></span><span></span></div>
    <nav id="menu_movil" class="menu_desplegable">
        <ul>
            <li><a href="../inicio.php" class="traducible" data-i18n-key="Inicio">Inicio</a></li>
            <li><a href="../compras/carrito.php" class="traducible" data-i18n-key="Carrito">Carrito</a></li>
            <li><a href="../compras/listaDeseos.php" class="traducible" data-i18n-key="Lista de Deseos">Lista de Deseos</a></li>
            <li><a href="../contacto.php" class="traducible" data-i18n-key="Contacto">Contacto</a></li>
            <?php if (($usuario['rol'] ?? '') === 'admin'): ?>
                <li><a href="../admin/admin_panel.php" class="traducible" data-i18n-key="Panel de control">Panel de control</a></li>
            <?php endif; ?>
            <li><a href="logout.php" class="traducible" data-i18n-key="Cerrar sesion">Cerrar sesion</a></li>
        </ul>
    </nav>

    <main class="profile-page">
        <section class="profile-summary">
            <img src="<?php echo e($foto); ?>" alt="Foto de perfil">
            <div>
                <p class="traducible" data-i18n-key="Mi perfil">Mi perfil</p>
                <h1><?php echo e((string)$usuario['nombre']); ?></h1>
                <span><?php echo e((string)$usuario['email']); ?></span>
            </div>
        </section>

        <?php foreach ($errores as $error): ?>
            <p class="mensaje-error"><?php echo e($error); ?></p>
        <?php endforeach; ?>
        <?php if ($exito): ?>
            <p class="mensaje-exito"><?php echo e($exito); ?></p>
        <?php endif; ?>

        <form id="profile-form" method="post" enctype="multipart/form-data" novalidate>
            <?php echo csrf_input(); ?>
            <label for="foto_perfil">Foto de perfil</label>
            <input type="file" id="foto_perfil" name="foto_perfil" accept="image/png,image/jpeg,image/webp">

            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" required data-label="nombre" value="<?php echo e((string)$usuario['nombre']); ?>">

            <label for="apellidos">Apellidos</label>
            <input type="text" id="apellidos" name="apellidos" required data-label="apellidos" value="<?php echo e((string)($usuario['apellidos'] ?? '')); ?>">

            <label for="direccion">Direccion</label>
            <input type="text" id="direccion" name="direccion" required data-label="direccion" value="<?php echo e((string)($usuario['direccion'] ?? '')); ?>">

            <label for="telefono">Telefono movil</label>
            <input type="tel" id="telefono" name="telefono" required data-label="telefono movil" value="<?php echo e((string)($usuario['telefono'] ?? '')); ?>">

            <label for="email">Correo</label>
            <input type="email" id="email" name="email" required data-label="correo" value="<?php echo e((string)$usuario['email']); ?>">

            <label for="password">Nueva contraseña</label>
            <input type="password" id="password" name="password" minlength="8" data-label="contrasena" placeholder="Dejala vacia para mantener la actual">

            <button type="submit" class="traducible" data-i18n-key="Guardar cambios">Guardar cambios</button>
        </form>
    </main>

    <?php render_site_footer('../'); ?>

    <script src="../js/app.js"></script>
    <script src="../js/perfil.js"></script>
</body>
</html>
