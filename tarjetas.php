<?php
/**
 * tarjetas.php  -  Mis tarjetas (CRUD)
 *
 * Cada tarjeta guarda nombre, banco, tipo (crédito o débito), los
 * ÚLTIMOS 4 dígitos (nunca el número completo), el día de corte, el día
 * límite de pago y un color para identificarla.
 * Las tarjetas de débito no tienen corte ni pago.
 * Las fechas de corte y de pago aparecen en el calendario y la app
 * Android avisa con notificaciones.
 */
require_once 'includes/conexion.php';
require_once 'includes/funciones.php';
requerir_login();

$uid     = usuario_id();
$errores = [];

$form = ['id' => 0, 'nombre_tarjeta' => '', 'banco' => '', 'tipo' => 'Crédito', 'ultimos_digitos' => '',
         'fecha_corte' => '', 'fecha_pago' => '', 'color' => '#4F46E5'];

/* ---------------- 1. PROCESAR EL FORMULARIO (POST) ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $accion = $_POST['accion'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($accion === 'eliminar') {
        eliminar_tarjeta($uid, $id);
        poner_mensaje('exito', 'Tarjeta eliminada.');
        redirigir('tarjetas.php');
    }

    if ($accion === 'agregar' || $accion === 'editar') {
        $resultado = validar_tarjeta($_POST);
        $errores   = $resultado['errores'];
        $form      = ['id' => $id] + $resultado['datos'];

        if ($accion === 'editar' && !tarjeta_por_id($uid, $id)) {
            $errores[] = 'Esa tarjeta no existe.';
        }

        if (empty($errores)) {
            guardar_tarjeta($uid, $resultado['datos'], $accion === 'editar' ? $id : 0);
            poner_mensaje('exito', $accion === 'editar' ? 'Tarjeta actualizada.' : 'Tarjeta agregada.');
            redirigir('tarjetas.php');
        }
    }
}

/* ---------------- 2. MODO EDICIÓN (GET ?editar=ID) ---------------- */
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['editar'])) {
    $tarjeta = tarjeta_por_id($uid, (int)$_GET['editar']);
    if ($tarjeta) {
        $form = [
            'id'              => $tarjeta['id'],
            'nombre_tarjeta'  => $tarjeta['nombre_tarjeta'],
            'banco'           => $tarjeta['banco'],
            'tipo'            => $tarjeta['tipo'],
            'ultimos_digitos' => $tarjeta['ultimos_digitos'],
            'fecha_corte'     => $tarjeta['fecha_corte'],
            'fecha_pago'      => $tarjeta['fecha_pago'],
            'color'           => $tarjeta['color'],
        ];
    }
}
$editando = $form['id'] > 0;

/* ---------------- 3. DATOS PARA LA LISTA ---------------- */
$lista = tarjetas_de($uid);

$titulo = 'Tarjetas';
$pagina = 'tarjetas';
include 'includes/header.php';
?>

<div class="titulo-pagina">
    <h1>Mis tarjetas</h1>
    <p>Registra tus tarjetas para no olvidar la fecha de corte ni el día límite de pago.</p>
</div>

<div class="grid-2 grid-form">

    <!-- Formulario para agregar / editar -->
    <div class="tarjeta">
        <h2><?= $editando ? 'Editar tarjeta' : 'Agregar tarjeta' ?></h2>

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
            <input type="hidden" name="accion" value="<?= $editando ? 'editar' : 'agregar' ?>">
            <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">

            <label for="nombre_tarjeta">Nombre de la tarjeta</label>
            <input type="text" id="nombre_tarjeta" name="nombre_tarjeta" maxlength="40" value="<?= e($form['nombre_tarjeta']) ?>" placeholder="Ej: BBVA Azul" required>

            <label for="banco">Banco</label>
            <input type="text" id="banco" name="banco" maxlength="40" value="<?= e($form['banco']) ?>" placeholder="Ej: BBVA" required>

            <label for="tipo">Tipo de tarjeta</label>
            <select id="tipo" name="tipo">
                <?php foreach (TIPOS_TARJETA as $t): ?>
                    <option value="<?= e($t) ?>" <?= $form['tipo'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="ultimos_digitos">Últimos 4 dígitos</label>
            <input type="text" id="ultimos_digitos" name="ultimos_digitos" maxlength="4" pattern="\d{4}" inputmode="numeric"
                   value="<?= e($form['ultimos_digitos']) ?>" placeholder="1234" required>

            <!-- Solo para tarjetas de crédito (el JavaScript los oculta si eliges Débito) -->
            <div id="campos-credito">
                <label for="fecha_corte">Día de corte (1 a 31)</label>
                <input type="number" id="fecha_corte" name="fecha_corte" min="1" max="31" value="<?= e($form['fecha_corte']) ?>" placeholder="Ej: 15">

                <label for="fecha_pago">Día límite de pago (1 a 31)</label>
                <input type="number" id="fecha_pago" name="fecha_pago" min="1" max="31" value="<?= e($form['fecha_pago']) ?>" placeholder="Ej: 5">
            </div>

            <label for="color">Color de identificación</label>
            <input type="color" id="color" name="color" value="<?= e($form['color']) ?>" class="campo-color">

            <div class="fila-botones">
                <button type="submit" class="btn btn-primario">
                    <?= $editando ? 'Guardar cambios' : 'Agregar tarjeta' ?>
                </button>
                <?php if ($editando): ?>
                    <a href="tarjetas.php" class="btn btn-secundario">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Lista de tarjetas -->
    <div class="tarjeta">
        <h2>Mis tarjetas</h2>

        <?php if (empty($lista)): ?>
            <p class="vacio">Todavía no has registrado tarjetas.</p>
        <?php else: ?>
            <div class="lista-tarjetas">
                <?php foreach ($lista as $t): ?>
                    <!-- El color de la tarjeta se pone aquí, con style (lo valida validar_tarjeta: solo #RRGGBB) -->
                    <div class="tarjeta-banco" style="background: <?= e($t['color']) ?>;">
                        <div class="tb-fila">
                            <strong><?= e($t['nombre_tarjeta']) ?></strong>
                            <span class="tb-tipo"><?= e($t['tipo']) ?></span>
                        </div>
                        <div class="tb-numero">•••• •••• •••• <?= e($t['ultimos_digitos']) ?></div>
                        <div class="tb-fila">
                            <span><?= e($t['banco']) ?></span>
                            <?php if ($t['tipo'] === 'Crédito'): ?>
                                <span>Corte: día <?= (int)$t['fecha_corte'] ?> · Pago: día <?= (int)$t['fecha_pago'] ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($t['tipo'] === 'Crédito'): ?>
                            <div class="tb-proximas">
                                Próximo corte: <?= e(proxima_ocurrencia_dia((int)$t['fecha_corte'])) ?>
                                · Próximo pago: <?= e(proxima_ocurrencia_dia((int)$t['fecha_pago'])) ?>
                            </div>
                        <?php endif; ?>
                        <div class="acciones tb-acciones">
                            <a class="btn btn-editar btn-chico" href="tarjetas.php?editar=<?= (int)$t['id'] ?>">Editar</a>
                            <form method="post" class="form-eliminar" data-mensaje="¿Eliminar esta tarjeta?">
                                <?= csrf_campo() ?>
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                <button type="submit" class="btn btn-eliminar btn-chico">Eliminar</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
