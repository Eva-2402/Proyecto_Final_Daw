<?php
require_once __DIR__ . '/../config_proyect/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['usuario'])) {
    header('Location: ../inicio.php');
    exit();
}

require_once __DIR__ . '/../config_proyect/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf($_POST['csrf_token'] ?? null);
    $nombre    = trim($_POST['nombre']    ?? '');
    $apellidos = trim($_POST['apellidos'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $telefono  = trim($_POST['telefono']  ?? '');
    $email     = trim($_POST['email']     ?? '');
    $password  = $_POST['password'] ?? '';

    if ($nombre === '' || $apellidos === '' || $direccion === '' || $telefono === '' || $email === '' || $password === '') {
        $error = 'Todos los campos son obligatorios.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'El formato del email no es válido.';
    } elseif (!preg_match('/^[0-9+() .-]{7,20}$/', $telefono)) {
        $error = 'Introduce un telefono movil valido.';
    } elseif (strlen($password) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE nombre = ? OR email = ?");
        $stmt->execute([$nombre, $email]);

        if ($stmt->fetchColumn() > 0) {
            $error = 'El nombre de usuario o el email ya están en uso.';
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO usuarios (nombre, apellidos, direccion, telefono, email, password, rol)
                 VALUES (?, ?, ?, ?, ?, ?, 'usuario')"
            );
            $stmt->execute([$nombre, $apellidos, $direccion, $telefono, $email, $password_hash]);

            $_SESSION['error_login'] = '¡Cuenta creada! Ya puedes iniciar sesión.';
            header('Location: login.php');
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro | animalia</title>
    <link rel="icon"       type="image/png" href="../images/logo.png">
    <link rel="stylesheet" href="../styles/nature-theme.css">
    <link rel="stylesheet" href="../styles/menu.css">
    <link rel="stylesheet" href="../styles/login.css">
    <!-- Sin sesión activa, usuario_activo siempre es false en registro -->
    <script>window.usuario_activo = false;</script>
</head>
<body <?php echo get_body_attrs(); ?>>

    <h1>Registro</h1>

    <div id="menu_hamburguesa">
        <span></span>
        <span></span>
        <span></span>
    </div>

    <nav id="menu_movil" class="menu_desplegable">
        <ul>
            <li><a href="../inicio.php" class="traducible">Inicio</a></li>
            <li><a href="login.php" class="traducible">Iniciar Sesion</a></li>
            <li><a href="../compras/listaDeseos.php" class="traducible">Lista de Deseos</a></li>
            <li><a href="../contacto.php" class="traducible">Contacto</a></li>
        </ul>
    </nav>

    <?php if ($error): ?>
        <p class="mensaje-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <form method="post" novalidate>
        <?php echo csrf_input(); ?>
        <label for="nombre">Nombre:</label>
        <input type="text"
               id="nombre"
               name="nombre"
               required
               autocomplete="given-name"
               value="<?php echo htmlspecialchars($_POST['nombre'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

        <label for="apellidos">Apellidos:</label>
        <input type="text"
               id="apellidos"
               name="apellidos"
               required
               autocomplete="family-name"
               value="<?php echo htmlspecialchars($_POST['apellidos'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

        <label for="direccion">Direccion:</label>
        <input type="text"
               id="direccion"
               name="direccion"
               required
               autocomplete="street-address"
               value="<?php echo htmlspecialchars($_POST['direccion'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

        <label for="telefono">Telefono movil:</label>
        <input type="tel"
               id="telefono"
               name="telefono"
               required
               autocomplete="tel"
               value="<?php echo htmlspecialchars($_POST['telefono'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

        <label for="email">Email:</label>
        <input type="email"
               id="email"
               name="email"
               required
               autocomplete="email"
               value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

        <label for="password">Contraseña:</label>
        <input type="password"
               id="password"
               name="password"
               required
               autocomplete="new-password"
               minlength="8">

        <button type="submit">Registrarse</button>
    </form>

    <script src="../js/app.js"></script>
</body>
</html>
