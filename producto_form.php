<?php
/**
 * producto_form.php
 * -----------------
 * Alta y edición de productos. El stock no se edita aquí: solo cambia
 * con entradas y salidas en movimientos.php.
 */

require_once __DIR__ . '/partes/funciones.php';
require_once __DIR__ . '/partes/auth.php';

$uid = usuario_id();
$id = (int) ($_GET['id'] ?? 0);
$esEdicion = $id > 0;
$errores = [];

// ---------- Cargar producto si es edición ----------
$producto = [
    'nombre' => '',
    'categoria_id' => 0,
    'sku' => '',
    'descripcion' => '',
    'precio' => '',
    'stock_minimo' => '0',
    'stock' => 0,
];

if ($esEdicion) {
    $stmt = $conexion->prepare(
        'SELECT id, nombre, categoria_id, sku, descripcion, precio, stock, stock_minimo
           FROM productos WHERE id = ? AND usuario_id = ?'
    );
    $stmt->bind_param('ii', $id, $uid);
    $stmt->execute();
    $encontrado = $stmt->get_result()->fetch_assoc();

    if (!$encontrado) {
        flash('error', 'El producto no existe o no pertenece a tu inventario.');
        redirigir('productos.php');
    }
    $producto = $encontrado;
}

// ---------- Categorías del usuario ----------
$stmt = $conexion->prepare('SELECT id, nombre FROM categorias WHERE usuario_id = ? ORDER BY nombre');
$stmt->bind_param('i', $uid);
$stmt->execute();
$categorias = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// ---------- Guardar ----------
if (es_post()) {
    csrf_verificar();

    $producto['nombre'] = trim($_POST['nombre'] ?? '');
    $producto['categoria_id'] = (int) ($_POST['categoria_id'] ?? 0);
    $producto['sku'] = trim($_POST['sku'] ?? '');
    $producto['descripcion'] = trim($_POST['descripcion'] ?? '');
    $producto['precio'] = trim($_POST['precio'] ?? '');
    $producto['stock_minimo'] = trim($_POST['stock_minimo'] ?? '0');
    $stockInicial = trim($_POST['stock_inicial'] ?? '0');

    if (mb_strlen($producto['nombre']) < 3 || mb_strlen($producto['nombre']) > 120) {
        $errores[] = 'El nombre debe tener entre 3 y 120 caracteres.';
    }
    if (!categoria_del_usuario($conexion, $producto['categoria_id'], $uid)) {
        $errores[] = 'Elige una categoría válida.';
    }
    if ($producto['sku'] !== '' && mb_strlen($producto['sku']) > 40) {
        $errores[] = 'El SKU no puede pasar de 40 caracteres.';
    }
    if (mb_strlen($producto['descripcion']) > 500) {
        $errores[] = 'La descripción no puede pasar de 500 caracteres.';
    }
    if (!is_numeric($producto['precio']) || (float) $producto['precio'] < 0 || (float) $producto['precio'] > 99999999.99) {
        $errores[] = 'Escribe un precio válido (mayor o igual a 0).';
    }
    if (!ctype_digit((string) $producto['stock_minimo']) || (int) $producto['stock_minimo'] > 100000) {
        $errores[] = 'El stock mínimo debe ser un número entero entre 0 y 100000.';
    }
    if (!$esEdicion && (!ctype_digit((string) $stockInicial) || (int) $stockInicial > 100000)) {
        $errores[] = 'El stock inicial debe ser un número entero entre 0 y 100000.';
    }

    // SKU único por usuario (la base también lo protege con un índice UNIQUE).
    if (!$errores && $producto['sku'] !== '') {
        $sqlSku = 'SELECT id FROM productos WHERE usuario_id = ? AND sku = ?';
        if ($esEdicion) {
            $sqlSku .= ' AND id <> ?';
        }
        $stmt = $conexion->prepare($sqlSku . ' LIMIT 1');
        if ($esEdicion) {
            $stmt->bind_param('isi', $uid, $producto['sku'], $id);
        } else {
            $stmt->bind_param('is', $uid, $producto['sku']);
        }
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            $errores[] = 'Ya tienes otro producto con ese SKU.';
        }
    }

    if (!$errores) {
        $sku = $producto['sku'] !== '' ? $producto['sku'] : null;
        $descripcion = $producto['descripcion'] !== '' ? $producto['descripcion'] : null;
        $precio = (float) $producto['precio'];
        $stockMinimo = (int) $producto['stock_minimo'];

        try {
            if ($esEdicion) {
                $stmt = $conexion->prepare(
                    'UPDATE productos
                        SET nombre = ?, categoria_id = ?, sku = ?, descripcion = ?, precio = ?, stock_minimo = ?
                      WHERE id = ? AND usuario_id = ?'
                );
                $stmt->bind_param(
                    'sisssdii',
                    $producto['nombre'],
                    $producto['categoria_id'],
                    $sku,
                    $descripcion,
                    $precio,
                    $stockMinimo,
                    $id,
                    $uid
                );
                $stmt->execute();
                flash('exito', 'Producto actualizado correctamente.');
            } else {
                $inicial = (int) $stockInicial;
                $enTransaccion = false;
                $conexion->begin_transaction();
                $enTransaccion = true;

                $stmt = $conexion->prepare(
                    'INSERT INTO productos
                        (usuario_id, categoria_id, sku, nombre, descripcion, precio, stock, stock_minimo)
                     VALUES (?, ?, ?, ?, ?, ?, 0, ?)'
                );
                $stmt->bind_param(
                    'iisssdi',
                    $uid,
                    $producto['categoria_id'],
                    $sku,
                    $producto['nombre'],
                    $descripcion,
                    $precio,
                    $stockMinimo
                );
                $stmt->execute();
                $nuevoId = (int) $conexion->insert_id;

                // Si capturó stock inicial, queda registrado como una entrada.
                if ($inicial > 0) {
                    $stmt = $conexion->prepare(
                        "UPDATE productos SET stock = ? WHERE id = ? AND usuario_id = ?"
                    );
                    $stmt->bind_param('iii', $inicial, $nuevoId, $uid);
                    $stmt->execute();

                    $motivo = 'Carga inicial de inventario';
                    $stmt = $conexion->prepare(
                        "INSERT INTO movimientos
                            (usuario_id, producto_id, tipo, cantidad, motivo, stock_resultante)
                         VALUES (?, ?, 'entrada', ?, ?, ?)"
                    );
                    $stmt->bind_param('iiisi', $uid, $nuevoId, $inicial, $motivo, $inicial);
                    $stmt->execute();
                }

                $conexion->commit();
                $enTransaccion = false;
                flash('exito', 'Producto creado. Ya puedes registrar entradas y salidas.');
            }

            redirigir('productos.php');
        } catch (mysqli_sql_exception $error) {
            if (!empty($enTransaccion)) {
                $conexion->rollback();
            }
            if ((int) $error->getCode() === 1062) {
                $errores[] = 'Ese SKU ya está registrado en tu inventario.';
            } else {
                $errores[] = 'No se pudo guardar el producto. Inténtalo de nuevo.';
            }
        }
    }
}

