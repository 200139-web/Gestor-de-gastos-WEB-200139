<?php
/**
 * metas.php  -  Mis Metas de ahorro (crear, editar, eliminar y abonar)
 *
 * Cada meta tiene nombre, descripción, monto objetivo, tipo (semanal, quincenal o
 * mensual) y fecha límite. Con "Abonar" se suma lo ahorrado; al llegar al objetivo
 * la meta se completa y el usuario gana puntos, logros y salud para su árbol.
 */
require_once 'includes/conexion.php';
require_once 'includes/funciones.php';
require_once 'includes/gamificacion.php';
requerir_login();

$uid     = usuario_id();
$errores = [];

$form = ['id' => 0, 'nombre' => '', 'descripcion' => '', 'monto_objetivo' => '', 'tipo' => 'Mensual', 'fecha_limite' => ''];

/* ---------------- 1. PROCESAR EL FORMULARIO (POST) ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $accion = $_POST['accion'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($accion === 'eliminar') {
        eliminar_meta($uid, $id);
        poner_mensaje('exito', 'Meta eliminada.');
        redirigir('metas.php');
    }

    if ($accion === 'abonar') {
        $monto = monto_valido($_POST['monto'] ?? '');
        if (!meta_por_id($uid, $id)) {
            poner_mensaje('error', 'Esa meta no existe.');
        } elseif ($monto === false) {
            poner_mensaje('error', 'El abono debe ser un número mayor que cero.');
        } else {
            $completo = abonar_meta($uid, $id, $monto);
            $estado   = gam_estado($uid);
            $texto    = 'Abono guardado.';
            if ($completo) {
                $texto = '🎉 Felicidades, completaste tu meta. +' . PUNTOS_META . ' puntos. Tu árbol creció.';
            }
            foreach ($estado['nuevos_logros'] as $n) {
                $texto .= ' 🏅 Logro desbloqueado: ' . $n['nombre'] . ' (+' . $n['puntos'] . ').';
            }
            poner_mensaje('exito', $texto);
        }
        redirigir('metas.php');
    }

    if ($accion === 'agregar' || $accion === 'editar') {
        $resultado = validar_meta($_POST);
        $errores   = $resultado['errores'];
        $form      = ['id' => $id] + $resultado['datos'];

        if ($accion === 'editar' && !meta_por_id($uid, $id)) {
            $errores[] = 'Esa meta no existe.';
        }

        if (empty($errores)) {
            guardar_meta($uid, $resultado['datos'], $accion === 'editar' ? $id : 0);
            gam_estado($uid);
            poner_mensaje('exito', $accion === 'editar' ? 'Meta actualizada.' : 'Meta creada. ¡A ahorrar!');
            redirigir('metas.php');
        }
    }
}

/* ---------------- 2. MODO EDICIÓN (GET ?editar=ID) ---------------- */
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['editar'])) {
    $meta = meta_por_id($uid, (int)$_GET['editar']);
    if ($meta) {
        $form = ['id' => $meta['id'], 'nombre' => $meta['nombre'], 'descripcion' => $meta['descripcion'],
                 'monto_objetivo' => $meta['monto_objetivo'], 'tipo' => $meta['tipo'], 'fecha_limite' => $meta['fecha_limite']];
    }
}
$editando = $form['id'] > 0;

/* ---------------- 3. DATOS PARA LA LISTA ---------------- */
gam_estado($uid);                       // deja árbol y logros al día
$lista = metas_normalizar(metas_de($uid));

$titulo = 'Mis Metas';
$pagina = 'metas';
include 'includes/header.php';
?>

<div class="titulo-pagina">
    <h1>🎯 Mis metas</h1>
    <p>Ponle nombre a lo que quieres comprar o lograr y ve cuánto llevas ahorrado.</p>
</div>

