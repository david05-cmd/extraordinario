<?php
/**
 * registrar.php
 * -------------
 * Crea una cuenta nueva con password_hash() y deja la sesión iniciada.
 */

require_once __DIR__ . '/partes/funciones.php';

if (usuario_id() > 0) {
    redirigir('index.php');
}

$nombre = '';
$correo = '';
$errores = [];

if (es_post()) {
    csrf_verificar();

    $nombre = trim($_POST['nombre'] ?? '');
    $correo = mb_strtolower(trim($_POST['correo'] ?? ''));
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 80) {
        $errores[] = 'El nombre debe tener entre 3 y 80 caracteres.';
    }
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'Escribe un correo electrónico válido.';
    }
    if (strlen($password) < 8) {
        $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
    }
    if ($password !== $password2) {
        $errores[] = 'Las dos contraseñas no coinciden.';
    }

    if (!$errores) {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conexion->prepare(
                'INSERT INTO usuarios (nombre, correo, password_hash) VALUES (?, ?, ?)'
            );
            $stmt->bind_param('sss', $nombre, $correo, $hash);
            $stmt->execute();

            session_regenerate_id(true);
            $_SESSION['usuario_id'] = (int) $conexion->insert_id;
            $_SESSION['usuario_nombre'] = $nombre;
            unset($_SESSION['csrf']);

            flash('exito', 'Cuenta creada. Bienvenido, ' . $nombre . '.');
            redirigir('index.php');
        } catch (mysqli_sql_exception $error) {
            // 1062 = llave duplicada (el correo ya existe).
            if ((int) $error->getCode() === 1062) {
                $errores[] = 'Ese correo ya tiene una cuenta. Inicia sesión.';
            } else {
                $errores[] = 'No se pudo crear la cuenta. Inténtalo de nuevo.';
            }
        }
    }
}

$titulo = 'Crear cuenta';
$activo = 'registrar';
require __DIR__ . '/partes/header.php';
?>

<section class="acceso acceso--invertido">
    <div class="acceso__presentacion">
        <p class="etiqueta">Empieza en 1 minuto</p>
        <h1>Tu ferretería,<br><span class="texto-acento">sin sorpresas.</span></h1>
        <p class="acceso__texto">
            Crea tu cuenta y tendrás un inventario privado: nadie más ve tus
            productos, tus precios ni tus movimientos.
        </p>
        <ul class="lista-ventajas">
            <li>Productos ilimitados y 6 categorías iniciales</li>
            <li>Búsqueda instantánea sin recargar la página</li>
            <li>Todo en pesos mexicanos, listo para tu mostrador</li>
        </ul>
    </div>

    <div class="tarjeta acceso__tarjeta">
        <h2>Crea tu cuenta</h2>
        <p class="texto-suave">Solo necesitamos tu nombre y un correo.</p>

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
                <label for="nombre">Nombre completo</label>
                <input type="text" id="nombre" name="nombre" value="<?= e($nombre) ?>"
                       maxlength="80" autocomplete="name" required>
            </div>

            <div class="campo">
                <label for="correo">Correo electrónico</label>
                <input type="email" id="correo" name="correo" value="<?= e($correo) ?>"
                       maxlength="120" autocomplete="email" required>
            </div>

            <div class="campo-doble">
                <div class="campo">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password"
                           minlength="8" autocomplete="new-password" required>
                    <small>Mínimo 8 caracteres.</small>
                </div>
                <div class="campo">
                    <label for="password2">Repite la contraseña</label>
                    <input type="password" id="password2" name="password2"
                           minlength="8" autocomplete="new-password" required>
                </div>
            </div>

            <button type="submit" class="boton boton--ancho">Crear cuenta</button>
        </form>

        <p class="texto-centrado texto-suave">
            ¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a>
        </p>
    </div>
</section>

<?php require __DIR__ . '/partes/footer.php'; ?>
