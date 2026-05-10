const CART_KEY = "carrito";
const MAX_QTY = 99;

let carrito = leerCarrito();

function leerCarrito() {
    try {
        const data = JSON.parse(localStorage.getItem(CART_KEY) || "[]");
        return Array.isArray(data) ? data.map(normalizarProducto).filter(Boolean) : [];
    } catch {
        return [];
    }
}

function normalizarProducto(producto) {
    const id = Number(producto.id_producto);
    const precio = Number(producto.precio);
    const cantidad = Math.min(MAX_QTY, Math.max(1, Number(producto.cantidad) || 1));

    if (!id || !producto.nombre || Number.isNaN(precio)) return null;

    return {
        id_producto: id,
        nombre: String(producto.nombre),
        precio,
        cantidad,
        imagen: producto.imagen ? String(producto.imagen) : ""
    };
}

function guardarCarrito() {
    localStorage.setItem(CART_KEY, JSON.stringify(carrito));
}

function formatoPrecio(valor) {
    return new Intl.NumberFormat("es-ES", {
        style: "currency",
        currency: "EUR"
    }).format(Number(valor) || 0);
}

function escaparHtml(texto) {
    return String(texto)
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
}

function t(key) {
    return typeof window.animaliaT === "function" ? window.animaliaT(key) : key;
}

function resumenCarrito() {
    return carrito.reduce((resumen, producto) => {
        resumen.unidades += producto.cantidad;
        resumen.total += producto.precio * producto.cantidad;
        return resumen;
    }, { unidades: 0, total: 0 });
}

function mostrarCarrito() {
    const lista = document.getElementById("lista-carrito");
    const totalTexto = document.getElementById("total");
    const contadorTexto = document.getElementById("cart-count");
    const acciones = document.querySelector(".cart-actions");

    if (!lista || !totalTexto) return;

    const resumen = resumenCarrito();
    if (contadorTexto) {
        contadorTexto.textContent = `${resumen.unidades} ${t(resumen.unidades === 1 ? "producto" : "productos")}`;
    }

    totalTexto.textContent = formatoPrecio(resumen.total);
    lista.innerHTML = "";

    if (carrito.length === 0) {
        lista.innerHTML = `
            <li class="cart-empty-state">
                <strong>${escaparHtml(t("Tu carrito esta vacio"))}</strong>
                <span>${escaparHtml(t("Agrega productos desde inicio o desde cualquier categoria."))}</span>
                <a href="../inicio.php" class="volver">${escaparHtml(t("Ver productos"))}</a>
            </li>
        `;
        if (acciones) acciones.hidden = true;
        return;
    }

    if (acciones) acciones.hidden = false;

    carrito.forEach((producto, index) => {
        const subtotal = producto.precio * producto.cantidad;
        const imagen = producto.imagen || "../images/logo.png";
        const nombreTraducido = t(producto.nombre);
        const li = document.createElement("li");
        li.className = "item-carrito";

        li.innerHTML = `
            <img class="cart-item-image" src="${escaparHtml(imagen)}" alt="${escaparHtml(nombreTraducido)}">

            <div class="producto-info">
                <span class="producto-nombre">${escaparHtml(nombreTraducido)}</span>
                <span class="producto-precio">${formatoPrecio(producto.precio)} ${escaparHtml(t("unidad"))}</span>
            </div>

            <div class="controles-cantidad" aria-label="Cantidad">
                <button class="btn-menos" type="button" data-index="${index}" aria-label="Restar">-</button>
                <span class="cantidad">${producto.cantidad}</span>
                <button class="btn-mas" type="button" data-index="${index}" aria-label="Sumar">+</button>
            </div>

            <div class="subtotal">
                <span>${formatoPrecio(subtotal)}</span>
            </div>

            <button class="borrar" type="button" data-index="${index}" aria-label="Eliminar">x</button>
        `;

        lista.appendChild(li);
    });

    activarControlesProductos();
}

function activarControlesProductos() {
    document.querySelectorAll(".btn-mas").forEach(btn => {
        btn.addEventListener("click", () => {
            const i = Number(btn.dataset.index);
            carrito[i].cantidad = Math.min(MAX_QTY, carrito[i].cantidad + 1);
            guardarCarrito();
            mostrarCarrito();
        });
    });

    document.querySelectorAll(".btn-menos").forEach(btn => {
        btn.addEventListener("click", () => {
            const i = Number(btn.dataset.index);
            carrito[i].cantidad--;
            if (carrito[i].cantidad <= 0) carrito.splice(i, 1);
            guardarCarrito();
            mostrarCarrito();
        });
    });

    document.querySelectorAll(".borrar").forEach(btn => {
        btn.addEventListener("click", () => {
            const i = Number(btn.dataset.index);
            carrito.splice(i, 1);
            guardarCarrito();
            mostrarCarrito();
        });
    });
}

function activarVaciar() {
    const btnVaciar = document.getElementById("vaciar-carrito");
    if (!btnVaciar) return;

    btnVaciar.addEventListener("click", () => {
        if (!carrito.length) return;
        if (!confirm(t("Seguro que quieres vaciar el carrito?"))) return;

        carrito = [];
        guardarCarrito();
        mostrarCarrito();
    });
}

function activarCompra() {
    const btnComprar = document.getElementById("btn-comprar");
    if (!btnComprar) return;

    btnComprar.addEventListener("click", async (e) => {
        e.preventDefault();

        if (carrito.length === 0) {
            alert(t("El carrito esta vacio."));
            return;
        }

        if (!confirm(t("Confirmas la compra?"))) return;

        btnComprar.disabled = true;
        btnComprar.textContent = t("Procesando...");

        try {
            const payload = carrito.map(({ id_producto, cantidad }) => ({ id_producto, cantidad }));
            const response = await fetch("procesar_compra.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-Token": window.animaliaCsrfToken || ""
                },
                body: JSON.stringify({ carrito: payload })
            });

            const data = await response.json();

            if (!data.success) {
                alert(data.mensaje || "No se pudo procesar la compra.");
                return;
            }

            alert(`Compra realizada con exito.\nID de venta: ${data.id_venta}\nTotal: ${formatoPrecio(data.total)}`);

            carrito = [];
            guardarCarrito();
            mostrarCarrito();
        } catch (error) {
            alert("Error de conexion con el servidor.");
            console.error(error);
        } finally {
            btnComprar.disabled = false;
            btnComprar.textContent = t("Comprar");
        }
    });
}

document.addEventListener("DOMContentLoaded", () => {
    mostrarCarrito();
    activarVaciar();
    activarCompra();
});

window.addEventListener("animalia:i18n-ready", mostrarCarrito);
