<?php
/**
 * api.php
 * -------
 * API JSON privada. Sin sesión responde 401.
 *
 * Ejemplos:
 *   api.php?accion=productos&q=martillo&categoria=1&estado=ok
 *   api.php?accion=alertas
 *   api.php?accion=resumen
 */

require_once __DIR__ . '/partes/funciones.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// Sin sesión no hay datos.
if (usuario_id() === 0) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'No autorizado. Inicia sesión.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$uid = usuario_id();
$accion = $_GET['accion'] ?? 'productos';

/**
 * Devuelve una respuesta JSON y termina el script.
 */
function responder(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    switch ($accion) {
        case 'productos':
            $q = trim($_GET['q'] ?? '');
            $categoriaId = (int) ($_GET['categoria'] ?? 0);
            $estado = $_GET['estado'] ?? '';
            if (!in_array($estado, ['bajo', 'agotado', 'ok'], true)) {
                $estado = '';
            }
            if (mb_strlen($q) > 80) {
                responder(['ok' => false, 'error' => 'La búsqueda es demasiado larga.'], 400);
            }

            $condiciones = ['p.usuario_id = ?', 'p.activo = 1'];
            $tipos = 'i';
            $valores = [$uid];

            if ($q !== '') {
                $condiciones[] = '(p.nombre LIKE ? OR p.sku LIKE ? OR p.descripcion LIKE ?)';
                $like = '%' . like_escapar($q) . '%';
                $tipos .= 'sss';
                $valores[] = $like;
                $valores[] = $like;
                $valores[] = $like;
            }
            if ($categoriaId > 0) {
                $condiciones[] = 'p.categoria_id = ?';
                $tipos .= 'i';
                $valores[] = $categoriaId;
            }
            if ($estado === 'bajo') {
                $condiciones[] = 'p.stock > 0 AND p.stock <= p.stock_minimo';
            } elseif ($estado === 'agotado') {
                $condiciones[] = 'p.stock = 0';
            } elseif ($estado === 'ok') {
                $condiciones[] = 'p.stock > p.stock_minimo';
            }

            $sql = 'SELECT p.id, p.sku, p.nombre, p.precio, p.stock, p.stock_minimo, c.nombre AS categoria
                      FROM productos p
                      JOIN categorias c ON c.id = p.categoria_id
                     WHERE ' . implode(' AND ', $condiciones) . '
                     ORDER BY p.nombre ASC
                     LIMIT 100';

            $stmt = $conexion->prepare($sql);
            $stmt->bind_param($tipos, ...$valores);
            $stmt->execute();
            $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            $productos = [];
            foreach ($filas as $fila) {
                $stock = (int) $fila['stock'];
                $minimo = (int) $fila['stock_minimo'];
                if ($stock === 0) {
                    $estadoFila = 'agotado';
                } elseif ($stock <= $minimo) {
                    $estadoFila = 'bajo';
                } else {
                    $estadoFila = 'ok';
                }

                $productos[] = [
                    'id' => (int) $fila['id'],
                    'sku' => $fila['sku'],
                    'nombre' => $fila['nombre'],
                    'categoria' => $fila['categoria'],
                    'precio' => (float) $fila['precio'],
                    'stock' => $stock,
                    'stock_minimo' => $minimo,
                    'estado' => $estadoFila,
                ];
            }

            $stmt = $conexion->prepare('SELECT COUNT(*) AS total FROM productos WHERE usuario_id = ? AND activo = 1');
            $stmt->bind_param('i', $uid);
            $stmt->execute();
            $totalProductos = (int) $stmt->get_result()->fetch_assoc()['total'];

            responder([
                'ok' => true,
                'accion' => 'productos',
                'items' => $productos,
                'meta' => [
                    'total' => count($productos),
                    'totalProductos' => $totalProductos,
                    'filtros' => ['q' => $q, 'categoria' => $categoriaId, 'estado' => $estado],
                ],
            ]);
            break;

        case 'alertas':
            $stmt = $conexion->prepare(
                'SELECT p.id, p.nombre, p.stock, p.stock_minimo, c.nombre AS categoria
                   FROM productos p
                   JOIN categorias c ON c.id = p.categoria_id
                  WHERE p.usuario_id = ? AND p.activo = 1 AND p.stock <= p.stock_minimo
                  ORDER BY p.stock ASC, p.nombre ASC
                  LIMIT 20'
            );
            $stmt->bind_param('i', $uid);
            $stmt->execute();
            $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            responder([
                'ok' => true,
                'accion' => 'alertas',
                'items' => array_map(static function (array $fila): array {
                    return [
                        'id' => (int) $fila['id'],
                        'nombre' => $fila['nombre'],
                        'categoria' => $fila['categoria'],
                        'stock' => (int) $fila['stock'],
                        'stock_minimo' => (int) $fila['stock_minimo'],
                    ];
                }, $items),
                'meta' => ['total' => count($items)],
            ]);
            break;

        case 'resumen':
            $stmt = $conexion->prepare(
                'SELECT COUNT(*) AS productos,
                        COALESCE(SUM(stock), 0) AS unidades,
                        COALESCE(SUM(stock * precio), 0) AS valor
                   FROM productos WHERE usuario_id = ? AND activo = 1'
            );
            $stmt->bind_param('i', $uid);
            $stmt->execute();
            $totales = $stmt->get_result()->fetch_assoc();

            $stmt = $conexion->prepare(
                'SELECT c.nombre,
                        COUNT(p.id) AS productos,
                        COALESCE(SUM(p.stock), 0) AS unidades,
                        COALESCE(SUM(p.stock * p.precio), 0) AS valor
                   FROM categorias c
                   LEFT JOIN productos p ON p.categoria_id = c.id AND p.activo = 1
                  WHERE c.usuario_id = ?
                  GROUP BY c.id, c.nombre
                  ORDER BY valor DESC, c.nombre ASC'
            );
            $stmt->bind_param('i', $uid);
            $stmt->execute();
            $categorias = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

            responder([
                'ok' => true,
                'accion' => 'resumen',
                'totales' => [
                    'productos' => (int) $totales['productos'],
                    'unidades' => (int) $totales['unidades'],
                    'valor' => (float) $totales['valor'],
                ],
                'porCategoria' => array_map(static function (array $fila): array {
                    return [
                        'nombre' => $fila['nombre'],
                        'productos' => (int) $fila['productos'],
                        'unidades' => (int) $fila['unidades'],
                        'valor' => (float) $fila['valor'],
                    ];
                }, $categorias),
            ]);
            break;

        default:
            responder(['ok' => false, 'error' => 'Acción no válida.'], 400);
    }
} catch (Throwable $error) {
    responder(['ok' => false, 'error' => 'Ocurrió un error al consultar los datos.'], 500);
}
