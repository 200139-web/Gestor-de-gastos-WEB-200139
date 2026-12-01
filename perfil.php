<?php
/**
 * perfil.php  -  Mi Perfil
 *
 * Tiene DOS formularios independientes:
 *  1. Datos personales: cambiar nombre completo y nombre de usuario.
 *     El correo se muestra pero NO se puede modificar:
 *       - el campo está "disabled" en el HTML, y
 *       - aunque alguien lo mande a la fuerza, actualizar_perfil() lo ignora.
 *  2. Cambiar contraseña: pide la actual, la nueva y su confirmación.
 */
require_once 'includes/conexion.php';
require_once 'includes/funciones.php';
requerir_login();

$uid            = usuario_id();
$errores_perfil = [];
$errores_pass   = [];

$usuario = usuario_por_id($uid);
if (!$usuario) {            // la cuenta ya no existe: cerramos la sesión
    redirigir('logout.php');
}

/* ---------------- PROCESAR FORMULARIOS (POST) ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'perfil') {
        $errores_perfil = actualizar_perfil($uid, $_POST);

        if (empty($errores_perfil)) {
            $_SESSION['usuario_nombre'] = trim($_POST['nombre']); // actualiza el saludo
            poner_mensaje('exito', 'Perfil actualizado.');
            redirigir('perfil.php');
        }
        // Si hubo errores, mostramos lo que el usuario escribió
        $usuario['nombre']  = trim($_POST['nombre'] ?? '');
        $usuario['usuario'] = trim($_POST['usuario'] ?? '');
    }

    if ($accion === 'password') {
        $errores_pass = cambiar_password(
            $uid,
            (string)($_POST['actual'] ?? ''),
            (string)($_POST['nueva'] ?? ''),
            (string)($_POST['confirmar'] ?? '')
        );

        if (empty($errores_pass)) {
            poner_mensaje('exito', 'Contraseña actualizada.');
            redirigir('perfil.php');
        }
    }
}

$titulo = 'Mi Perfil';
$pagina = 'perfil';
include 'includes/header.php';
?>

<div class="titulo-pagina">
    <h1>Mi Perfil</h1>
    <p>Administra tus datos y tu contraseña.</p>
</div>

<div class="grid-2">

    <!-- Datos personales -->
    <div class="tarjeta">
        <h2>Datos personales</h2>

        <?php if (!empty($errores_perfil)): ?>
            <div class="alerta alerta-error">
                <ul>
                    <?php foreach ($errores_perfil as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" class="formulario">
            <?= csrf_campo() ?>
            <input type="hidden" name="accion" value="perfil">

            <label for="nombre">Nombre completo</label>
            <input type="text" id="nombre" name="nombre" maxlength="80" value="<?= e($usuario['nombre']) ?>" required>

            <label for="usuario">Nombre de usuario</label>
            <input type="text" id="usuario" name="usuario" maxlength="20" value="<?= e($usuario['usuario']) ?>" required>

            <label for="correo">Correo registrado</label>
            <!-- disabled: se ve pero no se puede editar ni se envía con el formulario -->
            <input type="email" id="correo" value="<?= e($usuario['correo']) ?>" disabled>
            <p class="pequeno">El correo no se puede cambiar.</p>

            <button type="submit" class="btn btn-primario btn-ancho">Guardar cambios</button>
        </form>
    </div>

    <!-- Cambiar contraseña -->
    <div class="tarjeta">
        <h2>Cambiar contraseña</h2>

        <?php if (!empty($errores_pass)): ?>
            <div class="alerta alerta-error">
                <ul>
                    <?php foreach ($errores_pass as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" class="formulario">
            <?= csrf_campo() ?>
            <input type="hidden" name="accion" value="password">

            <label for="actual">Contraseña actual</label>
            <input type="password" id="actual" name="actual" required>

            <label for="nueva">Contraseña nueva (mínimo 6 caracteres)</label>
            <input type="password" id="nueva" name="nueva" required>

            <label for="confirmar">Confirmar contraseña nueva</label>
            <input type="password" id="confirmar" name="confirmar" required>

            <button type="submit" class="btn btn-primario btn-ancho">Cambiar contraseña</button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
