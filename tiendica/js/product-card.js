/**
 * product-card.js — Interacciones para tarjetas de productos
 * - Wishlist toggle con localStorage
 * - Add to cart integrado con el sistema actual
 * - Animaciones suaves
 */

class ProductCard {
  constructor(element) {
    this.card = element;
    this.wishlistBtn = element.querySelector('.product-card-wishlist-btn');
    this.addToCartBtn = element.querySelector('.product-card-add-to-cart');
    
    // Datos del producto desde data-attributes
    this.productId = parseInt(element.dataset.productId);
    this.productName = element.dataset.productName;
    this.productPrice = parseFloat(element.dataset.productPrice);
    this.productImage = element.querySelector('.product-card-image')?.src || element.dataset.productImage;
    this.wishlistAction = element.dataset.wishlistAction || '';

    this.isWishlisted = this.checkWishlisted();
    this.initWishlist();
    this.initAddToCart();
  }

  /**
   * Verifica si el producto está en wishlist (localStorage)
   */
  checkWishlisted() {
    const wishlisted = JSON.parse(localStorage.getItem('wishlisted') || '[]');
    return wishlisted.includes(this.productId);
  }

  /**
   * Inicializa el botón de wishlist
   */
  initWishlist() {
    if (!this.wishlistBtn) return;

    if (this.isWishlisted) {
      this.wishlistBtn.classList.add('wishlisted');
    }

    this.wishlistBtn.addEventListener('click', (e) => {
      e.preventDefault();
      this.toggleWishlist();
    });
  }

  /**
   * Toggle wishlist: añade/quita del localStorage y actualiza UI
   */
  toggleWishlist() {
    const wishlisted = JSON.parse(localStorage.getItem('wishlisted') || '[]');
    const index = wishlisted.indexOf(this.productId);

    if (index > -1) {
      // Remover
      wishlisted.splice(index, 1);
      this.wishlistBtn.classList.remove('wishlisted');
      this.isWishlisted = false;
    } else {
      // Añadir
      wishlisted.push(this.productId);
      this.wishlistBtn.classList.add('wishlisted');
      this.isWishlisted = true;
    }

    localStorage.setItem('wishlisted', JSON.stringify(wishlisted));

    if (this.isWishlisted) {
      this.syncWishlistWithServer();
    }

    // Animación del corazón
    this.playWishlistAnimation();
  }

  /**
   * Guarda el deseo tambien en la lista PHP de la aplicacion.
   */
  async syncWishlistWithServer() {
    if (!this.wishlistAction || !this.productImage || !this.productName) return;

    const formData = new FormData();
    formData.append('accion', 'anadir_deseo');
    formData.append('producto_imagen', this.productImage);
    formData.append('producto_nombre', this.productName);
    formData.append('csrf_token', window.animaliaCsrfToken || '');

    try {
      await fetch(this.wishlistAction, {
        method: 'POST',
        body: formData,
        credentials: 'same-origin'
      });
      this.updateWishlistCounter();
    } catch (error) {
      console.error('No se pudo guardar el deseo', error);
    }
  }

  updateWishlistCounter() {
    const counter = document.querySelector('.mini-deseos .contador');
    if (!counter) return;

    const value = Number(counter.textContent.trim());
    if (!Number.isNaN(value)) {
      counter.textContent = String(value + 1);
    }
  }

  /**
   * Animación del corazón
   */
  playWishlistAnimation() {
    if (!this.wishlistBtn) return;

    const icon = this.wishlistBtn.querySelector('.product-card-wishlist-icon');
    if (!icon) return;

    icon.style.animation = 'none';
    // Trigger reflow para reiniciar la animación
    void icon.offsetWidth;
    icon.style.animation = 'heartPulse 0.6s cubic-bezier(0.34, 1.56, 0.64, 1)';

    setTimeout(() => {
      icon.style.animation = '';
    }, 600);
  }

  /**
   * Inicializa el botón "Agregar al carrito"
   */
  initAddToCart() {
    if (!this.addToCartBtn) return;

    this.addToCartBtn.addEventListener('click', (e) => {
      e.preventDefault();
      this.addToCart();
    });
  }

  /**
   * Añade el producto al carrito (integrado con localStorage)
   */
  addToCart() {
    let carrito = JSON.parse(localStorage.getItem('carrito')) || [];
    
    // Validar datos
    if (!this.productId || !this.productName || isNaN(this.productPrice)) {
      console.error('Error: datos del producto inválidos');
      return;
    }

    // Buscar si el producto ya está en el carrito
    const productoExistente = carrito.find(p => p.id_producto === this.productId);
    
    if (productoExistente) {
      productoExistente.cantidad = Math.min(99, Number(productoExistente.cantidad || 1) + 1);
    } else {
      carrito.push({
        id_producto: this.productId,
        nombre: this.productName,
        precio: this.productPrice,
        cantidad: 1,
        imagen: this.productImage
      });
    }

    localStorage.setItem('carrito', JSON.stringify(carrito));

    // Feedback visual
    this.showAddToCartFeedback();
  }

  /**
   * Muestra feedback visual al agregar al carrito
   */
  showAddToCartFeedback() {
    const originalHTML = this.addToCartBtn.innerHTML;
    const originalBg = this.addToCartBtn.style.background;
    const translate = typeof window.animaliaT === 'function' ? window.animaliaT : (key) => key;

    // Cambiar a estado "Agregado"
    this.addToCartBtn.innerHTML = translate('Agregado');
    this.addToCartBtn.style.background = '#22c55e';
    this.addToCartBtn.disabled = true;

    // Volver al estado original después de 2 segundos
    setTimeout(() => {
      this.addToCartBtn.innerHTML = originalHTML;
      this.addToCartBtn.style.background = originalBg;
      this.addToCartBtn.disabled = false;
    }, 2000);
  }
}

window.ProductCard = ProductCard;

/**
 * Inicializa todas las tarjetas en la página
 */
document.addEventListener('DOMContentLoaded', () => {
  const productCards = document.querySelectorAll('.product-card');
  productCards.forEach((card) => {
    new ProductCard(card);
  });

  // Inyectar keyframes para animaciones
  injectKeyframes();
});

/**
 * Inyecta keyframes dinámicamente para las animaciones CSS
 */
function injectKeyframes() {
  const style = document.createElement('style');
  style.textContent = `
    @keyframes heartPulse {
      0% { transform: scale(1); }
      25% { transform: scale(1.3); }
      50% { transform: scale(1.1); }
      75% { transform: scale(1.25); }
      100% { transform: scale(1); }
    }
  `;
  document.head.appendChild(style);
}
