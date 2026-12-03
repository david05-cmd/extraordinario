<?php
/**
 * conexion.ejemplo.php
 * --------------------
 * Copia este archivo como conexion.php y escribe tus datos reales.
 * conexion.php está en .gitignore: NUNCA debe subirse a GitHub.
 */

// --- Datos de tu servidor MySQL (en DomCloud te los da el panel) ---
define('DB_HOST', 'localhost');
define('DB_PUERTO', 3306);
define('DB_USUARIO', 'root');
define('DB_PASSWORD', '');
define('DB_NOMBRE', 'ferreteria_roble');

// Que mysqli lance excepciones en lugar de devolver false en silencio.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conexion = new mysqli(DB_HOST, DB_USUARIO, DB_PASSWORD, DB_NOMBRE, DB_PUERTO);
    $conexion->set_charset('utf8mb4');
} catch (mysqli_sql_exception $error) {
    http_response_code(500);
    // En producción no muestres detalles internos al visitante.
    exit('No se pudo conectar con la base de datos. Revisa tu archivo conexion.php.');
}
