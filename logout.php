<?php
/**
 * logout.php
 * ----------
 * Cierra la sesión. Solo acepta POST con token CSRF válido.
 */

require_once __DIR__ . '/partes/funciones.php';

if (!es_post()) {
    redirigir('index.php');
}

csrf_verificar();

// Vaciamos los datos de la sesión y generamos un id nuevo.
// Así la cookie anterior deja de ser útil y el mensaje flash sobrevive.
$_SESSION = [];
session_regenerate_id(true);

flash('exito', 'Cerraste sesión correctamente.');
redirigir('login.php');
