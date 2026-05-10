<?php
require_once __DIR__ . '/../config_proyect/config.php';
require_once __DIR__ . '/../config_proyect/db.php';
require_once __DIR__ . '/../clases/Producto.php';
require_once __DIR__ . '/../clases/TipoProducto.php';
require_once __DIR__ . '/../clases/Cama.php';
require_once __DIR__ . '/../clases/Comedero.php';
require_once __DIR__ . '/../clases/Higiene.php';
require_once __DIR__ . '/../clases/Juguete.php';
require_once __DIR__ . '/../clases/Accesorio.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$categoria_id = (int)($categoria_id ?? 1);

$categorias_config = [
    1 => ['nombre' => 'Camas', 'clase' => 'Cama'],
    2 => ['nombre' => 'Comederos', 'clase' => 'Comedero'],
    3 => ['nombre' => 'Higiene', 'clase' => 'Higiene'],
    4 => ['nombre' => 'Juguetes', 'clase' => 'Juguete'],
    5 => ['nombre' => 'Accesorios', 'clase' => 'Accesorio'],
];

$categoria = $categorias_config[$categoria_id] ?? $categorias_config[1];
$categoria_nombre = $categoria['nombre'];
$categoria_clase = $categoria['clase'];

$usuario_actual = $_SESSION['usuario'] ?? '';
$es_admin = false;

if (!empty($usuario_actual)) {
    $stmt_rol = $pdo->prepare("SELECT rol FROM usuarios WHERE nombre = ?");
    $stmt_rol->execute([$usuario_actual]);
    $es_admin = ($stmt_rol->fetchColumn() === 'admin');
}

try {
    $stmt = $pdo->prepare(
        "SELECT id_producto, nombre, precio, imagen, id_tipo
         FROM productos
         WHERE id_tipo = ?
         ORDER BY id_producto DESC"
    );
    $stmt->execute([$categoria_id]);
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $productos = [];
    $error_sql = $e->getMessage();
}

$productos_busqueda = [];
foreach ($productos as $prod_busqueda) {
    $tipo_busqueda = new TipoProducto((int)$prod_busqueda['id_tipo'], $categoria_nombre);
    $producto_busqueda = new $categoria_clase(
        (int)$prod_busqueda['id_producto'],
        (string)$prod_busqueda['nombre'],
        (float)$prod_busqueda['precio'],
        (string)$prod_busqueda['imagen'],
        $tipo_busqueda
    );
    $productos_busqueda[] = [
        'id' => (int)$prod_busqueda['id_producto'],
        'nombre' => (string)$prod_busqueda['nombre'],
        'precio' => (float)$prod_busqueda['precio'],
        'imagen' => categoria_image_src((string)$prod_busqueda['imagen']),
        'categoria' => $categoria_nombre,
        'rating' => round($producto_busqueda->getMediaValoracion(), 1),
        'totalVotos' => $producto_busqueda->getTotalValoraciones(),
    ];
}

