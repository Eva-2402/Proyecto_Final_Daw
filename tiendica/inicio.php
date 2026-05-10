<?php
// Includes y configuración
require_once __DIR__ . '/config_proyect/config.php';
require_once __DIR__ . '/config_proyect/db.php';

// Clases cargadas
require_once __DIR__ . '/clases/Producto.php';
require_once __DIR__ . '/clases/TipoProducto.php';
require_once __DIR__ . '/clases/Accesorio.php';
require_once __DIR__ . '/clases/Cama.php';
require_once __DIR__ . '/clases/Comedero.php';
require_once __DIR__ . '/clases/Higiene.php';
require_once __DIR__ . '/clases/Juguete.php';

// Sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Usuario y rol 
$usuario_actual = $_SESSION['usuario'] ?? '';
$es_admin       = false;

if (!empty($usuario_actual)) {
    $stmt_rol = $pdo->prepare("SELECT rol FROM usuarios WHERE nombre = ?");
    $stmt_rol->execute([$usuario_actual]);
    $rol = $stmt_rol->fetchColumn();
    if ($rol === 'admin') {
        $es_admin = true;
    }
}

$usuario_escapado   = htmlspecialchars($usuario_actual, ENT_QUOTES, 'UTF-8');
$mensaje_bienvenida = "¡Holi " . $usuario_escapado . "!";

// Productos destacados
$stmt = $pdo->query(
    "SELECT id_producto, nombre, precio, imagen, id_tipo
     FROM productos
     ORDER BY id_producto DESC
     LIMIT 24"
);
$productos_destacados = $stmt->fetchAll(PDO::FETCH_ASSOC);

$mapa_tipos_productos = [
    1 => 'Cama',
    2 => 'Comedero',
    3 => 'Higiene',
    4 => 'Juguete',
    5 => 'Accesorio',
];

$mapa_categorias_productos = [
    1 => 'Camas',
    2 => 'Comederos',
    3 => 'Higiene',
    4 => 'Juguetes',
    5 => 'Accesorios',
];

