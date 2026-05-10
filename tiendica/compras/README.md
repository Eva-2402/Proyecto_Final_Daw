# compras

Gestiona carrito, lista de deseos y procesamiento de compras.

- `carrito.php`: vista del carrito basada en `localStorage`, con token CSRF para la compra.
- `procesar_compra.php`: endpoint JSON que valida CSRF, recalcula precios desde BD y crea ventas.
- `listaDeseos.php`: lista de deseos guardada en sesion y sincronizada con el carrito del navegador.
