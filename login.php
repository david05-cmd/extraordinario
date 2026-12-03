<?php
/**
 * login.php
 * ---------
 * Inicio de sesión con password_verify() y regeneración del id de sesión.
 */

require_once __DIR__ . '/partes/funciones.php';

if (usuario_id() > 0) {
    redirigir('index.php');
}

$correo = '';
$errores = [];

if (es_post()) {
    csrf_verificar();

    $correo = mb_strtolower(trim($_POST['correo'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'Escribe un correo válido.';
    }
    if ($password === '') {
        $errores[] = 'Escribe tu contraseña.';
    }

    if (!$errores) {
        $stmt = $conexion->prepare(
            'SELECT id, nombre, password_hash FROM usuarios WHERE correo = ? LIMIT 1'
        );
        $stmt->bind_param('s', $correo);
        $stmt->execute();
        $usuario = $stmt->get_result()->fetch_assoc();

        // password_verify compara el texto con el hash guardado.
        if ($usuario && password_verify($password, $usuario['password_hash'])) {
            // Nuevo id de sesión para evitar fijación de sesión.
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = (int) $usuario['id'];
            $_SESSION['usuario_nombre'] = $usuario['nombre'];
            unset($_SESSION['csrf']);

            flash('exito', 'Bienvenida de nuevo, ' . $usuario['nombre'] . '.');
            redirigir('index.php');
        }

        // Mensaje genérico: no revelamos si el correo existe o no.
        $errores[] = 'Correo o contraseña incorrectos.';
    }
}

$titulo = 'Iniciar sesión';
$activo = 'login';
require __DIR__ . '/partes/header.php';
?>

<section class="acceso">
    <div class="acceso__presentacion">
        <p class="etiqueta">Almacén y mostrador</p>
        <h1>Todo tu inventario,<br><span class="texto-acento">en orden.</span></h1>
        <p class="acceso__texto">
            Controla existencias, registra entradas y salidas, y detecta a tiempo
            los productos que necesitan resurtirse.
        </p>
        <ul class="lista-ventajas">
            <li>Alertas de stock mínimo por producto</li>
            <li>Historial de movimientos con stock resultante</li>
            <li>Reportes de valor de inventario por categoría</li>
        </ul>
    </div>

    <div class="tarjeta acceso__tarjeta">
        <h2>Entra a tu cuenta</h2>
        <p class="texto-suave">Usa el correo con el que te registraste.</p>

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

        <form method="post" class="formulario" novalidate>
            <?= csrf_campo() ?>

            <div class="campo">
                <label for="correo">Correo electrónico</label>
                <input type="email" id="correo" name="correo" value="<?= e($correo) ?>"
                       autocomplete="email" required>
            </div>

            <div class="campo">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password"
                       autocomplete="current-password" required>
            </div>

            <button type="submit" class="boton boton--ancho">Entrar</button>
        </form>

        <p class="texto-centrado texto-suave">
            ¿No tienes cuenta? <a href="registrar.php">Crea una gratis</a>
        </p>

        <div class="demo-caja">
            <p><strong>Cuenta de demostración</strong></p>
            <p><code>demo@elroble.mx</code> · <code>roble1234</code></p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/partes/footer.php'; ?>
