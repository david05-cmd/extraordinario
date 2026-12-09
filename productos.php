<?php
/**
 * productos.php
 * -------------
 * Lista de productos con búsqueda por texto y filtros por categoría/estado.
 * El borrado solo se acepta por POST y con confirmación en el navegador.
 */

require_once __DIR__ . '/partes/funciones.php';
require_once __DIR__ . '/partes/auth.php';

$uid = usuario_id();

// ---------- Borrar producto (POST + CSRF) ----------
if (es_post() && ($_POST['accion'] ?? '') === 'borrar') {
    csrf_verificar();
    $productoId = (int) ($_POST['id'] ?? 0);

    $stmt = $conexion->prepare('SELECT nombre FROM productos WHERE id = ? AND usuario_id = ?');
    $stmt->bind_param('ii', $productoId, $uid);
    $stmt->execute();
    $producto = $stmt->get_result()->fetch_assoc();

    if (!$producto) {
        flash('error', 'El producto no existe o no pertenece a tu inventario.');
    } else {
        // Los movimientos se borran en cascada por la llave foránea.
        $stmt = $conexion->prepare('DELETE FROM productos WHERE id = ? AND usuario_id = ?');
        $stmt->bind_param('ii', $productoId, $uid);
        $stmt->execute();
        flash('exito', 'Se eliminó "' . $producto['nombre'] . '" y su historial de movimientos.');
    }
    redirigir('productos.php');
}

// ---------- Filtros ----------
$q = trim($_GET['q'] ?? '');
$categoriaId = (int) ($_GET['categoria'] ?? 0);
$estado = $_GET['estado'] ?? '';
$estadosValidos = ['bajo', 'agotado', 'ok'];
if (!in_array($estado, $estadosValidos, true)) {
    $estado = '';
}

// Catálogo de categorías del usuario (para el filtro y el formulario).
$stmt = $conexion->prepare('SELECT id, nombre FROM categorias WHERE usuario_id = ? ORDER BY nombre');
$stmt->bind_param('i', $uid);
$stmt->execute();
$categorias = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Total sin filtros: sirve para distinguir "sin datos" de "sin resultados".
$stmt = $conexion->prepare('SELECT COUNT(*) AS total FROM productos WHERE usuario_id = ? AND activo = 1');
$stmt->bind_param('i', $uid);
$stmt->execute();
$totalSinFiltros = (int) $stmt->get_result()->fetch_assoc()['total'];

// WHERE dinámico, siempre con consultas preparadas.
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
         ORDER BY p.nombre ASC';

$stmt = $conexion->prepare($sql);
$stmt->bind_param($tipos, ...$valores);
$stmt->execute();
$productos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$hayFiltros = $q !== '' || $categoriaId > 0 || $estado !== '';

$titulo = 'Productos';
$activo = 'productos';
require __DIR__ . '/partes/header.php';
?>

<section class="encabezado-pagina">
    <div>
        <p class="etiqueta">Catálogo</p>
        <h1>Productos</h1>
        <p class="texto-suave"><?= number_format($totalSinFiltros) ?> productos activos en tu inventario.</p>
    </div>
    <div class="encabezado-pagina__acciones">
        <a class="boton" href="producto_form.php">+ Nuevo producto</a>
    </div>
</section>

<form method="get" action="productos.php" class="barra-filtros" role="search">
    <div class="barra-filtros__texto">
        <label class="visualmente-oculto" for="q">Buscar producto</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>"
               placeholder="Buscar por nombre, SKU o descripción…" autocomplete="off">
    </div>

    <div class="campo">
        <label class="visualmente-oculto" for="categoria">Categoría</label>
        <select id="categoria" name="categoria">
            <option value="0">Todas las categorías</option>
            <?php foreach ($categorias as $categoria): ?>
                <option value="<?= (int) $categoria['id'] ?>" <?= $categoriaId === (int) $categoria['id'] ? 'selected' : '' ?>>
                    <?= e($categoria['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="campo">
        <label class="visualmente-oculto" for="estado">Estado del stock</label>
        <select id="estado" name="estado">
            <option value="">Cualquier existencia</option>
            <option value="ok" <?= $estado === 'ok' ? 'selected' : '' ?>>Con stock suficiente</option>
            <option value="bajo" <?= $estado === 'bajo' ? 'selected' : '' ?>>Por resurtir</option>
            <option value="agotado" <?= $estado === 'agotado' ? 'selected' : '' ?>>Agotados</option>
        </select>
    </div>

    <button type="submit" class="boton">Filtrar</button>
    <?php if ($hayFiltros): ?>
        <a class="boton boton--fantasma" href="productos.php">Limpiar</a>
    <?php endif; ?>
</form>

<?php if ($totalSinFiltros === 0): ?>
    <div class="tarjeta vacio">
        <h2>Aún no hay productos</h2>
        <p>Da de alta tu primer producto para empezar a controlar el almacén.</p>
        <a class="boton" href="producto_form.php">Crear producto</a>
    </div>
<?php elseif (!$productos): ?>
    <div class="tarjeta vacio">
        <h2>Sin resultados</h2>
        <p>No encontramos productos que coincidan con tu búsqueda o filtros. Prueba con otras palabras.</p>
        <a class="boton boton--fantasma" href="productos.php">Quitar filtros</a>
    </div>
<?php else: ?>
    <div class="tabla-envoltura">
        <table class="tabla">
            <thead>
                <tr>
                    <th scope="col">Producto</th>
                    <th scope="col">Categoría</th>
                    <th scope="col" class="num">Precio</th>
                    <th scope="col" class="num">Stock</th>
                    <th scope="col" class="num">Mínimo</th>
                    <th scope="col" class="acciones-col">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productos as $producto): ?>
                    <?php
                    $stock = (int) $producto['stock'];
                    $minimo = (int) $producto['stock_minimo'];
                    if ($stock === 0) {
                        $claseInsignia = 'insignia--peligro';
                        $textoInsignia = 'Agotado';
                    } elseif ($stock <= $minimo) {
                        $claseInsignia = 'insignia--alerta';
                        $textoInsignia = 'Bajo';
                    } else {
                        $claseInsignia = 'insignia--exito';
                        $textoInsignia = 'OK';
                    }
                    ?>
                    <tr>
                        <td>
                            <a class="tabla__principal" href="producto_form.php?id=<?= (int) $producto['id'] ?>">
                                <?= e($producto['nombre']) ?>
                            </a>
                            <?php if (!empty($producto['sku'])): ?>
                                <span class="texto-suave texto-chico">SKU <?= e($producto['sku']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($producto['categoria']) ?></td>
                        <td class="num"><?= dinero($producto['precio']) ?></td>
                        <td class="num">
                            <span class="insignia <?= $claseInsignia ?>"><?= $stock ?></span>
                            <span class="visualmente-oculto"><?= $textoInsignia ?></span>
                        </td>
                        <td class="num"><?= $minimo ?></td>
                        <td class="acciones-col">
                            <div class="acciones">
                                <a class="boton boton--fantasma boton--chico" href="producto_form.php?id=<?= (int) $producto['id'] ?>">Editar</a>
                                <form method="post" action="productos.php" class="en-linea"
                                      data-confirmar="¿Eliminar &quot;<?= e($producto['nombre']) ?>&quot;? También se borrará su historial de movimientos.">
                                    <?= csrf_campo() ?>
                                    <input type="hidden" name="accion" value="borrar">
                                    <input type="hidden" name="id" value="<?= (int) $producto['id'] ?>">
                                    <button type="submit" class="boton boton--peligro boton--chico">Borrar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/partes/footer.php'; ?>
