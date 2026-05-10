/**
 * carrusel-mejorado.js — Carrusel horizontal funcional
 * - Scroll suave
 * - Botones de navegación anterior/siguiente
 * - Indicadores (dots)
 * - Keyboard support (flechas)
 * - Scroll snapping
 */

class CarruselMejorado {
  constructor(element) {
    this.carrusel = element;
    this.track = element.querySelector('.carousel-track-mejorado');
    this.btnPrev = element.querySelector('.carousel-nav-prev');
    this.btnNext = element.querySelector('.carousel-nav-next');
    this.items = element.querySelectorAll('.carousel-item');
    this.indicators = element.querySelectorAll('.carousel-indicator');

    this.currentIndex = 0;
    this.itemWidth = 0;
    this.gap = 0;

    this.init();
  }

  init() {
    if (!this.track || this.items.length === 0) return;

    // Calcular dimensiones
    this.calculateDimensions();

    // Event listeners
    if (this.btnPrev) this.btnPrev.addEventListener('click', () => this.prev());
    if (this.btnNext) this.btnNext.addEventListener('click', () => this.next());
    
    this.track.addEventListener('scroll', () => this.updateFromScroll(), { passive: true });
    this.indicators.forEach((indicator, index) => {
      indicator.addEventListener('click', () => this.goToSlide(index));
    });

    // Keyboard support
    document.addEventListener('keydown', (e) => this.handleKeyboard(e));

    // Recalcular en resize
    window.addEventListener('resize', () => {
      this.calculateDimensions();
    });

    // Inicializar indicadores
    this.updateIndicators();
  }

  calculateDimensions() {
    if (this.items.length === 0) return;

    // Obtener ancho del primer item
    this.itemWidth = this.items[0].offsetWidth;

    // Obtener gap del track
    const styles = window.getComputedStyle(this.track);
    this.gap = parseFloat(styles.gap) || 0;
  }

  /**
   * Navegar a la siguiente tarjeta
   */
  next() {
    if (this.currentIndex < this.items.length - 1) {
      this.goToSlide(this.currentIndex + 1);
    }
  }

  /**
   * Navegar a la tarjeta anterior
   */
  prev() {
    if (this.currentIndex > 0) {
      this.goToSlide(this.currentIndex - 1);
    }
  }

  /**
   * Ir a una diapositiva específica
   */
  goToSlide(index) {
    if (index < 0 || index >= this.items.length) return;

    this.currentIndex = index;
    const scrollPosition = index * (this.itemWidth + this.gap);

    this.track.scrollTo({
      left: scrollPosition,
      behavior: 'smooth'
    });

    this.updateIndicators();
  }

  /**
   * Actualizar estado de botones e indicadores
   */
  updateIndicators() {
    // Actualizar botones
    if (this.btnPrev) {
      this.btnPrev.disabled = this.currentIndex === 0;
    }
    if (this.btnNext) {
      this.btnNext.disabled = this.currentIndex >= this.items.length - 1;
    }

    // Actualizar dots
    this.indicators.forEach((indicator, index) => {
      indicator.classList.toggle('active', index === this.currentIndex);
    });
  }

  /**
   * Sincroniza el indice cuando el usuario arrastra el carrusel.
   */
  updateFromScroll() {
    const itemSize = this.itemWidth + this.gap;
    if (!itemSize) return;

    const nextIndex = Math.round(this.track.scrollLeft / itemSize);
    this.currentIndex = Math.max(0, Math.min(nextIndex, this.items.length - 1));
    this.updateIndicators();
  }

  /**
   * Soporte para navegación con teclado
   */
  handleKeyboard(e) {
    // Solo si el carrusel está en el viewport
    const rect = this.carrusel.getBoundingClientRect();
    const isVisible = rect.top < window.innerHeight && rect.bottom > 0;

    if (!isVisible) return;

    if (e.key === 'ArrowLeft') {
      e.preventDefault();
      this.prev();
    } else if (e.key === 'ArrowRight') {
      e.preventDefault();
      this.next();
    }
  }
}

/**
 * Inicializar todos los carruseles en la página
 */
document.addEventListener('DOMContentLoaded', () => {
  const carruseles = document.querySelectorAll('.carousel-mejorado');
  carruseles.forEach((carrusel) => {
    new CarruselMejorado(carrusel);
  });
});
