<?php
/**
 * funciones.php
 * -------------
 * Arranca la sesión, conecta a la base de datos y define utilidades
 * que se usan en todas las páginas.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

require_once __DIR__ . '/../conexion.php';

/**
 * Escapa texto para imprimirlo dentro de HTML.
 * SIEMPRE se usa al mostrar datos que vienen de la base o del usuario.
 */
function e($texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

/**
 * Escapa los comodines de LIKE (% y _) para que se busquen como texto.
 * MySQL usa la barra invertida como carácter de escape por defecto.
 */
function like_escapar(string $texto): string
{
    return addcslashes($texto, '%_\\');
}

/** Redirige y detiene el script (evita que se siga ejecutando código). */
function redirigir(string $ruta): void
{
    header('Location: ' . $ruta);
    exit;
}

/** Guarda un mensaje para mostrarlo en la siguiente página. */
function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

/** Devuelve y borra los mensajes pendientes. */
function flashes(): array
{
    $pendientes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $pendientes;
}

/** Token anti-CSRF de la sesión actual. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Campo oculto listo para pegar dentro de un <form method="post">. */
function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Corta la petición si el token no coincide con el de la sesión. */
function csrf_verificar(): void
{
    $enviado = $_POST['csrf'] ?? '';
    if (!is_string($enviado) || !hash_equals($_SESSION['csrf'] ?? '', $enviado)) {
        http_response_code(419);
        exit('La sesión expiró o el formulario no es válido. Recarga la página e inténtalo de nuevo.');
    }
}

/** Id del usuario autenticado (0 si no hay sesión). */
function usuario_id(): int
{
    return (int) ($_SESSION['usuario_id'] ?? 0);
}

function es_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Formatea un número como precio en pesos mexicanos. */
function dinero($cantidad): string
{
    return '$' . number_format((float) $cantidad, 2, '.', ',');
}

/** Fecha corta y legible: 03 dic 2026, 14:05 */
function fecha_corta(?string $fecha): string
{
    if (!$fecha) {
        return '—';
    }
    $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    $marca = strtotime($fecha);
    return date('d', $marca) . ' ' . $meses[(int) date('n', $marca) - 1] . ' ' . date('Y, H:i', $marca);
}

/** Devuelve la categoría si pertenece al usuario; si no, null. */
function categoria_del_usuario(mysqli $conexion, int $categoriaId, int $usuarioId): ?array
{
    $sql = 'SELECT id, nombre FROM categorias WHERE id = ? AND usuario_id = ?';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('ii', $categoriaId, $usuarioId);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    return $fila ?: null;
}
