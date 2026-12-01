<?php
/**
 * registro.php  -  Crear una cuenta nueva
 *
 * Flujo:
 *  1. validar_registro() revisa todos los datos (y que usuario y correo no existan).
 *  2. Si no hay errores, crear_usuario() guarda al usuario en MySQL con la
 *     contraseña protegida (password_hash).
 *  3. Mandamos al usuario a iniciar sesión.
 */
require_once 'includes/conexion.php';
require_once 'includes/funciones.php';

if (usuario_logueado()) {
    redirigir('dashboard.php');
}

$errores = [];
$form    = ['nombre' => '', 'usuario' => '', 'correo' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();

    $resultado = validar_registro($_POST);
    $errores   = $resultado['errores'];
    $form      = $resultado['datos'];

    if (empty($errores)) {
        crear_usuario($form);
        poner_mensaje('exito', 'Cuenta creada. Ahora inicia sesión.');
        redirigir('login.php');
    }
}

$titulo = 'Registro';
$pagina = 'registro';
include 'includes/header.php';
?>

<div class="tarjeta form-auth">
    <h1>Crear cuenta</h1>
    <p class="pequeno">Es gratis y solo toma un minuto.</p>

    <?php if (!empty($errores)): ?>
        <div class="alerta alerta-error">
            <ul>
                <?php foreach ($errores as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" class="formulario">
        <?= csrf_campo() ?>

        <label for="nombre">Nombre completo</label>
        <input type="text" id="nombre" name="nombre" maxlength="80" value="<?= e($form['nombre']) ?>" placeholder="Ej: Ana López" required>

        <label for="usuario">Nombre de usuario</label>
        <input type="text" id="usuario" name="usuario" maxlength="20" value="<?= e($form['usuario']) ?>" placeholder="Ej: ana_lopez" required>

        <label for="correo">Correo electrónico</label>
        <input type="email" id="correo" name="correo" maxlength="100" value="<?= e($form['correo']) ?>" placeholder="ana@correo.com" required>

        <label for="password">Contraseña (mínimo 6 caracteres)</label>
        <input type="password" id="password" name="password" required>

        <label for="confirmar">Confirmar contraseña</label>
        <input type="password" id="confirmar" name="confirmar" required>

        <button type="submit" class="btn btn-primario btn-ancho">Crear cuenta</button>
    </form>

    <p class="pequeno centrado espacio-arriba">¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p>
</div>

<?php include 'includes/footer.php'; ?>
