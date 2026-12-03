<?php
/**
 * explorador.php
 * --------------
 * Página que consume api.php con fetch: busca y filtra sin recargar.
 * Todo el texto se inserta con textContent para evitar XSS.
 */

require_once __DIR__ . '/partes/funciones.php';
require_once __DIR__ . '/partes/auth.php';

$uid = usuario_id();

$stmt = $conexion->prepare('SELECT id, nombre FROM categorias WHERE usuario_id = ? ORDER BY nombre');
$stmt->bind_param('i', $uid);
$stmt->execute();
$categorias = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$titulo = 'Explorador';
$activo = 'explorador';
require __DIR__ . '/partes/header.php';
?>

<section class="encabezado-pagina">
    <div>
        <p class="etiqueta">API JSON + fetch</p>
        <h1>Explorador en vivo</h1>
        <p class="texto-suave">Los resultados se piden a <code>api.php</code> y se pintan sin recargar la página.</p>
    </div>
    <div class="encabezado-pagina__acciones">
        <a class="boton boton--fantasma" href="api.php?accion=productos" target="_blank" rel="noopener">Ver JSON</a>
    </div>
</section>

<section class="metricas metricas--tres" id="resumen-ajax" aria-label="Totales del inventario">
    <article class="metrica">
        <p class="metrica__rotulo">Productos</p>
        <p class="metrica__valor" data-resumen="productos">—</p>
    </article>
    <article class="metrica">
        <p class="metrica__rotulo">Unidades</p>
        <p class="metrica__valor" data-resumen="unidades">—</p>
    </article>
    <article class="metrica">
        <p class="metrica__rotulo">Valor del inventario</p>
        <p class="metrica__valor metrica__valor--acento" data-resumen="valor">—</p>
    </article>
</section>

<form class="barra-filtros" id="form-ajax" role="search" autocomplete="off">
    <div class="barra-filtros__texto">
        <label class="visualmente-oculto" for="q-ajax">Buscar producto</label>
        <input type="search" id="q-ajax" name="q" placeholder="Escribe un nombre, SKU o descripción…">
    </div>

    <div class="campo">
        <label class="visualmente-oculto" for="categoria-ajax">Categoría</label>
        <select id="categoria-ajax" name="categoria">
            <option value="0">Todas las categorías</option>
            <?php foreach ($categorias as $categoria): ?>
                <option value="<?= (int) $categoria['id'] ?>"><?= e($categoria['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="campo">
        <label class="visualmente-oculto" for="estado-ajax">Estado</label>
        <select id="estado-ajax" name="estado">
            <option value="">Cualquier existencia</option>
            <option value="ok">Con stock suficiente</option>
            <option value="bajo">Por resurtir</option>
            <option value="agotado">Agotados</option>
        </select>
    </div>

    <button type="button" class="boton boton--fantasma" id="limpiar-ajax">Limpiar</button>
</form>

<p class="texto-suave texto-chico" id="estado-ajax" role="status" aria-live="polite">Cargando productos…</p>

<noscript>
    <div class="aviso aviso--alerta">
        <span class="aviso__icono" aria-hidden="true">!</span>
        <p>Activa JavaScript para usar el explorador en vivo.
           Mientras tanto puedes ver la <a href="productos.php">lista normal de productos</a>.</p>
    </div>
</noscript>

<div id="contenedor-tabla-ajax">
    <div class="tabla-envoltura">
        <table class="tabla">
            <thead>
                <tr>
                    <th scope="col">Producto</th>
                    <th scope="col">Categoría</th>
                    <th scope="col" class="num">Precio</th>
                    <th scope="col" class="num">Stock</th>
                    <th scope="col" class="num">Mínimo</th>
                </tr>
            </thead>
            <tbody id="cuerpo-ajax">
                <tr><td colspan="5" class="texto-centrado texto-suave">Cargando…</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="tarjeta vacio" id="vacio-ajax" hidden>
    <h2 data-vacio-titulo>Sin resultados</h2>
    <p data-vacio-texto>No encontramos productos con esos filtros.</p>
    <a class="boton boton--fantasma" href="productos.php">Ir a la lista completa</a>
</div>

<?php require __DIR__ . '/partes/footer.php'; ?>
