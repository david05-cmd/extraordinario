<?php
/**
 * header.php
 * ----------
 * Cabecera común: <head>, marca, navegación y mensajes flash.
 * Antes de incluirlo, cada página define:
 *   $titulo  (string)  título de la pestaña
 *   $activo  (string)  sección actual para resaltar el menú
 */
$titulo = $titulo ?? 'Ferretería El Roble';
$activo = $activo ?? '';
$haySesion = usuario_id() > 0;
$nombreUsuario = $_SESSION['usuario_nombre'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Inventario de ferretería: productos, entradas, salidas y reportes.">
    <title><?= e($titulo) ?> · Ferretería El Roble</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/estilos.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='%23C2410C'/><path d='M16 6c5 0 8 3.4 8 8 0 5.5-4.5 9-8 12-3.5-3-8-6.5-8-12 0-4.6 3-8 8-8Z' fill='white'/></svg>">
</head>
<body>
<a class="salto-contenido" href="#contenido">Saltar al contenido</a>

<header class="cabecera">
    <div class="contenedor cabecera__fila">
        <a class="marca" href="<?= $haySesion ? 'index.php' : 'login.php' ?>" aria-label="Ferretería El Roble, ir al inicio">
            <span class="marca__icono" aria-hidden="true">
                <svg viewBox="0 0 32 32" width="34" height="34" role="img">
                    <rect width="32" height="32" rx="9" fill="currentColor"></rect>
                    <path d="M16 6.5c4.8 0 7.7 3.3 7.7 7.6 0 5.3-4.4 8.7-7.7 11.4-3.3-2.7-7.7-6.1-7.7-11.4 0-4.3 2.9-7.6 7.7-7.6Z" fill="#fff"></path>
                    <path d="M16 10.5v11.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"></path>
                </svg>
            </span>
            <span class="marca__texto">
                <strong>El Roble</strong>
                <small>control de inventario</small>
            </span>
        </a>

        <button class="menu-boton" type="button" aria-expanded="false" aria-controls="nav-principal" data-menu-boton>
            <span class="menu-boton__lineas" aria-hidden="true"></span>
            <span class="visualmente-oculto">Abrir menú</span>
        </button>

        <nav class="nav" id="nav-principal" aria-label="Navegación principal">
            <?php if ($haySesion): ?>
                <a href="index.php" class="nav__enlace <?= $activo === 'inicio' ? 'nav__enlace--activo' : '' ?>">Panel</a>
                <a href="productos.php" class="nav__enlace <?= $activo === 'productos' ? 'nav__enlace--activo' : '' ?>">Productos</a>
                <a href="movimientos.php" class="nav__enlace <?= $activo === 'movimientos' ? 'nav__enlace--activo' : '' ?>">Movimientos</a>
                <a href="categorias.php" class="nav__enlace <?= $activo === 'categorias' ? 'nav__enlace--activo' : '' ?>">Categorías</a>
                <a href="resumen.php" class="nav__enlace <?= $activo === 'resumen' ? 'nav__enlace--activo' : '' ?>">Resumen</a>
                <a href="explorador.php" class="nav__enlace <?= $activo === 'explorador' ? 'nav__enlace--activo' : '' ?>">Explorador</a>
                <div class="nav__sesion">
                    <span class="usuario-chip" title="Sesión iniciada">
                        <span class="usuario-chip__inicial" aria-hidden="true"><?= e(mb_substr($nombreUsuario, 0, 1)) ?></span>
                        <span class="usuario-chip__nombre"><?= e($nombreUsuario) ?></span>
                    </span>
                    <form method="post" action="logout.php" class="nav__salir">
                        <?= csrf_campo() ?>
                        <button type="submit" class="boton boton--fantasma boton--chico">Salir</button>
                    </form>
                </div>
            <?php else: ?>
                <a href="login.php" class="nav__enlace <?= $activo === 'login' ? 'nav__enlace--activo' : '' ?>">Iniciar sesión</a>
                <a href="registrar.php" class="boton boton--chico">Crear cuenta</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main id="contenido" class="contenedor">
    <?php foreach (flashes() as $mensaje): ?>
        <div class="aviso aviso--<?= e($mensaje['tipo']) ?>" role="<?= $mensaje['tipo'] === 'error' ? 'alert' : 'status' ?>">
            <span class="aviso__icono" aria-hidden="true"><?= $mensaje['tipo'] === 'error' ? '!' : '✓' ?></span>
            <p><?= e($mensaje['mensaje']) ?></p>
        </div>
    <?php endforeach; ?>
