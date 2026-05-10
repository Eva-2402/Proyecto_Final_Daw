# config_proyect

Configuracion y endpoints compartidos.

- `config.php`: sesion, helpers globales, CSRF, tema, perfil y footer comun.
- `db.php`: conexion PDO a MySQL con variables de entorno y fallback local.
- `auth.php`: helpers de login y autorizacion de administradores.
- `valoracion.php`: endpoint JSON para guardar valoraciones de productos con CSRF.
- `migracion_perfil.sql`: cambios de base de datos para perfil de usuario.