$titulo = $esEdicion ? 'Editar producto' : 'Nuevo producto';
$activo = 'productos';
require __DIR__ . '/partes/header.php';
?>

<section class="encabezado-pagina">
    <div>
        <p class="etiqueta"><a href="productos.php">Productos</a> / <?= $esEdicion ? 'Editar' : 'Nuevo' ?></p>
        <h1><?= $esEdicion ? 'Editar producto' : 'Nuevo producto' ?></h1>
        <p class="texto-suave">
            <?= $esEdicion
                ? 'Las existencias no se editan aquí: usa Movimientos para que quede historial.'
                : 'Captura los datos del producto. El stock inicial queda como primer movimiento.' ?>
        </p>
    </div>
</section>

<?php if (!$categorias): ?>
    <div class="tarjeta vacio">
        <h2>Primero crea una categoría</h2>
        <p>Todo producto necesita una categoría. Crea al menos una para continuar.</p>
        <a class="boton" href="categorias.php">Ir a categorías</a>
    </div>
<?php else: ?>

    <?php if ($errores): ?>
        <div class="aviso aviso--error" role="alert">
            <span class="aviso__icono" aria-hidden="true">!</span>
            <div>
                <?php foreach ($errores as $error): ?>
                    <p><?= e($error) ?></p>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="rejilla-formulario">
        <form method="post" class="tarjeta formulario" novalidate>
            <?= csrf_campo() ?>

            <div class="campo">
                <label for="nombre">Nombre del producto</label>
                <input type="text" id="nombre" name="nombre" value="<?= e($producto['nombre']) ?>"
                       maxlength="120" required autofocus>
            </div>

            <div class="campo-doble">
                <div class="campo">
                    <label for="categoria_id">Categoría</label>
                    <select id="categoria_id" name="categoria_id" required>
                        <option value="0">Selecciona…</option>
                        <?php foreach ($categorias as $categoria): ?>
                            <option value="<?= (int) $categoria['id'] ?>"
                                <?= (int) $producto['categoria_id'] === (int) $categoria['id'] ? 'selected' : '' ?>>
                                <?= e($categoria['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="sku">SKU <span class="texto-suave">(opcional)</span></label>
                    <input type="text" id="sku" name="sku" value="<?= e($producto['sku']) ?>"
                           maxlength="40" placeholder="HM-001">
                </div>
            </div>

            <div class="campo">
                <label for="descripcion">Descripción <span class="texto-suave">(opcional)</span></label>
                <textarea id="descripcion" name="descripcion" rows="3" maxlength="500"
                          placeholder="Medidas, material, presentación…"><?= e($producto['descripcion']) ?></textarea>
            </div>

            <div class="campo-doble">
                <div class="campo">
                    <label for="precio">Precio de venta (MXN)</label>
                    <input type="number" id="precio" name="precio" value="<?= e($producto['precio']) ?>"
                           min="0" max="99999999.99" step="0.01" required>
                </div>

                <div class="campo">
                    <label for="stock_minimo">Stock mínimo</label>
                    <input type="number" id="stock_minimo" name="stock_minimo"
                           value="<?= e($producto['stock_minimo']) ?>" min="0" max="100000" step="1" required>
                    <small>Te avisaremos cuando el stock llegue a este número.</small>
                </div>
            </div>

            <?php if ($esEdicion): ?>
                <div class="nota-caja">
                    Existencia actual: <strong><?= (int) $producto['stock'] ?> unidades</strong>.
                    Para modificarla, registra una entrada o salida.
                </div>
            <?php else: ?>
                <div class="campo">
                    <label for="stock_inicial">Stock inicial <span class="texto-suave">(opcional)</span></label>
                    <input type="number" id="stock_inicial" name="stock_inicial" value="0"
                           min="0" max="100000" step="1">
                    <small>Si lo dejas en 0, el producto aparecerá como agotado.</small>
                </div>
            <?php endif; ?>

            <div class="formulario__acciones">
                <button type="submit" class="boton"><?= $esEdicion ? 'Guardar cambios' : 'Crear producto' ?></button>
                <a class="boton boton--fantasma" href="productos.php">Cancelar</a>
            </div>
        </form>

        <aside class="tarjeta tarjeta--nota">
            <h2>Buenas prácticas</h2>
            <ul class="lista-puntos">
                <li>Usa un SKU corto y único para encontrar rápido el producto.</li>
                <li>El stock mínimo dispara la alerta del panel principal.</li>
                <li>El precio se guarda con dos decimales y se usa para valuar el inventario.</li>
                <li>Si borras el producto, también se borra su historial de movimientos.</li>
            </ul>
        </aside>
    </div>

<?php endif; ?>

<?php require __DIR__ . '/partes/footer.php'; ?>
