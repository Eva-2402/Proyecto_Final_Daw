(function () {
  const rootElement = document.getElementById("reactSearchRoot");
  if (!rootElement || !window.React || !window.ReactDOM) return;

  const h = window.React.createElement;
  const products = Array.isArray(window.animaliaSearchProducts) ? window.animaliaSearchProducts : [];
  const config = window.animaliaSearchConfig || {};
  const categories = ["Camas", "Comederos", "Higiene", "Juguetes", "Accesorios"];

  function t(key) {
    return typeof window.animaliaT === "function" ? window.animaliaT(key) : key;
  }

  function formatPrice(value) {
    return new Intl.NumberFormat("es-ES", {
      style: "currency",
      currency: "EUR"
    }).format(Number(value) || 0);
  }

  function readJson(key, fallback) {
    try {
      const value = JSON.parse(localStorage.getItem(key) || JSON.stringify(fallback));
      return Array.isArray(value) ? value : fallback;
    } catch {
      return fallback;
    }
  }

  function writeCart(cart) {
    localStorage.setItem("carrito", JSON.stringify(cart));
  }

  function svg(name, className) {
    const icons = {
      search: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.35-4.35"></path></svg>',
      heart: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>',
      star: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>',
      cart: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>',
      check: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"></path></svg>'
    };
    return h("span", {
      className: "svg-icon",
      dangerouslySetInnerHTML: {
        __html: (icons[name] || "").replace("<svg", '<svg class="' + className + '"')
      }
    });
  }

  function useTranslatedTick() {
    const React = window.React;
    const state = React.useState(0);
    React.useEffect(() => {
      const rerender = () => state[1]((value) => value + 1);
      window.addEventListener("animalia:i18n-ready", rerender);
      return () => window.removeEventListener("animalia:i18n-ready", rerender);
    }, []);
    return state[0];
  }

  function ProductCard({ product }) {
    const React = window.React;
    const [wished, setWished] = React.useState(() => readJson("wishlisted", []).includes(product.id));
    const [added, setAdded] = React.useState(false);
    const [rating, setRating] = React.useState(Number(product.rating) || 0);
    const [totalVotos, setTotalVotos] = React.useState(Number(product.totalVotos) || 0);

    async function toggleWishlist() {
      const stored = readJson("wishlisted", []);
      const index = stored.indexOf(product.id);
      const nextWishlisted = index === -1;

      if (nextWishlisted) stored.push(product.id);
      else stored.splice(index, 1);

      localStorage.setItem("wishlisted", JSON.stringify(stored));
      setWished(nextWishlisted);
      if (!nextWishlisted) return;

      const formData = new FormData();
      formData.append("accion", "anadir_deseo");
      formData.append("producto_imagen", product.imagen);
      formData.append("producto_nombre", product.nombre);
      formData.append("csrf_token", window.animaliaCsrfToken || "");

      try {
        await fetch(config.wishlistAction || "compras/listaDeseos.php", {
          method: "POST",
          body: formData,
          credentials: "same-origin"
        });
      } catch (error) {
        console.error("No se pudo guardar el deseo", error);
      }
    }

    function addToCart() {
      const cart = readJson("carrito", []);
      const existing = cart.find((item) => Number(item.id_producto) === Number(product.id));

      if (existing) existing.cantidad = Math.min(99, Number(existing.cantidad || 1) + 1);
      else {
        cart.push({
          id_producto: product.id,
          nombre: product.nombre,
          precio: product.precio,
          cantidad: 1,
          imagen: product.imagen
        });
      }

      writeCart(cart);
      setAdded(true);
      window.setTimeout(() => setAdded(false), 1400);
    }

    async function rateProduct(value) {
      if (!config.usuarioActivo) {
        alert("Inicia sesion para valorar productos.");
        return;
      }

      const body = new FormData();
      body.append("id_producto", product.id);
      body.append("valor", value);
      body.append("csrf_token", window.animaliaCsrfToken || "");

      try {
        const response = await fetch(config.ratingAction || "config_proyect/valoracion.php", {
          method: "POST",
          body,
          credentials: "same-origin"
        });
        const data = await response.json();

        if (!response.ok || data.error) {
          alert(data.error || "No se pudo guardar la valoracion.");
          return;
        }

        setRating(Number(data.media || 0));
        setTotalVotos(Number(data.total || 0));
      } catch (error) {
        console.error(error);
        alert("Error de conexion al valorar el producto.");
      }
    }

    const rounded = Math.round(rating);

    return h("div", { className: "search-product-item" },
      h("div", { className: "product-card react-product-card", "data-product-id": product.id },
        h("div", { className: "product-card-image-container" },
          h("img", { className: "product-card-image", src: product.imagen, alt: product.nombre }),
          h("button", {
            className: "product-card-wishlist-btn" + (wished ? " wishlisted" : ""),
            type: "button",
            title: t("Agregar a lista de deseos"),
            "aria-label": t("Agregar a lista de deseos"),
            onClick: toggleWishlist
          }, svg("heart", "product-card-wishlist-icon"))
        ),
        h("div", { className: "product-card-content" },
          h("p", { className: "product-card-category" }, t(product.categoria)),
          h("h3", { className: "product-card-name" }, t(product.nombre)),
          h("div", { className: "product-card-rating-container" },
            h("div", { className: "product-card-stars" },
              [1, 2, 3, 4, 5].map((value) =>
                h("button", {
                  key: value,
                  className: "react-star-button",
                  type: "button",
                  "aria-label": value + " estrellas",
                  onClick: () => rateProduct(value)
                }, svg("star", "product-card-star" + (value <= rounded ? " filled" : "")))
              )
            ),
            h("span", { className: "product-card-rating-text" }, rating.toFixed(1)),
            h("span", { className: "product-card-rating-count" }, "(" + totalVotos + ")")
          ),
          h("div", { className: "product-card-price-container" },
            h("div", { className: "product-card-price-group" },
              h("span", { className: "product-card-current-price" }, formatPrice(product.precio))
            ),
            h("span", { className: "product-card-stock-badge" }, t("Disponible"))
          ),
          h("button", {
            className: "product-card-add-to-cart",
            type: "button",
            title: t("Agregar al carrito"),
            onClick: addToCart
          },
            svg(added ? "check" : "cart", "product-card-icon"),
            h("span", null, t(added ? "Agregado" : "Agregar"))
          )
        )
      )
    );
  }

  function SearchApp() {
    const React = window.React;
    const [query, setQuery] = React.useState("");
    const [category, setCategory] = React.useState("");
    useTranslatedTick();

    const fuse = React.useMemo(() => {
      if (!window.Fuse) return null;
      return new window.Fuse(products, {
        keys: ["nombre", "categoria"],
        threshold: 0.35,
        ignoreLocation: true
      });
    }, []);

    const isSearching = query.trim() !== "" || (!config.hideCategorySelect && category !== "");

    const results = React.useMemo(() => {
      const text = query.trim();
      const base = text && fuse
        ? fuse.search(text).map((result) => result.item)
        : products.filter((product) => String(product.nombre || "").toLowerCase().includes(text.toLowerCase()));

      return base.filter((product) => !category || product.categoria === category);
    }, [query, category, fuse]);

    React.useEffect(() => {
      const carousel = document.querySelector(".carousel-mejorado");
      if (carousel) carousel.style.display = isSearching ? "none" : "";
    }, [isSearching]);

    return h(React.Fragment, null,
      h("div", { className: "search-bar-container react-search-bar" },
        h("label", { className: "search-input-wrap", htmlFor: "reactSearchInput" },
          svg("search", ""),
          h("input", {
            id: "reactSearchInput",
            className: "search-bar",
            type: "search",
            placeholder: t(config.placeholder || "Buscar productos..."),
            value: query,
            onChange: (event) => setQuery(event.target.value)
          })
        ),
        config.hideCategorySelect ? null :
          h("select", {
            className: "search-category",
            "aria-label": t("Filtrar por categoria"),
            value: category,
            onChange: (event) => setCategory(event.target.value)
          },
            h("option", { value: "" }, t("Todas las categorias")),
            categories.map((item) => h("option", { key: item, value: item }, t(item)))
          )
      ),
      isSearching && results.length === 0
        ? h("div", { className: "search-no-results" }, t("No se encontraron productos."))
        : null,
      isSearching && results.length > 0
        ? h("div", { className: "search-results" }, results.map((product) =>
            h(ProductCard, { key: product.id, product })
          ))
        : null
    );
  }

  window.ReactDOM.createRoot(rootElement).render(h(SearchApp));
})();
