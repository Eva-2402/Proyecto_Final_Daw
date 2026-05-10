<?php
// ─── Traducción (dummy) ───────────────────────────────────────────────────────
if (!function_exists('t')) {
    function t(string $texto): string {
        return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
    }
}

// ─── Sesión ───────────────────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,          // Se destruye al cerrar el navegador
        'path'     => '/',
        'secure'   => false,      // Cambiar a true en producción con HTTPS
        'httponly' => true,        // JS no puede leer la cookie de sesión
        'samesite' => 'Lax',      // Protección básica contra CSRF
    ]);
    session_start();
}

// ─── Preferencias de tema ────────────────────────────────────────────────────
$temas_permitidos = ['light', 'dark'];
$tema_cookie      = $_COOKIE['tema'] ?? $_SESSION['tema'] ?? 'light';
$tema_usuario     = in_array($tema_cookie, $temas_permitidos, true) ? $tema_cookie : 'light';

$atributos_body = 'class="' . ($tema_usuario === 'dark' ? 'theme-dark' : 'theme-light') . '"';

function get_body_attrs(): string {
    global $atributos_body;
    return $atributos_body;
}

if (!function_exists('e')) {
    function e(string $value): string {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_input(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_is_valid(?string $token): bool {
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function require_valid_csrf(?string $token): void {
    if (!csrf_is_valid($token)) {
        http_response_code(403);
        exit('Solicitud no valida.');
    }
}

function current_user_data(): ?array {
    if (empty($_SESSION['id_usuario'])) {
        return null;
    }

    global $pdo;
    if (!isset($pdo)) {
        require_once __DIR__ . '/db.php';
    }

    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id_usuario = ?");
    $stmt->execute([(int)$_SESSION['id_usuario']]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    return $usuario ?: null;
}

function profile_photo_url(?array $usuario, string $prefix = ''): string {
    $foto = trim((string)($usuario['foto_perfil'] ?? ''));
    if ($foto === '') {
        return $prefix . 'images/logo.png';
    }
    if (preg_match('#^(https?:)?//#', $foto) || str_starts_with($foto, '/')) {
        return $foto;
    }
    return $prefix . ltrim($foto, '/');
}

function render_profile_chip(string $prefix = ''): string {
    $usuario = current_user_data();
    if (!$usuario) {
        return '';
    }

    $nombre = e((string)$usuario['nombre']);
    $foto = e(profile_photo_url($usuario, $prefix));

    return '<a class="profile-chip" href="' . $prefix . 'login/perfil.php" aria-label="Ver perfil">'
        . '<img src="' . $foto . '" alt="">'
        . '<span>' . $nombre . '</span>'
        . '</a>';
}

function render_session_controls(string $prefix = ''): string {
    if (empty($_SESSION['usuario'])) {
        return '';
    }

    return '<button id="idiomaBtn" title="Cambiar idioma" class="icon-btn">'
        . '<img id="idiomaIcon" src="' . e($prefix) . 'images/languages.png" alt="Idioma" class="icon-img">'
        . '</button>'
        . '<button id="temaBtn" title="Cambiar tema" class="icon-btn">'
        . '<img id="temaIcon" src="' . e($prefix) . 'images/sun-moon.png" alt="Tema" class="icon-img">'
        . '</button>'
        . render_profile_chip($prefix);
}

function render_site_footer(string $prefix = ''): void {
    ?>
    <footer class="site-footer">
        <div class="site-footer-inner">
            <a class="footer-brand" href="<?php echo e($prefix); ?>inicio.php">
                <img src="<?php echo e($prefix); ?>images/logo.png" alt="Logo Animalia">
                <span>animalia</span>
            </a>
            <p class="traducible" data-i18n-key="Esencial para tu mascota.">Esencial para tu mascota.</p>
            <nav class="footer-links" aria-label="Enlaces del pie de pagina">
                <a href="<?php echo e($prefix); ?>inicio.php" class="traducible" data-i18n-key="Inicio">Inicio</a>
                <a href="<?php echo e($prefix); ?>compras/carrito.php" class="traducible" data-i18n-key="Carrito">Carrito</a>
                <a href="<?php echo e($prefix); ?>compras/listaDeseos.php" class="traducible" data-i18n-key="Lista de deseos">Lista de deseos</a>
                <a href="<?php echo e($prefix); ?>contacto.php" class="traducible" data-i18n-key="Contacto">Contacto</a>
            </nav>
        </div>
    </footer>
    <?php
}
