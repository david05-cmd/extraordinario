<?php
/**
 * resumen.php
 * -----------
 * Reportes con GROUP BY, COUNT y SUM. Todo filtrado por el usuario de la sesión.
 */

require_once __DIR__ . '/partes/funciones.php';
require_once __DIR__ . '/partes/auth.php';

$uid = usuario_id();

// ---------- Totales generales ----------
$stmt = $conexion->prepare(
    'SELECT COUNT(*) AS productos,
            COALESCE(SUM(stock), 0) AS unidades,
            COALESCE(SUM(stock * precio), 0) AS valor,
            COALESCE(AVG(precio), 0) AS precio_promedio
       FROM productos
      WHERE usuario_id = ? AND activo = 1'
);
$stmt->bind_param('i', $uid);
$stmt->execute();
$totales = $stmt->get_result()->fetch_assoc();

// ---------- Resumen por categoría (LEFT JOIN para incluir categorías vacías) ----------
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
$porCategoria = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// ---------- Movimientos de los últimos 30 días ----------
$stmt = $conexion->prepare(
    "SELECT tipo,
            COUNT(*) AS movimientos,
            COALESCE(SUM(cantidad), 0) AS unidades
       FROM movimientos
      WHERE usuario_id = ? AND fecha >= NOW() - INTERVAL 30 DAY
      GROUP BY tipo"
);
$stmt->bind_param('i', $uid);
$stmt->execute();
$movimientos30 = ['entrada' => ['movimientos' => 0, 'unidades' => 0], 'salida' => ['movimientos' => 0, 'unidades' => 0]];
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $fila) {
    $movimientos30[$fila['tipo']] = $fila;
}

// ---------- Productos con más salidas (últimos 90 días) ----------
$stmt = $conexion->prepare(
    "SELECT p.nombre, SUM(m.cantidad) AS total
       FROM movimientos m
       JOIN productos p ON p.id = m.producto_id
      WHERE m.usuario_id = ? AND m.tipo = 'salida' AND m.fecha >= NOW() - INTERVAL 90 DAY
      GROUP BY p.id, p.nombre
      ORDER BY total DESC, p.nombre ASC
      LIMIT 5"
);
$stmt->bind_param('i', $uid);
$stmt->execute();
$masVendidos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// ---------- Estado del stock ----------
$stmt = $conexion->prepare(
    "SELECT
        COALESCE(SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END), 0) AS agotados,
        COALESCE(SUM(CASE WHEN stock > 0 AND stock <= stock_minimo THEN 1 ELSE 0 END), 0) AS bajos,
        COALESCE(SUM(CASE WHEN stock > stock_minimo THEN 1 ELSE 0 END), 0) AS sanos
       FROM productos WHERE usuario_id = ? AND activo = 1"
);
$stmt->bind_param('i', $uid);
$stmt->execute();
$estadoStock = $stmt->get_result()->fetch_assoc();

$maxValorCategoria = 0.0;
foreach ($porCategoria as $categoria) {
    $maxValorCategoria = max($maxValorCategoria, (float) $categoria['valor']);
}

$titulo = 'Resumen';
$activo = 'resumen';
require __DIR__ . '/partes/header.php';
?>

<section class="encabezado-pagina">
    <div>
        <p class="etiqueta">Reportes</p>
        <h1>Resumen del inventario</h1>
        <p class="texto-suave">Valor por categoría, movimientos recientes y productos más solicitados.</p>
    </div>
</section>

<section class="metricas metricas--cinco">
    <article class="metrica">
        <p class="metrica__rotulo">Productos</p>
        <p class="metrica__valor"><?= number_format((int) $totales['productos']) ?></p>
    </article>
    <article class="metrica">
        <p class="metrica__rotulo">Unidades</p>
        <p class="metrica__valor"><?= number_format((int) $totales['unidades']) ?></p>
    </article>
    <article class="metrica">
        <p class="metrica__rotulo">Valor total</p>
        <p class="metrica__valor metrica__valor--acento"><?= dinero($totales['valor']) ?></p>
    </article>
    <article class="metrica">
        <p class="metrica__rotulo">Precio promedio</p>
        <p class="metrica__valor"><?= dinero($totales['precio_promedio']) ?></p>
    </article>
    <article class="metrica <?= (int) $estadoStock['bajos'] + (int) $estadoStock['agotados'] > 0 ? 'metrica--alerta' : '' ?>">
        <p class="metrica__rotulo">Requieren atención</p>
        <p class="metrica__valor"><?= (int) $estadoStock['bajos'] + (int) $estadoStock['agotados'] ?></p>
        <p class="metrica__nota"><?= (int) $estadoStock['agotados'] ?> <?= (int) $estadoStock['agotados'] === 1 ? 'agotado' : 'agotados' ?></p>
    </article>
