<?php
/**
 * categorias.php
 * --------------
 * Catálogo de categorías del usuario: crear, renombrar y eliminar.
 * No se puede eliminar una categoría que todavía tiene productos.
 */

require_once __DIR__ . '/partes/funciones.php';
require_once __DIR__ . '/partes/auth.php';

$uid = usuario_id();
$accion = $_POST['accion'] ?? '';

// ---------- Crear ----------
if (es_post() && $accion === 'crear') {
    csrf_verificar();
    $nombre = trim($_POST['nombre'] ?? '');

    if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 60) {
        flash('error', 'El nombre de la categoría debe tener entre 2 y 60 caracteres.');
    } else {
        try {
            $stmt = $conexion->prepare('INSERT INTO categorias (usuario_id, nombre) VALUES (?, ?)');
            $stmt->bind_param('is', $uid, $nombre);
            $stmt->execute();
            flash('exito', 'Categoría "' . $nombre . '" creada.');
        } catch (mysqli_sql_exception $error) {
            if ((int) $error->getCode() === 1062) {
                flash('error', 'Ya tienes una categoría con ese nombre.');
            } else {
                flash('error', 'No se pudo crear la categoría.');
            }
        }
    }
    redirigir('categorias.php');
}

// ---------- Renombrar ----------
if (es_post() && $accion === 'renombrar') {
    csrf_verificar();
    $categoriaId = (int) ($_POST['id'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');

    if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 60) {
        flash('error', 'El nombre debe tener entre 2 y 60 caracteres.');
    } else {
        // Primero comprobamos que la categoría sea del usuario.
        $stmt = $conexion->prepare('SELECT id FROM categorias WHERE id = ? AND usuario_id = ?');
        $stmt->bind_param('ii', $categoriaId, $uid);
        $stmt->execute();

        if (!$stmt->get_result()->fetch_assoc()) {
            flash('error', 'La categoría no existe o no es tuya.');
            redirigir('categorias.php');
        }

        try {
            $stmt = $conexion->prepare('UPDATE categorias SET nombre = ? WHERE id = ? AND usuario_id = ?');
            $stmt->bind_param('sii', $nombre, $categoriaId, $uid);
            $stmt->execute();
            flash('exito', 'Categoría actualizada.');
        } catch (mysqli_sql_exception $error) {
            if ((int) $error->getCode() === 1062) {
                flash('error', 'Ya tienes otra categoría con ese nombre.');
            } else {
                flash('error', 'No se pudo renombrar la categoría.');
            }
        }
    }
    redirigir('categorias.php');
}

// ---------- Eliminar ----------
if (es_post() && $accion === 'borrar') {
    csrf_verificar();
    $categoriaId = (int) ($_POST['id'] ?? 0);

    try {
        $stmt = $conexion->prepare('DELETE FROM categorias WHERE id = ? AND usuario_id = ?');
        $stmt->bind_param('ii', $categoriaId, $uid);
        $stmt->execute();

        if ($stmt->affected_rows === 0) {
            flash('error', 'La categoría no existe o no es tuya.');
        } else {
            flash('exito', 'Categoría eliminada.');
        }
    } catch (mysqli_sql_exception $error) {
        // 1451 = no se puede borrar porque tiene registros relacionados.
        if ((int) $error->getCode() === 1451) {
            flash('error', 'No puedes eliminar una categoría que todavía tiene productos. Muévelos o bórralos primero.');
        } else {
            flash('error', 'No se pudo eliminar la categoría.');
        }
    }
    redirigir('categorias.php');
}

// ---------- Listado con conteo de productos ----------
$stmt = $conexion->prepare(
    'SELECT c.id, c.nombre, COUNT(p.id) AS productos
       FROM categorias c
       LEFT JOIN productos p ON p.categoria_id = c.id AND p.activo = 1
      WHERE c.usuario_id = ?
      GROUP BY c.id, c.nombre
      ORDER BY c.nombre ASC'
);
$stmt->bind_param('i', $uid);
$stmt->execute();
$categorias = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$titulo = 'Categorías';
$activo = 'categorias';
require __DIR__ . '/partes/header.php';
?>

<section class="encabezado-pagina">
    <div>
        <p class="etiqueta">Organización</p>
        <h1>Categorías</h1>
        <p class="texto-suave">Agrupa tus productos para encontrar y reportar más fácil.</p>
    </div>
</section>

<form method="post" class="barra-filtros" action="categorias.php">
    <?= csrf_campo() ?>
    <input type="hidden" name="accion" value="crear">
    <div class="barra-filtros__texto">
        <label class="visualmente-oculto" for="nombre">Nueva categoría</label>
        <input type="text" id="nombre" name="nombre" maxlength="60"
               placeholder="Ej. Herramientas manuales" required>
    </div>
    <button type="submit" class="boton">+ Agregar categoría</button>
</form>

<?php if (!$categorias): ?>
    <div class="tarjeta vacio">
        <h2>No hay categorías</h2>
        <p>Crea la primera para poder dar de alta productos.</p>
    </div>
<?php else: ?>
    <div class="tabla-envoltura">
        <table class="tabla">
            <thead>
                <tr>
                    <th scope="col">Categoría</th>
                    <th scope="col" class="num">Productos</th>
                    <th scope="col" class="acciones-col">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categorias as $categoria): ?>
                    <?php $tieneProductos = (int) $categoria['productos'] > 0; ?>
                    <tr>
                        <td>
                            <form method="post" action="categorias.php" class="formulario-en-linea">
                                <?= csrf_campo() ?>
                                <input type="hidden" name="accion" value="renombrar">
                                <input type="hidden" name="id" value="<?= (int) $categoria['id'] ?>">
                                <label class="visualmente-oculto" for="nombre-<?= (int) $categoria['id'] ?>">
                                    Nombre de la categoría
                                </label>
                                <input type="text" id="nombre-<?= (int) $categoria['id'] ?>" name="nombre"
                                       value="<?= e($categoria['nombre']) ?>" maxlength="60" required>
                                <button type="submit" class="boton boton--fantasma boton--chico">Guardar</button>
                            </form>
                        </td>
                        <td class="num"><?= (int) $categoria['productos'] ?></td>
                        <td class="acciones-col">
                            <form method="post" action="categorias.php" class="en-linea"
                                  data-confirmar="¿Eliminar la categoría &quot;<?= e($categoria['nombre']) ?>&quot;?">
                                <?= csrf_campo() ?>
                                <input type="hidden" name="accion" value="borrar">
                                <input type="hidden" name="id" value="<?= (int) $categoria['id'] ?>">
                                <button type="submit" class="boton boton--peligro boton--chico"
                                        <?= $tieneProductos ? 'disabled title="Tiene productos asociados"' : '' ?>>
                                    Borrar
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="texto-suave texto-chico">
        Solo puedes borrar categorías vacías. Primero cambia o elimina los productos que las usan.
    </p>
<?php endif; ?>

<?php require __DIR__ . '/partes/footer.php'; ?>
