<?php
require_once __DIR__ . '/../config_proyect/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['lista_deseos'])) {
    $_SESSION['lista_deseos'] = [];
}

$productos_para_carrito = [];
if (!empty($_SESSION['lista_deseos'])) {
    require_once __DIR__ . '/../config_proyect/db.php';
    $nombres_deseos = array_values(array_unique(array_filter(array_map(
        fn($deseo) => is_array($deseo) ? (string)($deseo['nombre'] ?? '') : '',
        $_SESSION['lista_deseos']
    ))));

    if (!empty($nombres_deseos)) {
        $placeholders = implode(',', array_fill(0, count($nombres_deseos), '?'));
        $stmt_productos = $pdo->prepare(
            "SELECT id_producto, nombre, precio, imagen
             FROM productos
             WHERE nombre IN ($placeholders)"
        );
        $stmt_productos->execute($nombres_deseos);
        foreach ($stmt_productos->fetchAll(PDO::FETCH_ASSOC) as $producto) {
            $productos_para_carrito[(string)$producto['nombre']] = [
                'id_producto' => (int)$producto['id_producto'],
                'nombre' => (string)$producto['nombre'],
                'precio' => (float)$producto['precio'],
                'imagen' => '../' . ltrim((string)$producto['imagen'], './'),
            ];
        }
    }
}

// ─── Procesamiento POST ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf($_POST['csrf_token'] ?? null);
    $accion          = $_POST['accion']          ?? '';
    $producto_imagen = trim($_POST['producto_imagen'] ?? '');
    $producto_nombre = trim($_POST['producto_nombre'] ?? '');

    $producto_a_guardar = [
        'imagen' => htmlspecialchars($producto_imagen, ENT_QUOTES, 'UTF-8'),
        'nombre' => htmlspecialchars($producto_nombre, ENT_QUOTES, 'UTF-8'),
    ];

    if (($accion === 'añadir_deseo' || $accion === 'anadir_deseo') && !empty($producto_a_guardar['imagen'])) {
        $existe = in_array(
            $producto_a_guardar['imagen'],
            array_column($_SESSION['lista_deseos'], 'imagen'),
            true
        );
        if (!$existe) {
            $_SESSION['lista_deseos'][] = $producto_a_guardar;
            $_SESSION['mensaje_deseo'] = '¡Has añadido "' . $producto_a_guardar['nombre'] . '" a tu lista!';
        } else {
            $_SESSION['mensaje_deseo'] = '"' . $producto_a_guardar['nombre'] . '" ya está en la lista.';
        }
    }

    if ($accion === 'eliminar_deseo' && !empty($producto_a_guardar['imagen'])) {
        $indice_a_eliminar = -1;
        foreach ($_SESSION['lista_deseos'] as $indice => $item) {
            if ($item['imagen'] === $producto_a_guardar['imagen']) {
                $indice_a_eliminar = $indice;
                break;
            }
        }
        if ($indice_a_eliminar !== -1) {
            array_splice($_SESSION['lista_deseos'], $indice_a_eliminar, 1);
            $_SESSION['mensaje_deseo'] = 'Producto eliminado: "' . $producto_a_guardar['nombre'] . '".';
        } else {
            $_SESSION['mensaje_deseo'] = 'El producto a eliminar no se encontró.';
        }
    }

    if ($accion === 'vaciar_lista') {
        $_SESSION['lista_deseos'] = [];
        $_SESSION['mensaje_deseo'] = 'Lista de deseos vaciada.';
    }

    if ($accion === 'enviar_carrito' && !empty($_SESSION['lista_deseos'])) {
        if (!isset($_SESSION['carrito'])) {
            $_SESSION['carrito'] = [];
        }
        foreach ($_SESSION['lista_deseos'] as $deseo) {
            $_SESSION['carrito'][] = [
                'imagen' => $deseo['imagen'],
                'nombre' => $deseo['nombre'],
            ];
        }
        $_SESSION['mensaje_deseo'] = 'Productos enviados al carrito.';
        $_SESSION['lista_deseos'] = [];
    }

    header('Location: listaDeseos.php');
    exit();
}

// ─── Rol para el menú ────────────────────────────────────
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
    <title>Lista de Deseos | animalia</title>
    <link rel="icon"       type="image/png" href="../images/logo.png">
    <link rel="stylesheet" href="../styles/nature-theme.css">
    <link rel="stylesheet" href="../styles/menu.css">
    <link rel="stylesheet" href="../styles/compras.css">

    <script>window.usuario_activo = <?php echo !empty($_SESSION['usuario']) ? 'true' : 'false'; ?>;</script>