<div class="grid-2 grid-form">

    <div class="tarjeta">
        <h2><?= $editando ? 'Editar meta' : 'Crear meta' ?></h2>

        <?php if (!empty($errores)): ?>
            <div class="alerta alerta-error">
                <ul><?php foreach ($errores as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <form method="post" class="formulario">
            <?= csrf_campo() ?>
            <input type="hidden" name="accion" value="<?= $editando ? 'editar' : 'agregar' ?>">
            <input type="hidden" name="id" value="<?= (int)$form['id'] ?>">

            <label for="nombre">Nombre de la meta</label>
            <input type="text" id="nombre" name="nombre" maxlength="60" value="<?= e($form['nombre']) ?>" placeholder="Ej: Laptop gamer" required>

            <label for="monto_objetivo">Monto objetivo ($)</label>
            <input type="number" id="monto_objetivo" name="monto_objetivo" step="0.01" min="0.01" value="<?= e($form['monto_objetivo']) ?>" placeholder="Ej: 25000" required>

            <label for="tipo">Tipo de meta</label>
            <select id="tipo" name="tipo">
                <?php foreach (TIPOS_META as $t): ?>
                    <option value="<?= e($t) ?>" <?= $form['tipo'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="fecha_limite">Fecha límite</label>
            <input type="date" id="fecha_limite" name="fecha_limite" value="<?= e($form['fecha_limite']) ?>" required>

            <label for="descripcion">Descripción (opcional)</label>
            <input type="text" id="descripcion" name="descripcion" maxlength="200" value="<?= e($form['descripcion']) ?>" placeholder="Ej: Para vacaciones">

            <div class="fila-botones">
                <button type="submit" class="btn btn-primario"><?= $editando ? 'Guardar cambios' : 'Crear meta' ?></button>
                <?php if ($editando): ?><a href="metas.php" class="btn btn-secundario">Cancelar</a><?php endif; ?>
            </div>
        </form>
    </div>

    <div class="tarjeta">
        <h2>Mis metas</h2>

        <?php if (empty($lista)): ?>
            <p class="vacio">Todavía no tienes metas. ¡Crea la primera!</p>
        <?php else: ?>
            <div class="lista-metas">
                <?php foreach ($lista as $m): ?>
                    <div class="meta <?= $m['completada'] ? 'meta-lista' : '' ?>">
                        <div class="tb-fila">
                            <strong><?= $m['completada'] ? '✅ ' : '' ?><?= e($m['nombre']) ?></strong>
                            <span class="badge"><?= e($m['tipo']) ?></span>
                        </div>
                        <?php if ($m['descripcion'] !== ''): ?><p class="pequeno"><?= e($m['descripcion']) ?></p><?php endif; ?>

                        <div class="barra-etiqueta">
                            <span><?= dinero($m['monto_actual']) ?> de <?= dinero($m['monto_objetivo']) ?></span>
                            <strong><?= (int)$m['progreso'] ?>%</strong>
                        </div>
                        <div class="barra-fondo"><div class="barra-relleno salud-<?= $m['completada'] ? 'feliz' : 'sano' ?>" style="width: <?= (int)$m['progreso'] ?>%"></div></div>
                        <p class="pequeno">Fecha límite: <?= e($m['fecha_limite']) ?><?= $m['completada'] ? ' · ¡Completada! 🎉' : '' ?></p>

                        <div class="acciones">
                            <?php if (!$m['completada']): ?>
                                <form method="post" class="form-pagar">
                                    <?= csrf_campo() ?>
                                    <input type="hidden" name="accion" value="abonar">
                                    <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                    <input type="number" name="monto" step="0.01" min="0.01" placeholder="$ abono" required>
                                    <button type="submit" class="btn btn-pagar btn-chico">Abonar</button>
                                </form>
                            <?php endif; ?>
                            <a class="btn btn-editar btn-chico" href="metas.php?editar=<?= (int)$m['id'] ?>">Editar</a>
                            <form method="post" class="form-eliminar" data-mensaje="¿Eliminar esta meta?">
                                <?= csrf_campo() ?>
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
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