</section>

<section class="rejilla-dos">
    <article class="tarjeta">
        <div class="tarjeta__cabecera">
            <h2>Valor por categoría</h2>
            <span class="texto-suave texto-chico">Precio × existencias</span>
        </div>

        <?php if (!$porCategoria): ?>
            <p class="texto-suave">Todavía no tienes categorías.</p>
        <?php else: ?>
            <ul class="barras">
                <?php foreach ($porCategoria as $categoria): ?>
                    <?php
                    $valor = (float) $categoria['valor'];
                    $ancho = $maxValorCategoria > 0 ? ($valor / $maxValorCategoria) * 100 : 0;
                    ?>
                    <li>
                        <div class="barras__fila">
                            <span class="barras__nombre"><?= e($categoria['nombre']) ?></span>
                            <span class="barras__valor"><?= dinero($valor) ?></span>
                        </div>
                        <div class="barras__pista" role="img"
                             aria-label="<?= e($categoria['nombre']) ?>: <?= dinero($valor) ?>">
                            <span class="barras__relleno" style="width: <?= number_format($ancho, 1, '.', '') ?>%"></span>
                        </div>
                        <p class="texto-suave texto-chico">
                            <?= (int) $categoria['productos'] ?> producto<?= (int) $categoria['productos'] === 1 ? '' : 's' ?> ·
                            <?= number_format((int) $categoria['unidades']) ?> unidades
                        </p>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </article>

    <div class="pila">
        <article class="tarjeta">
            <div class="tarjeta__cabecera">
                <h2>Últimos 30 días</h2>
            </div>
            <div class="rejilla-dos rejilla-dos--compacta">
                <div class="mini-metrica mini-metrica--exito">
                    <p class="mini-metrica__rotulo">Entradas</p>
                    <p class="mini-metrica__valor"><?= number_format((int) $movimientos30['entrada']['unidades']) ?></p>
                    <p class="texto-chico"><?= (int) $movimientos30['entrada']['movimientos'] ?> movimientos</p>
                </div>
                <div class="mini-metrica">
                    <p class="mini-metrica__rotulo">Salidas</p>
                    <p class="mini-metrica__valor"><?= number_format((int) $movimientos30['salida']['unidades']) ?></p>
                    <p class="texto-chico"><?= (int) $movimientos30['salida']['movimientos'] ?> movimientos</p>
                </div>
            </div>
        </article>

        <article class="tarjeta">
            <div class="tarjeta__cabecera">
                <h2>Más salidas (90 días)</h2>
            </div>
            <?php if (!$masVendidos): ?>
                <p class="texto-suave">Aún no hay salidas registradas en este periodo.</p>
            <?php else: ?>
                <ol class="ranking">
                    <?php foreach ($masVendidos as $indice => $producto): ?>
                        <li>
                            <span class="ranking__numero"><?= $indice + 1 ?></span>
                            <span class="ranking__nombre"><?= e($producto['nombre']) ?></span>
                            <span class="ranking__valor"><?= (int) $producto['total'] ?> u.</span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </article>
    </div>
</section>

<section class="tarjeta">
    <div class="tarjeta__cabecera">
        <h2>Salud del stock</h2>
        <a class="enlace-sutil" href="productos.php?estado=bajo">Ver productos por resurtir</a>
    </div>
    <div class="rejilla-tres">
        <div class="mini-metrica mini-metrica--exito">
            <p class="mini-metrica__rotulo">Con stock suficiente</p>
            <p class="mini-metrica__valor"><?= number_format((int) $estadoStock['sanos']) ?></p>
        </div>
        <div class="mini-metrica mini-metrica--alerta">
            <p class="mini-metrica__rotulo">Por resurtir</p>
            <p class="mini-metrica__valor"><?= number_format((int) $estadoStock['bajos']) ?></p>
        </div>
        <div class="mini-metrica mini-metrica--peligro">
            <p class="mini-metrica__rotulo">Agotados</p>
            <p class="mini-metrica__valor"><?= number_format((int) $estadoStock['agotados']) ?></p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/partes/footer.php'; ?>
