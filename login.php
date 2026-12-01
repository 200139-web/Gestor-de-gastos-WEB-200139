<?php
/**
 * login.php  -  Iniciar sesión
 *
 * Flujo:
 *  1. El usuario escribe su usuario (o correo) y su contraseña.
 *  2. autenticar() busca en MySQL y compara con password_verify().
 *  3. Si coincide, guardamos su id en $_SESSION y vamos al dashboard.
 */
require_once 'includes/conexion.php';
require_once 'includes/funciones.php';

if (usuario_logueado()) {
    redirigir('dashboard.php');
}

$error    = '';
$ident    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();

    $ident    = trim($_POST['identificador'] ?? '');
    $password = $_POST['password'] ?? '';

    $usuario = autenticar($ident, $password);

    if ($usuario) {
        iniciar_sesion_web($usuario);
        redirigir('dashboard.php');
    }

    // Mensaje genérico: no revelamos si falló el usuario o la contraseña
    $error = 'Usuario o contraseña incorrectos.';
}

$titulo = 'Iniciar sesión';
$pagina = 'login';
include 'includes/header.php';
?>

<div class="tarjeta form-auth">
    <h1>Iniciar sesión</h1>
    <p class="pequeno">Bienvenido de nuevo.</p>

    <?php if ($error !== ''): ?>
        <div class="alerta alerta-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" class="formulario">
        <?= csrf_campo() ?>

        <label for="identificador">Usuario o correo</label>
        <input type="text" id="identificador" name="identificador" value="<?= e($ident) ?>" required autofocus>

        <label for="password">Contraseña</label>
        <input type="password" id="password" name="password" required>

        <button type="submit" class="btn btn-primario btn-ancho">Entrar</button>
    </form>

    <p class="pequeno centrado espacio-arriba">¿No tienes cuenta? <a href="registro.php">Regístrate</a></p>
</div>

<?php include 'includes/footer.php'; ?>
