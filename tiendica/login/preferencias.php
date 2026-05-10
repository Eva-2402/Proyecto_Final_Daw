<?php
require_once __DIR__ . '/../config_proyect/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit();
}

$usuario  = $_SESSION['usuario'];

require_once __DIR__ . '/../config_proyect/db.php';
$stmt_rol = $pdo->prepare("SELECT rol FROM usuarios WHERE nombre = ?");
$stmt_rol->execute([$usuario]);
$es_admin = ($stmt_rol->fetchColumn() === 'admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf($_POST['csrf_token'] ?? null);
    $temas_validos   = ['light', 'dark'];
    $idiomas_validos = ['es', 'en'];

    $nuevo_tema   = in_array($_POST['tema']   ?? '', $temas_validos)   ? $_POST['tema']   : 'light';
    $nuevo_idioma = in_array($_POST['idioma'] ?? '', $idiomas_validos) ? $_POST['idioma'] : 'es';

    $tiempo_expiracion = time() + (86400 * 30);
    setcookie('tema',   $nuevo_tema,   $tiempo_expiracion, '/');
    setcookie('idioma', $nuevo_idioma, $tiempo_expiracion, '/');

    $_SESSION['tema']   = $nuevo_tema;
    $_SESSION['idioma'] = $nuevo_idioma;
    $_SESSION['mensaje_exito'] = '💾 Preferencias guardadas. ¡Bienvenido, '
        . htmlspecialchars($usuario, ENT_QUOTES, 'UTF-8') . '!';

    unset($_SESSION['preferencias']);
    header('Location: ../inicio.php');
    exit();
}

$tema_actual   = $_SESSION['tema']   ?? 'light';
$idioma_actual = $_SESSION['idioma'] ?? 'es';
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($idioma_actual, ENT_QUOTES, 'UTF-8'); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('Preferencias'); ?> | animalia</title>
    <link rel="icon"       type="image/png" href="../images/logo.png">
    <link rel="stylesheet" href="../styles/nature-theme.css">
    <link rel="stylesheet" href="../styles/menu.css">
    <link rel="stylesheet" href="../styles/login.css">
    <script>window.usuario_activo = true;</script>
</head>
<body <?php echo get_body_attrs(); ?>>

    <div style="display: flex; align-items: center; gap: 1rem;">
        <button id="idiomaBtn" title="Cambiar idioma" class="icon-btn">
            <img id="idiomaIcon" src="../images/languages.png" alt="Idioma" class="icon-img">
        </button>
        <button id="temaBtn" title="Cambiar tema" class="icon-btn">
            <img id="temaIcon" src="../images/sun-moon.png" alt="Tema" class="icon-img">
        </button>
        <?php echo render_profile_chip('../'); ?>
    </div>

    <div id="menu_hamburguesa">
        <span></span>
        <span></span>
        <span></span>
    </div>

    <nav id="menu_movil" class="menu_desplegable">
        <ul>
            <li><a href="../inicio.php" class="traducible">Inicio</a></li>
            <li><a href="../compras/carrito.php" class="traducible">Carrito</a></li>
            <li><a href="../compras/listaDeseos.php" class="traducible">Lista de Deseos</a></li>
            <li><a href="perfil.php" class="traducible">Perfil</a></li>
            <?php if ($es_admin): ?>
                <li><a href="../admin/admin_panel.php" class="traducible">Panel de control</a></li>
            <?php endif; ?>
            <li><a href="logout.php" class="traducible">Cerrar sesion</a></li>
        </ul>
    </nav>

    <main style="max-width: 400px; margin: 2rem auto; background: #fff; padding: 2rem; border-radius: 12px;">
        <h2 class="traducible" data-i18n-key="Preferencias de usuario">Preferencias de usuario</h2>
        <form method="post">
            <?php echo csrf_input(); ?>
            <label for="tema">Tema:</label>
            <select name="tema" id="tema">
                <option value="light" <?php if ($tema_actual === 'light') echo 'selected'; ?>>Claro</option>
                <option value="dark"  <?php if ($tema_actual === 'dark')  echo 'selected'; ?>>Oscuro</option>
            </select>

            <br><br>

            <label for="idioma">Idioma:</label>
            <select name="idioma" id="idioma">
                <option value="es" <?php if ($idioma_actual === 'es') echo 'selected'; ?>>Español</option>
                <option value="en" <?php if ($idioma_actual === 'en') echo 'selected'; ?>>Inglés</option>
            </select>

            <br><br>
            <button type="submit" class="traducible" data-i18n-key="Guardar preferencias">Guardar preferencias</button>
        </form>
    </main>

    <script src="../js/app.js"></script>
    <?php render_site_footer('../'); ?>
</body>
</html>
