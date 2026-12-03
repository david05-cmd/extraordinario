<?php
/**
 * index.php
 * ---------
 * Panel principal: totales del inventario, alertas y últimos movimientos.
 */

require_once __DIR__ . '/partes/funciones.php';
require_once __DIR__ . '/partes/auth.php';

$uid = usuario_id();

// --- Totales del inventario (solo del usuario de la sesión) ---
$stmt = $conexion->prepare(
    'SELECT COUNT(*) AS productos,
            COALESCE(SUM(stock), 0) AS unidades,
            COALESCE(SUM(stock * precio), 0) AS valor,
            COALESCE(SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END), 0) AS agotados,
            COALESCE(SUM(CASE WHEN stock > 0 AND stock <= stock_minimo THEN 1 ELSE 0 END), 0) AS bajos
       FROM productos
      WHERE usuario_id = ? AND activo = 1'
);
$stmt->bind_param('i', $uid);
$stmt->execute();
$totales = $stmt->get_result()->fetch_assoc();

// --- Movimientos registrados hoy ---
$stmt = $conexion->prepare(
    'SELECT COUNT(*) AS hoy FROM movimientos WHERE usuario_id = ? AND DATE(fecha) = CURDATE()'
);
$stmt->bind_param('i', $uid);
$stmt->execute();
$movimientosHoy = (int) $stmt->get_result()->fetch_assoc()['hoy'];

// --- Productos que necesitan resurtido ---
$stmt = $conexion->prepare(
    'SELECT p.id, p.nombre, p.stock, p.stock_minimo, c.nombre AS categoria
       FROM productos p
       JOIN categorias c ON c.id = p.categoria_id
      WHERE p.usuario_id = ? AND p.activo = 1 AND p.stock <= p.stock_minimo
      ORDER BY p.stock ASC, p.nombre ASC
      LIMIT 6'
);
$stmt->bind_param('i', $uid);
$stmt->execute();
$porResurtir = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// --- Últimos movimientos ---
$stmt = $conexion->prepare(
    'SELECT m.tipo, m.cantidad, m.motivo, m.fecha, m.stock_resultante, p.nombre AS producto
       FROM movimientos m
       JOIN productos p ON p.id = m.producto_id
      WHERE m.usuario_id = ?
      ORDER BY m.fecha DESC, m.id DESC
      LIMIT 7'
);
$stmt->bind_param('i', $uid);
$stmt->execute();
$ultimos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$titulo = 'Panel';
$activo = 'inicio';
require __DIR__ . '/partes/header.php';
?>

<section class="encabezado-pagina">
    <div>
        <p class="etiqueta">Resumen general</p>
        <h1>Hola, <?= e($_SESSION['usuario_nombre'] ?? '') ?></h1>
        <p class="texto-suave">
            Así está tu inventario hoy:
            <?= number_format($movimientosHoy) ?> <?= $movimientosHoy === 1 ? 'movimiento registrado' : 'movimientos registrados' ?>.
        </p>
    </div>
    <div class="encabezado-pagina__acciones">
        <a class="boton boton--fantasma" href="productos.php">Ver productos</a>
        <a class="boton" href="movimientos.php">Registrar movimiento</a>
    </div>
</section>

<section class="metricas" aria-label="Indicadores del inventario">
    <article class="metrica">
        <p class="metrica__rotulo">Productos activos</p>
        <p class="metrica__valor"><?= number_format((int) $totales['productos']) ?></p>
        <p class="metrica__nota"><?= number_format((int) $totales['unidades']) ?> unidades en total</p>
    </article>
    <article class="metrica">
        <p class="metrica__rotulo">Valor del inventario</p>
        <p class="metrica__valor metrica__valor--acento"><?= dinero($totales['valor']) ?></p>
        <p class="metrica__nota">Precio de venta × existencias</p>
    </article>
    <article class="metrica <?= (int) $totales['bajos'] > 0 ? 'metrica--alerta' : '' ?>">
        <p class="metrica__rotulo">Por resurtir</p>
        <p class="metrica__valor"><?= number_format((int) $totales['bajos']) ?></p>
        <p class="metrica__nota">En o por debajo del mínimo</p>
    </article>
    <article class="metrica <?= (int) $totales['agotados'] > 0 ? 'metrica--peligro' : '' ?>">
        <p class="metrica__rotulo">Agotados</p>
        <p class="metrica__valor"><?= number_format((int) $totales['agotados']) ?></p>
        <p class="metrica__nota">Sin unidades disponibles</p>
    </article>
</section>

<?php if ((int) $totales['productos'] === 0): ?>
    <section class="tarjeta vacio">
        <h2>Tu inventario está vacío</h2>
        <p>Primero crea una categoría y después da de alta tu primer producto. En menos de dos minutos ya podrás registrar entradas y salidas.</p>
        <div class="vacio__acciones">
            <a class="boton" href="categorias.php">Crear categoría</a>
            <a class="boton boton--fantasma" href="producto_form.php">Alta de producto</a>
        </div>
    </section>
<?php endif; ?>

<section class="rejilla-dos">
    <article class="tarjeta">
        <div class="tarjeta__cabecera">
            <h2>Necesitan resurtido</h2>
            <a class="enlace-sutil" href="productos.php?estado=bajo">Ver todos</a>
        </div>

        <?php if (!$porResurtir): ?>
            <p class="texto-suave">Todo tu inventario está por encima del stock mínimo. Bien hecho.</p>
        <?php else: ?>
            <ul class="lista-alertas">
                <?php foreach ($porResurtir as $producto): ?>
                    <li>
                        <div>
                            <a href="producto_form.php?id=<?= (int) $producto['id'] ?>" class="lista-alertas__nombre">
                                <?= e($producto['nombre']) ?>
                            </a>
                            <p class="texto-suave texto-chico"><?= e($producto['categoria']) ?></p>
                        </div>
                        <span class="insignia <?= (int) $producto['stock'] === 0 ? 'insignia--peligro' : 'insignia--alerta' ?>">
                            <?= (int) $producto['stock'] ?> / mín. <?= (int) $producto['stock_minimo'] ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </article>

    <article class="tarjeta">
        <div class="tarjeta__cabecera">
            <h2>Últimos movimientos</h2>
            <a class="enlace-sutil" href="movimientos.php">Ver historial</a>
        </div>

        <?php if (!$ultimos): ?>
            <p class="texto-suave">Todavía no registras entradas ni salidas.</p>
        <?php else: ?>
            <ul class="lista-movimientos">
                <?php foreach ($ultimos as $movimiento): ?>
                    <li>
                        <span class="insignia <?= $movimiento['tipo'] === 'entrada' ? 'insignia--exito' : 'insignia--neutra' ?>">
                            <?= $movimiento['tipo'] === 'entrada' ? '+' : '−' ?><?= (int) $movimiento['cantidad'] ?>
                        </span>
                        <div class="lista-movimientos__detalle">
                            <p><?= e($movimiento['producto']) ?></p>
                            <p class="texto-suave texto-chico">
                                <?= e($movimiento['motivo'] ?: ucfirst($movimiento['tipo'])) ?>
                                · <?= fecha_corta($movimiento['fecha']) ?>
                            </p>
                        </div>
                        <span class="texto-suave texto-chico">Quedan <?= (int) $movimiento['stock_resultante'] ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </article>
</section>

<?php require __DIR__ . '/partes/footer.php'; ?>
