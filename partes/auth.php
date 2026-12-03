<?php
/**
 * auth.php
 * --------
 * Guardia de páginas privadas: si no hay sesión, manda al login.
 * Se incluye al inicio de cada página que requiere estar autenticado.
 */

require_once __DIR__ . '/funciones.php';

if (usuario_id() === 0) {
    flash('error', 'Inicia sesión para entrar al inventario.');
    redirigir('login.php');
}