</head>
<body <?php echo get_body_attrs(); ?>>

    <?php if (!empty($_SESSION['usuario'])): ?>
    <div style="display: flex; align-items: center; gap: 1rem;">
        <?php echo render_session_controls('../'); ?>
    </div>
    <?php endif; ?>

    <h1 class="traducible" data-i18n-key="Mi Lista de Deseos">Mi Lista de Deseos</h1>

    <div id="menu_hamburguesa">
        <span></span>
        <span></span>
        <span></span>
    </div>

    <nav id="menu_movil" class="menu_desplegable">
        <ul>
            <li><a href="../inicio.php"             class="traducible" data-i18n-key="Inicio">Inicio</a></li>
            <li><a href="../login/registro.php"     class="traducible" data-i18n-key="Registro">Registro</a></li>
            <li><a href="../contacto.php"           class="traducible" data-i18n-key="Contacto">Contacto</a></li>
            <?php if (!empty($_SESSION['usuario'])): ?>
                <li><a href="../login/perfil.php"   class="traducible" data-i18n-key="Perfil">Perfil</a></li>
            <?php endif; ?>
            <?php if ($es_admin): ?>
                <li><a href="../admin/admin_panel.php" class="traducible" data-i18n-key="Panel de control">Panel de control</a></li>
            <?php endif; ?>
            <?php if (isset($_SESSION['usuario'])): ?>
                <li><a href="../login/logout.php"   class="traducible" data-i18n-key="Cerrar sesión">Cerrar sesión</a></li>
            <?php else: ?>
                <li><a href="../login/login.php"    class="traducible" data-i18n-key="Iniciar Sesión">Iniciar Sesión</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <?php if (!empty($_SESSION['mensaje_deseo'])): ?>
        <p class="msg-ok"><?php echo htmlspecialchars($_SESSION['mensaje_deseo'], ENT_QUOTES, 'UTF-8'); ?></p>
        <?php unset($_SESSION['mensaje_deseo']); ?>
    <?php endif; ?>

    <!-- Miniaturas rápidas -->
    <section class="mini-deseos" aria-label="Vista previa lista de deseos">
        <?php
        $totalDeseos    = count($_SESSION['lista_deseos'] ?? []);
        $primeros_deseos = array_slice($_SESSION['lista_deseos'] ?? [], 0, 3);
        foreach ($primeros_deseos as $deseo):
            $ruta_imagen = is_array($deseo) ? ($deseo['imagen'] ?? '') : (string)$deseo;
        ?>
            <img src="<?php echo htmlspecialchars($ruta_imagen, ENT_QUOTES, 'UTF-8'); ?>"
                 alt="Miniatura de deseo">
        <?php endforeach; ?>
        <?php if ($totalDeseos > 3): ?>
            <span>... y <?php echo $totalDeseos - 3; ?> más</span>
        <?php endif; ?>
        <span><span class="traducible" data-i18n-key="Total:">Total:</span> <?php echo $totalDeseos; ?></span>
    </section>

    <!-- Lista completa -->
    <section id="lista-deseos">
        <ul style="list-style:none; padding:0; max-width:700px; margin:2rem auto;">
            <?php foreach ($_SESSION['lista_deseos'] as $deseo): ?>
                <li class="item-carrito"
                    style="display:grid; grid-template-columns:60px 1fr auto; gap:1rem; align-items:center; margin-bottom:1rem;">
                    <img src="<?php echo htmlspecialchars($deseo['imagen'], ENT_QUOTES, 'UTF-8'); ?>"
                         alt="<?php echo htmlspecialchars($deseo['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                         style="width:60px; height:60px; border-radius:8px; object-fit:cover;">
                    <div class="producto-info">
                        <span class="producto-nombre traducible"
                              data-i18n-key="<?php echo htmlspecialchars($deseo['nombre'], ENT_QUOTES, 'UTF-8'); ?>">
                            <?php echo htmlspecialchars($deseo['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>
                    <form method="post" style="margin:0;">
                        <?php echo csrf_input(); ?>
                        <input type="hidden" name="producto_imagen"
                               value="<?php echo htmlspecialchars($deseo['imagen'], ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="producto_nombre"
                               value="<?php echo htmlspecialchars($deseo['nombre'], ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="accion" value="eliminar_deseo">
                        <button type="submit" class="borrar" title="Eliminar">🗑️</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if ($totalDeseos > 0): ?>
            <form method="post" style="display:inline-block; margin:1rem 0;">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="accion" value="vaciar_lista">
                <button type="submit" class="boton-vaciar traducible" data-i18n-key="Vaciar lista">Vaciar lista</button>
            </form>
        <?php endif; ?>

        <?php if ($totalDeseos > 0): ?>
            <form id="enviar-carrito-form" method="post" style="display:inline-block; margin:1rem 0;">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="accion" value="enviar_carrito">
                <button type="submit" class="volver traducible" data-i18n-key="Enviar al carrito de compras">Enviar al carrito de compras</button>
            </form>
        <?php endif; ?>

        <a href="../inicio.php" class="volver traducible" data-i18n-key="Volver al inicio" style="margin-left:1rem;">Volver al inicio</a>
    </section>

    <script src="../js/app.js"></script>
    <script>
        window.animaliaWishlistProducts = <?php
            echo json_encode(array_values($productos_para_carrito), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        ?>;

        document.getElementById('enviar-carrito-form')?.addEventListener('submit', async function(event) {
            event.preventDefault();

            const productos = Array.isArray(window.animaliaWishlistProducts) ? window.animaliaWishlistProducts : [];
            if (productos.length === 0) {
                alert(window.animaliaT ? window.animaliaT('No hay productos válidos para enviar al carrito.') : 'No hay productos válidos para enviar al carrito.');
                return;
            }

            let carrito = [];
            try {
                const guardado = JSON.parse(localStorage.getItem('carrito') || '[]');
                carrito = Array.isArray(guardado) ? guardado : [];
            } catch {
                carrito = [];
            }

            productos.forEach((producto) => {
                const existente = carrito.find((item) => Number(item.id_producto) === Number(producto.id_producto));
                if (existente) {
                    existente.cantidad = Math.min(99, (Number(existente.cantidad) || 1) + 1);
                } else {
                    carrito.push({
                        id_producto: Number(producto.id_producto),
                        nombre: producto.nombre,
                        precio: Number(producto.precio),
                        cantidad: 1,
                        imagen: producto.imagen
                    });
                }
            });

            localStorage.setItem('carrito', JSON.stringify(carrito));

            try {
                await fetch('listaDeseos.php', {
                    method: 'POST',
                    body: new FormData(this),
                    credentials: 'same-origin'
                });
            } finally {
                window.location.href = 'carrito.php';
            }
        });
    </script>
    <?php render_site_footer('../'); ?>
</body>
</html>
