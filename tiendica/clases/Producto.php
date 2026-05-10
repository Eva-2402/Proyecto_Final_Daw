<?php
// Clase abstracta base para todos los productos
abstract class Producto {

    // Propiedades tipadas y con visibilidad protected en lugar de public.
    // Public permite modificar los atributos desde fuera sin control.
    // Los getters dan acceso de lectura controlado.
    protected int    $id_producto;
    protected string $nombre;
    protected float  $precio;
    protected string $imagen;
    protected TipoProducto $tipo;

    public function __construct(
        int $id_producto,
        string $nombre,
        float $precio,
        string $imagen,
        TipoProducto $tipo
    ) {
        $this->id_producto = $id_producto;
        $this->nombre      = $nombre;
        $this->precio      = $precio;
        $this->imagen      = $imagen;
        $this->tipo        = $tipo;
    }

    // Getters
    public function getId(): int          { return $this->id_producto; }
    public function getNombre(): string   { return $this->nombre; }
    public function getPrecio(): float    { return $this->precio; }
    public function getImagen(): string   { return $this->imagen; }
    public function getTipo(): TipoProducto { return $this->tipo; }
    public function getPrecioFormateado(): string {
        return number_format($this->precio, 2, ',', '.') . ' €';
    }

    public function mostrarInfo(): string {
        return '<strong>' . htmlspecialchars($this->nombre, ENT_QUOTES, 'UTF-8') . '</strong>'
            . ' (' . htmlspecialchars($this->tipo->nombre_tipo, ENT_QUOTES, 'UTF-8') . ')'
            . ' - ' . $this->getPrecioFormateado();
    }

    public function __toString(): string {
        return $this->mostrarInfo();
    }

    // Método privado getDb() centraliza el acceso y usa require_once

    private function getDb(): PDO {
        global $pdo;
        if (!isset($pdo)) {
            require_once __DIR__ . '/../config_proyect/db.php';
        }
        return $pdo;
    }

    public function getMediaValoracion(): float {
        $pdo  = $this->getDb();
        $stmt = $pdo->prepare(
            "SELECT AVG(valor) FROM valoraciones WHERE id_producto = ?"
        );
        $stmt->execute([$this->id_producto]);
        return (float)($stmt->fetchColumn() ?: 0);
    }

    public function getTotalValoraciones(): int {
        $pdo  = $this->getDb();
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM valoraciones WHERE id_producto = ?"
        );
        $stmt->execute([$this->id_producto]);
        return (int)$stmt->fetchColumn();
    }
}