if (!function_exists('e')) {
    function e(string $value): string {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}

function categoria_image_src(string $ruta): string {
    $ruta = trim($ruta);
    if ($ruta === '' || preg_match('#^(https?:)?//#', $ruta) || str_starts_with($ruta, '/')) {
        return $ruta;
    }
    if (str_starts_with($ruta, '../')) {
        return $ruta;
    }
    return '../' . ltrim($ruta, './');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($categoria_nombre); ?> | animalia</title>
    <link rel="icon" type="image/png" href="../images/logo.png">
    <link rel="stylesheet" href="../styles/nature-theme.css">
    <link rel="stylesheet" href="../styles/menu.css">
    <link rel="stylesheet" href="../styles/compras.css">
    <link rel="stylesheet" href="../styles/categorias.css">
    <link rel="stylesheet" href="../styles/search.css">
    <link rel="stylesheet" href="../styles/product-card.css">
    <link rel="stylesheet" href="../styles/carrusel-mejorado.css">
    <script>
        window.usuario_activo = <?php echo !empty($usuario_actual) ? 'true' : 'false'; ?>;
        window.animaliaCsrfToken = <?php echo json_encode(csrf_token(), JSON_UNESCAPED_SLASHES); ?>;
    </script>
</head>
<body <?php echo get_body_attrs(); ?>>
    <header style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
        <h1 style="margin: 0; display: flex; align-items: center; gap: 0.5rem;">
            <img src="../images/logo.png" alt="Logo Animalia" style="height: 50px; width: 50px; object-fit: contain; border-radius: 50%;">
            <span class="traducible" data-i18n-key="<?php echo e($categoria_nombre); ?>"><?php echo e($categoria_nombre); ?></span>
        </h1>

        <?php if (!empty($usuario_actual)): ?>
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
    </header>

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
            <li><a href="../login/registro.php" class="traducible">Registro</a></li>
            <li><a href="../contacto.php" class="traducible">Contacto</a></li>
            <?php if (!empty($usuario_actual)): ?>
                <li><a href="../login/perfil.php" class="traducible">Perfil</a></li>
            <?php endif; ?>
            <?php if ($es_admin): ?>
                <li><a href="../admin/admin_panel.php" class="traducible">Panel de control</a></li>
            <?php endif; ?>
            <?php if (!empty($usuario_actual)): ?>
                <li><a href="../login/logout.php" class="traducible" data-i18n-key="Cerrar sesion">Cerrar sesion</a></li>
            <?php else: ?>
                <li><a href="../login/login.php" class="traducible">Iniciar Sesion</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <aside class="mini-deseos" aria-label="Vista previa lista de deseos">
        <?php $totalDeseos = count($_SESSION['lista_deseos'] ?? []); ?>
        <span class="contador"><?php echo $totalDeseos; ?></span>
        <span class="traducible" data-i18n-key="en tu lista">en tu lista</span>
        <?php foreach (array_slice($_SESSION['lista_deseos'] ?? [], 0, 3) as $pd): ?>
            <?php $imagen_deseo = is_array($pd) ? ($pd['imagen'] ?? '') : (string)$pd; ?>
            <a href="../compras/listaDeseos.php">
                <img class="mini-deseo" src="<?php echo e($imagen_deseo); ?>" alt="deseo">
            </a>
        <?php endforeach; ?>
    </aside>

    <main id="productos">
        <nav class="category-nav" aria-label="Categorias de productos">
            <ul class="categorias">
                <?php foreach ($categorias_config as $id => $config): ?>
                    <?php $archivo = strtolower($config['nombre']) . '.php'; ?>
                    <li class="categoria-item">
                        <a href="<?php echo e($archivo); ?>" class="categoria-link traducible" data-i18n-key="<?php echo e($config['nombre']); ?>">
                            <?php echo e($config['nombre']); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <label class="category-select-wrap" for="categorySelect">
                <span class="traducible" data-i18n-key="Categorias">Categorias</span>
                <select id="categorySelect" class="category-select" aria-label="Seleccionar categoria">
                    <option value="" class="traducible" data-i18n-key="Elige una categoria">Elige una categoria</option>
                    <?php foreach ($categorias_config as $id => $config): ?>
                        <?php $archivo = strtolower($config['nombre']) . '.php'; ?>
                        <option value="<?php echo e($archivo); ?>" class="traducible" data-i18n-key="<?php echo e($config['nombre']); ?>" <?php echo $id === $categoria_id ? 'selected' : ''; ?>>
                            <?php echo e($config['nombre']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </nav>

        <h3 class="traducible" data-i18n-key="Productos">Productos</h3>

        <?php if (!empty($productos)): ?>
            <section class="category-search-panel" aria-label="Buscador de productos de la categoria">
                <div id="reactSearchRoot"></div>
            </section>
        <?php endif; ?>

        <?php if (!empty($error_sql)): ?>
            <div style="background:red;color:white;padding:8px;font-weight:bold;">
                Error SQL: <?php echo e($error_sql); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($productos)): ?>
            <div style="text-align: center; padding: 3rem; color: var(--color-muted-foreground, #777);">
                <p>No hay productos disponibles en esta categoria.</p>
                <a href="../inicio.php">Volver al inicio</a>
            </div>
        <?php else: ?>
            <div class="carousel-mejorado">
                <div class="carousel-mejorado-wrapper">
                    <button class="carousel-nav-btn carousel-nav-prev" aria-label="Anterior" title="Anterior">&#8249;</button>

                    <div class="carousel-track-mejorado">
                        <?php foreach ($productos as $prod): ?>
                            <?php
                            $tipo = new TipoProducto((int)$prod['id_tipo'], $categoria_nombre);
                            $producto = new $categoria_clase(
                                (int)$prod['id_producto'],
                                (string)$prod['nombre'],
                                (float)$prod['precio'],
                                (string)$prod['imagen'],
                                $tipo
                            );
                            $rating = $producto->getMediaValoracion();
                            $total_votos = $producto->getTotalValoraciones();
                            $imagen = categoria_image_src((string)$prod['imagen']);
                            ?>
                            <div class="carousel-item">
                                <div class="product-card"
                                     data-product-id="<?php echo (int)$prod['id_producto']; ?>"
                                     data-product-name="<?php echo e((string)$prod['nombre']); ?>"
                                     data-product-price="<?php echo e((string)$prod['precio']); ?>"
                                     data-product-image="<?php echo e($imagen); ?>"
                                     data-rating-action="../config_proyect/valoracion.php"
                                     data-wishlist-action="../compras/listaDeseos.php">
                                    <div class="product-card-image-container">
                                        <img src="<?php echo e($imagen); ?>" alt="<?php echo e((string)$prod['nombre']); ?>" class="product-card-image">
                                        <button class="product-card-wishlist-btn" type="button" title="Agregar a lista de deseos" aria-label="Agregar a lista de deseos" data-i18n-title="Agregar a lista de deseos" data-i18n-aria-label="Agregar a lista de deseos">
                                            <svg class="product-card-wishlist-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                                            </svg>
                                        </button>
                                    </div>

                                    <div class="product-card-content">
                                        <p class="product-card-category traducible" data-i18n-key="<?php echo e($categoria_nombre); ?>"><?php echo e($categoria_nombre); ?></p>
                                        <h3 class="product-card-name traducible" data-i18n-key="<?php echo e((string)$prod['nombre']); ?>">
                                            <?php echo e((string)$prod['nombre']); ?>
                                        </h3>

                                        <div class="product-card-rating-container">
                                            <div class="product-card-stars">
                                                <?php $starsCount = (int)round($rating); ?>
                                                <?php for ($i = 0; $i < 5; $i++): ?>
                                                    <svg class="product-card-star <?php echo ($i < $starsCount) ? 'filled' : ''; ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                                                    </svg>
                                                <?php endfor; ?>
                                            </div>
                                            <span class="product-card-rating-text"><?php echo number_format($rating, 1); ?></span>
                                            <span class="product-card-rating-count">(<?php echo (int)$total_votos; ?>)</span>
                                        </div>

                                        <div class="product-card-price-container">
                                            <div class="product-card-price-group">
                                                <span class="product-card-current-price"><?php echo number_format((float)$prod['precio'], 2); ?> EUR</span>
                                            </div>
                                            <span class="product-card-stock-badge traducible" data-i18n-key="Disponible">Disponible</span>
                                        </div>

                                        <button class="product-card-add-to-cart" type="button" title="Agregar al carrito" data-i18n-title="Agregar al carrito">
                                            <svg class="product-card-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <circle cx="9" cy="21" r="1"></circle>
                                                <circle cx="20" cy="21" r="1"></circle>
                                                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                            </svg>
                                            <span class="traducible" data-i18n-key="Agregar">Agregar</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <button class="carousel-nav-btn carousel-nav-next" aria-label="Siguiente" title="Siguiente">&#8250;</button>
                </div>

                <div class="carousel-indicators">
                    <?php for ($i = 0; $i < count($productos); $i++): ?>
                        <button class="carousel-indicator <?php echo $i === 0 ? 'active' : ''; ?>" aria-label="Ir a producto <?php echo $i + 1; ?>"></button>
                    <?php endfor; ?>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <script>
        window.animaliaSearchProducts = <?php echo json_encode($productos_busqueda, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        window.animaliaSearchConfig = {
            usuarioActivo: <?php echo !empty($usuario_actual) ? 'true' : 'false'; ?>,
            ratingAction: '../config_proyect/valoracion.php',
            wishlistAction: '../compras/listaDeseos.php',
            hideCategorySelect: true,
            placeholder: 'Buscar en <?php echo e($categoria_nombre); ?>...'
        };
    </script>
    <script src="../js/app.js"></script>
    <script src="../js/carrusel-mejorado.js"></script>
    <script src="../js/product-card.js"></script>
    <script src="https://unpkg.com/react@18/umd/react.production.min.js"></script>
    <script src="https://unpkg.com/react-dom@18/umd/react-dom.production.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fuse.js@7.0.0"></script>
    <script src="../js/react-search.js"></script>
    <?php render_site_footer('../'); ?>
</body>
</html>