$productos_busqueda = [];
foreach ($productos_destacados as $prod) {
    $clase = $mapa_tipos_productos[$prod['id_tipo']] ?? 'Accesorio';
    $tipo = new TipoProducto((int)$prod['id_tipo'], '');
    $producto_busqueda = new $clase(
        (int)$prod['id_producto'],
        (string)$prod['nombre'],
        (float)$prod['precio'],
        (string)$prod['imagen'],
        $tipo
    );

    $productos_busqueda[] = [
        'id' => (int)$prod['id_producto'],
        'nombre' => (string)$prod['nombre'],
        'precio' => (float)$prod['precio'],
        'imagen' => (string)$prod['imagen'],
        'categoria' => $mapa_categorias_productos[$prod['id_tipo']] ?? $clase,
        'rating' => round($producto_busqueda->getMediaValoracion(), 1),
        'totalVotos' => $producto_busqueda->getTotalValoraciones(),
    ];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>animalia - inicio</title>
    <link rel="stylesheet" href="styles/nature-theme.css">
    <link rel="stylesheet" href="styles/menu.css">
    <link rel="stylesheet" href="styles/compras.css">
    <link rel="stylesheet" href="styles/categorias.css">
    <link rel="stylesheet" href="styles/search.css">
    <link rel="stylesheet" href="styles/product-card.css">
    <link rel="stylesheet" href="styles/carrusel-mejorado.css">
    <link rel="icon" type="image/png" href="images/logo.png">
    <script>
        window.usuario_activo = <?php echo !empty($usuario_actual) ? 'true' : 'false'; ?>;
        window.animaliaCsrfToken = <?php echo json_encode(csrf_token(), JSON_UNESCAPED_SLASHES); ?>;
    </script>
</head>
<body <?php echo get_body_attrs(); if ($es_admin) echo ' data-user-admin="1"'; ?>>

    <div style="display: flex; align-items: center; gap: 1rem;">
        <h1 style="margin: 0; display: flex; align-items: center;">
            <img src="images/logo.png" alt="Logo Animalia" style="height: 60px; width: 60px; object-fit: contain; vertical-align: middle; border-radius: 50%;">
            <span class="traducible" data-i18n-key="animalia">animalia</span>
        </h1>
        <?php if (!empty($usuario_actual)): ?>
        <button id="idiomaBtn" title="Cambiar idioma" class="icon-btn">
            <img id="idiomaIcon" src="images/languages.png" alt="Idioma" class="icon-img">
        </button>
        <button id="temaBtn" title="Cambiar tema" class="icon-btn">
            <img id="temaIcon" src="images/sun-moon.png" alt="Tema" class="icon-img">
        </button>
        <?php echo render_profile_chip(''); ?>
        <?php endif; ?>
    </div>

    <!-- Menú hamburguesa -->
    <div id="menu_hamburguesa">
        <span></span>
        <span></span>
        <span></span>
    </div>

    <nav id="menu_movil" class="menu_desplegable">
        <ul>
            <li><a href="compras/listaDeseos.php" class="traducible" data-i18n-key="Lista de Deseos">Lista de Deseos</a></li>
            <li><a href="contacto.php" class="traducible" data-i18n-key="Contacto">Contacto</a></li>
            <?php if (!empty($usuario_actual)): ?>
                <li><a href="login/perfil.php" class="traducible" data-i18n-key="Perfil">Perfil</a></li>
            <?php else: ?>
                <li><a href="login/registro.php" class="traducible" data-i18n-key="Registro">Registro</a></li>
            <?php endif; ?>
            <?php
            if ($es_admin) {
                echo '<li><a href="admin/admin_panel.php" class="traducible" data-i18n-key="Panel de control">Panel de control</a></li>';
            }
            ?>
            <li><a href="compras/carrito.php" class="traducible" data-i18n-key="Carrito">Carrito</a></li>
            <?php if (!empty($usuario_actual)): ?>
                <li><a href="login/logout.php" class="traducible" data-i18n-key="Cerrar sesión">Cerrar sesión</a></li>
            <?php else: ?>
                <li><a href="login/login.php" class="traducible" data-i18n-key="Iniciar Sesión">Iniciar Sesión</a></li>
            <?php endif; ?>
        </ul>
    </nav>

    <?php if (!empty($usuario_actual)): ?>
        <p class="mensaje-bienvenida welcome-card">
            <span><span class="traducible" data-i18n-key="Holi">Holi</span> <?php echo $usuario_escapado; ?>!</span>
            <?php if ($es_admin): ?>
                <img src="images/gato.gif" alt="admin">
            <?php endif; ?>
        </p>
    <?php endif; ?>

    <!-- Mini lista de deseos -->
    <aside class="mini-deseos" aria-label="Vista previa lista de deseos">
        <?php $totalDeseos = count($_SESSION['lista_deseos'] ?? []); ?>
        <span class="contador"><?php echo $totalDeseos; ?></span>
        <span class="traducible" data-i18n-key="en tu lista">en tu lista</span>
        <?php if (!empty($_SESSION['lista_deseos'])): ?>
            <?php foreach (array_slice($_SESSION['lista_deseos'], 0, 3) as $pd): ?>
                <?php
                $imagen_deseo = is_array($pd) ? ($pd['imagen'] ?? '') : (string)$pd;
                ?>
                <a href="compras/listaDeseos.php">
                    <img class="mini-deseo" src="<?php echo htmlspecialchars($imagen_deseo, ENT_QUOTES, 'UTF-8'); ?>" alt="deseo">
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </aside>

    <main id="productos">
        <!-- Buscador React -->
        <div id="reactSearchRoot"></div>

        <!-- Categorías -->
        <nav class="category-nav" aria-label="Categorias de productos">
            <ul class="categorias">
                <li><a href="categorias/camas.php"      class="traducible" data-i18n-key="Camas">Camas</a></li>
                <li><a href="categorias/comederos.php"  class="traducible" data-i18n-key="Comederos">Comederos</a></li>
                <li><a href="categorias/higiene.php"    class="traducible" data-i18n-key="Higiene">Higiene</a></li>
                <li><a href="categorias/juguetes.php"   class="traducible" data-i18n-key="Juguetes">Juguetes</a></li>
                <li><a href="categorias/accesorios.php" class="traducible" data-i18n-key="Accesorios">Accesorios</a></li>
            </ul>

            <label class="category-select-wrap" for="homeCategorySelect">
                <span class="traducible" data-i18n-key="Categorias">Categorias</span>
                <select id="homeCategorySelect" class="category-select" aria-label="Seleccionar categoria">
                    <option value="" class="traducible" data-i18n-key="Elige una categoria">Elige una categoria</option>
                    <option value="categorias/camas.php" class="traducible" data-i18n-key="Camas">Camas</option>
                    <option value="categorias/comederos.php" class="traducible" data-i18n-key="Comederos">Comederos</option>
                    <option value="categorias/higiene.php" class="traducible" data-i18n-key="Higiene">Higiene</option>
                    <option value="categorias/juguetes.php" class="traducible" data-i18n-key="Juguetes">Juguetes</option>
                    <option value="categorias/accesorios.php" class="traducible" data-i18n-key="Accesorios">Accesorios</option>
                </select>
            </label>
        </nav>

        <!-- Carrusel de productos destacados mejorado -->
        <h3 class="traducible" data-i18n-key="Productos destacados">Productos destacados</h3>
        
        <?php if (empty($productos_destacados)): ?>
            <div class="productos-vacio">
                <p>No hay productos cargados todavia.</p>
            </div>
        <?php else: ?>
        <div class="carousel-mejorado">
            <div class="carousel-mejorado-wrapper">
                <!-- Botón anterior -->
                <button class="carousel-nav-btn carousel-nav-prev" aria-label="Anterior" title="Anterior">
                    &#8249;
                </button>

                <!-- Track del carrusel -->
                <div class="carousel-track-mejorado">
                    <?php
                    $mapa_tipos = [
                        1 => 'Cama',
                        2 => 'Comedero',
                        3 => 'Higiene',
                        4 => 'Juguete',
                        5 => 'Accesorio',
                    ];

                    foreach ($productos_destacados as $prod):
                        $clase   = $mapa_tipos[$prod['id_tipo']] ?? 'Accesorio';
                        $tipo    = new TipoProducto($prod['id_tipo'], '');
                        $producto = new $clase(
                            $prod['id_producto'],
                            $prod['nombre'],
                            $prod['precio'],
                            $prod['imagen'],
                            $tipo
                        );
                        $mapa_categorias = [
                            1 => 'Camas',
                            2 => 'Comederos',
                            3 => 'Higiene',
                            4 => 'Juguetes',
                            5 => 'Accesorios',
                        ];
                        $categoria = $mapa_categorias[$prod['id_tipo']] ?? $clase;
                        $rating = $producto->getMediaValoracion();
                        $total_votos = $producto->getTotalValoraciones();
                    ?>
                        <div class="carousel-item">
                            <div class="product-card"
                                 data-product-id="<?php echo (int)$prod['id_producto']; ?>"
                                 data-product-name="<?php echo htmlspecialchars($prod['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                                 data-product-price="<?php echo htmlspecialchars($prod['precio'], ENT_QUOTES, 'UTF-8'); ?>"
                                 data-product-image="<?php echo htmlspecialchars($prod['imagen'], ENT_QUOTES, 'UTF-8'); ?>"
                                 data-rating-action="config_proyect/valoracion.php"
                                 data-wishlist-action="compras/listaDeseos.php">
                                
                                <!-- Zona de imagen -->
                                <div class="product-card-image-container">
                                    <img src="<?php echo htmlspecialchars($prod['imagen'], ENT_QUOTES, 'UTF-8'); ?>"
                                         alt="<?php echo htmlspecialchars($prod['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                                         class="product-card-image">
                                    
                                    <!-- Botón Wishlist -->
                                    <button class="product-card-wishlist-btn" type="button" title="Agregar a lista de deseos" aria-label="Agregar a lista de deseos" data-i18n-title="Agregar a lista de deseos" data-i18n-aria-label="Agregar a lista de deseos">
                                        <svg class="product-card-wishlist-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                                        </svg>
                                    </button>
                                </div>
                                
                                <!-- Contenido -->
                                <div class="product-card-content">
                                    <!-- Categoría -->
                                    <p class="product-card-category traducible" data-i18n-key="<?php echo htmlspecialchars($categoria, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($categoria, ENT_QUOTES, 'UTF-8'); ?></p>
                                    
                                    <!-- Nombre -->
                                    <h3 class="product-card-name traducible" data-i18n-key="<?php echo htmlspecialchars($prod['nombre'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo htmlspecialchars($prod['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                                    </h3>
                                    
                                    <!-- Rating -->
                                    <div class="product-card-rating-container">
                                        <div class="product-card-stars">
                                            <?php 
                                                $starsCount = (int)$rating;
                                                for ($i = 0; $i < 5; $i++): ?>
                                                <svg class="product-card-star <?php echo ($i < $starsCount) ? 'filled' : ''; ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                                                </svg>
                                            <?php endfor; ?>
                                        </div>
                                        <span class="product-card-rating-text"><?php echo number_format($rating, 1); ?></span>
                                        <span class="product-card-rating-count">(<?php echo $total_votos; ?>)</span>
                                    </div>
                                    
                                    <!-- Precio -->
                                    <div class="product-card-price-container">
                                        <div class="product-card-price-group">
                                            <span class="product-card-current-price">
                                                €<?php echo number_format($prod['precio'], 2); ?>
                                            </span>
                                        </div>
                                        <span class="product-card-stock-badge traducible" data-i18n-key="✓ Disponible">✓ Disponible</span>
                                    </div>
                                    
                                    <!-- Botón Agregar -->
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

                <!-- Botón siguiente -->
                <button class="carousel-nav-btn carousel-nav-next" aria-label="Siguiente" title="Siguiente">
                    &#8250;
                </button>
            </div>

            <!-- Indicadores (dots) -->
            <div class="carousel-indicators">
                <?php for ($i = 0; $i < count($productos_destacados); $i++): ?>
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
            ratingAction: 'config_proyect/valoracion.php',
            wishlistAction: 'compras/listaDeseos.php'
        };
    </script>
    <script src="js/app.js"></script>
    <script src="js/carrusel-mejorado.js"></script>
    <script src="js/product-card.js"></script>
    <script src="https://unpkg.com/react@18/umd/react.production.min.js"></script>
    <script src="https://unpkg.com/react-dom@18/umd/react-dom.production.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fuse.js@7.0.0"></script>
    <script src="js/react-search.js"></script>
    <?php render_site_footer(''); ?>
</body>
</html>
