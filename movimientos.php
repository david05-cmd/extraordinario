<?php
/**
 * movimientos.php
 * ---------------
 * Registra entradas y salidas de almacén dentro de una transacción:
 *  1) se bloquea la fila del producto (FOR UPDATE),
 *  2) se valida que no quede stock negativo,
 *  3) se actualiza el stock y se guarda el movimiento,
 *  4) si algo falla, se deshace todo con rollback.
 */

require_once __DIR__ . '/partes/funciones.php';
require_once __DIR__ . '/partes/auth.php';

$uid = usuario_id();

// ---------- Registrar movimiento ----------
if (es_post()) {
    csrf_verificar();

    $productoId = (int) ($_POST['producto_id'] ?? 0);
    $tipo = $_POST['tipo'] ?? '';
    $cantidad = trim($_POST['cantidad'] ?? '');
    $motivo = trim($_POST['motivo'] ?? '');

    $errores = [];

    if (!in_array($tipo, ['entrada', 'salida'], true)) {
        $errores[] = 'Elige si es entrada o salida.';
    }
    if (!ctype_digit((string) $cantidad) || (int) $cantidad < 1 || (int) $cantidad > 100000) {
        $errores[] = 'La cantidad debe ser un número entero entre 1 y 100000.';
    }
    if (mb_strlen($motivo) > 150) {
        $errores[] = 'El motivo no puede pasar de 150 caracteres.';
    }

    if (!$errores) {
        $cantidad = (int) $cantidad;
        $enTransaccion = false;

        try {
            $conexion->begin_transaction();
            $enTransaccion = true;

            // Bloquea la fila para que dos peticiones no descuenten a la vez.
            $stmt = $conexion->prepare(
                'SELECT nombre, stock FROM productos
                  WHERE id = ? AND usuario_id = ? AND activo = 1
                  FOR UPDATE'
            );
            $stmt->bind_param('ii', $productoId, $uid);
            $stmt->execute();
            $producto = $stmt->get_result()->fetch_assoc();

            if (!$producto) {
                throw new RuntimeException('El producto no existe o no pertenece a tu inventario.');
            }

            $stockActual = (int) $producto['stock'];

            if ($tipo === 'salida' && $cantidad > $stockActual) {
                throw new RuntimeException(
                    'No puedes sacar ' . $cantidad . ' unidades de "' . $producto['nombre'] .
                    '": solo hay ' . $stockActual . '.'
                );
            }

            $nuevoStock = $tipo === 'entrada'
                ? $stockActual + $cantidad
                : $stockActual - $cantidad;

            $stmt = $conexion->prepare(
                'UPDATE productos SET stock = ? WHERE id = ? AND usuario_id = ?'
            );
            $stmt->bind_param('iii', $nuevoStock, $productoId, $uid);
            $stmt->execute();

            $motivoFinal = $motivo !== '' ? $motivo : ($tipo === 'entrada' ? 'Entrada de almacén' : 'Salida de almacén');
            $stmt = $conexion->prepare(
                'INSERT INTO movimientos (usuario_id, producto_id, tipo, cantidad, motivo, stock_resultante)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('iisisi', $uid, $productoId, $tipo, $cantidad, $motivoFinal, $nuevoStock);
            $stmt->execute();

            $conexion->commit();
            $enTransaccion = false;

            flash('exito', 'Movimiento registrado: ' . $tipo . ' de ' . $cantidad .
                ' unidades de "' . $producto['nombre'] . '". Stock actual: ' . $nuevoStock . '.');
            redirigir('movimientos.php');
        } catch (RuntimeException $error) {
            if ($enTransaccion) {
                $conexion->rollback();
            }
            $errores[] = $error->getMessage();
        } catch (Throwable $error) {
            if ($enTransaccion) {
                $conexion->rollback();
            }
            $errores[] = 'No se pudo registrar el movimiento. Inténtalo de nuevo.';
        }
    }

    foreach ($errores as $error) {
        flash('error', $error);
    }
    redirigir('movimientos.php');
}

// ---------- Datos para el formulario ----------
$stmt = $conexion->prepare(
    'SELECT id, nombre, stock FROM productos
      WHERE usuario_id = ? AND activo = 1
      ORDER BY nombre ASC'
);
$stmt->bind_param('i', $uid);
$stmt->execute();
$productos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// ---------- Filtro del historial ----------
$tipoFiltro = $_GET['tipo'] ?? '';
if (!in_array($tipoFiltro, ['entrada', 'salida'], true)) {
    $tipoFiltro = '';
}

$sql = 'SELECT m.id, m.tipo, m.cantidad, m.motivo, m.stock_resultante, m.fecha, p.nombre AS producto
          FROM movimientos m
          JOIN productos p ON p.id = m.producto_id
         WHERE m.usuario_id = ?';
$tipos = 'i';
$valores = [$uid];

if ($tipoFiltro !== '') {
    $sql .= ' AND m.tipo = ?';
    $tipos .= 's';
    $valores[] = $tipoFiltro;
}

$sql .= ' ORDER BY m.fecha DESC, m.id DESC LIMIT 100';

$stmt = $conexion->prepare($sql);
$stmt->bind_param($tipos, ...$valores);
$stmt->execute();
$movimientos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$titulo = 'Movimientos';
$activo = 'movimientos';
require __DIR__ . '/partes/header.php';
?>

<section class="encabezado-pagina">
    <div>
        <p class="etiqueta">Almacén</p>
        <h1>Entradas y salidas</h1>
        <p class="texto-suave">Cada movimiento actualiza el stock y queda en el historial.</p>
    </div>
</section>

<?php if (!$productos): ?>
    <div class="tarjeta vacio">
        <h2>No hay productos para mover</h2>
        <p>Primero da de alta un producto; después podrás registrar entradas y salidas.</p>
        <a class="boton" href="producto_form.php">Crear producto</a>
    </div>
<?php else: ?>

    <section class="rejilla-dos rejilla-dos--ancha">
        <form method="post" class="tarjeta formulario" novalidate>
            <?= csrf_campo() ?>
            <h2>Registrar movimiento</h2>

            <div class="campo">
                <label for="producto_id">Producto</label>
                <select id="producto_id" name="producto_id" required>
                    <option value="0">Selecciona…</option>
                    <?php foreach ($productos as $producto): ?>
                        <option value="<?= (int) $producto['id'] ?>">
                            <?= e($producto['nombre']) ?> (<?= (int) $producto['stock'] ?> disponibles)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <fieldset class="campo">
                <legend>Tipo de movimiento</legend>
                <div class="opciones-radio">
                    <label class="opcion-radio">
                        <input type="radio" name="tipo" value="entrada" checked>
                        <span>Entrada <small>suma al stock</small></span>
                    </label>
                    <label class="opcion-radio">
                        <input type="radio" name="tipo" value="salida">
                        <span>Salida <small>resta al stock</small></span>
                    </label>
                </div>
            </fieldset>

            <div class="campo-doble">
                <div class="campo">
                    <label for="cantidad">Cantidad</label>
                    <input type="number" id="cantidad" name="cantidad" min="1" max="100000" step="1" required>
                </div>
                <div class="campo">
                    <label for="motivo">Motivo <span class="texto-suave">(opcional)</span></label>
                    <input type="text" id="motivo" name="motivo" maxlength="150"
                           placeholder="Compra a proveedor, venta…">
                </div>
            </div>

            <button type="submit" class="boton boton--ancho">Registrar movimiento</button>
            <p class="texto-suave texto-chico texto-centrado">
                No se permiten salidas mayores al stock disponible.
            </p>
        </form>

        <div class="tarjeta tarjeta--nota">
            <h2>Cómo funciona</h2>
            <ol class="lista-pasos">
                <li>Seleccionas el producto y la cantidad.</li>
                <li>El sistema bloquea el registro para evitar choques entre dos usuarios.</li>
                <li>Valida que la salida no deje el stock en negativo.</li>
                <li>Actualiza el stock y guarda el movimiento en una sola transacción.</li>
            </ol>
            <p class="texto-suave texto-chico">
                Si algo falla a la mitad, la base de datos vuelve al estado anterior (rollback).
            </p>
        </div>
    </section>

    <section class="encabezado-pagina encabezado-pagina--compacto">
        <div>
            <h2>Historial</h2>
            <p class="texto-suave">Últimos 100 movimientos.</p>
        </div>
        <div class="encabezado-pagina__acciones">
            <a class="boton boton--chico <?= $tipoFiltro === '' ? '' : 'boton--fantasma' ?>"
               href="movimientos.php">Todos</a>
            <a class="boton boton--chico <?= $tipoFiltro === 'entrada' ? '' : 'boton--fantasma' ?>"
               href="movimientos.php?tipo=entrada">Entradas</a>
            <a class="boton boton--chico <?= $tipoFiltro === 'salida' ? '' : 'boton--fantasma' ?>"
               href="movimientos.php?tipo=salida">Salidas</a>
        </div>
    </section>

    <?php if (!$movimientos): ?>
        <div class="tarjeta vacio">
            <h2>Sin movimientos</h2>
            <p><?= $tipoFiltro !== '' ? 'No hay movimientos de ese tipo todavía.' : 'Aún no registras entradas ni salidas.' ?></p>
        </div>
    <?php else: ?>
        <div class="tabla-envoltura">
            <table class="tabla">
                <thead>
                    <tr>
                        <th scope="col">Fecha</th>
                        <th scope="col">Producto</th>
                        <th scope="col">Tipo</th>
                        <th scope="col" class="num">Cantidad</th>
                        <th scope="col" class="num">Quedó</th>
                        <th scope="col">Motivo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($movimientos as $movimiento): ?>
                        <tr>
                            <td class="texto-chico"><?= fecha_corta($movimiento['fecha']) ?></td>
                            <td class="tabla__principal"><?= e($movimiento['producto']) ?></td>
                            <td>
                                <span class="insignia <?= $movimiento['tipo'] === 'entrada' ? 'insignia--exito' : 'insignia--neutra' ?>">
                                    <?= ucfirst($movimiento['tipo']) ?>
                                </span>
                            </td>
                            <td class="num"><?= $movimiento['tipo'] === 'entrada' ? '+' : '−' ?><?= (int) $movimiento['cantidad'] ?></td>
                            <td class="num"><?= (int) $movimiento['stock_resultante'] ?></td>
                            <td class="texto-suave"><?= e($movimiento['motivo'] ?: '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

<?php endif; ?>

<?php require __DIR__ . '/partes/footer.php'; ?>
