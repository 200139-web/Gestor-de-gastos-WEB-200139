<?php
/**
 * recurrentes.php  -  Gastos recurrentes (semanales, quincenales o mensuales)
 *
 * Ejemplos: renta, Netflix, Spotify, internet, agua, luz.
 * Cada pago tiene nombre, frecuencia, monto, próxima fecha de pago,
 * tipo de gasto (categoría) y si la app debe mandar un recordatorio.
 *
 * Acciones:
 *  - agregar / editar / eliminar (igual que ingresos y gastos)
 *  - pagar: "Marcar pagado" registra un GASTO de hoy y mueve la
 *           próxima fecha 7 días, 15 días o 1 mes hacia adelante.
 * Estos pagos aparecen en el calendario, pero NO se suman al balance
 * hasta que se marcan como pagados.
 */
require_once 'includes/conexion.php';
require_once 'includes/funciones.php';
requerir_login();

$uid     = usuario_id();
$errores = [];

$form = ['id' => 0, 'nombre' => '', 'frecuencia' => 'Mensual', 'monto' => '',
         'proxima_fecha' => date('Y-m-d'), 'categoria' => 'Servicios', 'recordatorio' => 1];

/* ---------------- 1. PROCESAR EL FORMULARIO (POST) ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $accion = $_POST['accion'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($accion === 'eliminar') {
        eliminar_recurrente($uid, $id);
        poner_mensaje('exito', 'Pago recurrente eliminado.');
        redirigir('recurrentes.php');
    }

    if ($accion === 'pagar') {
        $r = recurrente_por_id($uid, $id);
        if ($r && pagar_recurrente($uid, $id)) {
            poner_mensaje('exito', 'Se registró el pago de "' . $r['nombre'] . '" como gasto de hoy y se movió su próxima fecha.');
        } else {
            poner_mensaje('error', 'No se pudo registrar el pago.');
        }
        redirigir('recurrentes.php');
    }

    if ($accion === 'agregar' || $accion === 'editar') {
        $resultado = validar_recurrente($_POST);
        $errores   = $resultado['errores'];
        $form      = ['id' => $id] + $resultado['datos'];

        if ($accion === 'editar' && !recurrente_por_id($uid, $id)) {
            $errores[] = 'Ese pago no existe.';
        }

        if (empty($errores)) {
            guardar_recurrente($uid, $resultado['datos'], $accion === 'editar' ? $id : 0);
            poner_mensaje('exito', $accion === 'editar' ? 'Pago recurrente actualizado.' : 'Pago recurrente agregado.');
            redirigir('recurrentes.php');
        }
    }
}

/* ---------------- 2. MODO EDICIÓN (GET ?editar=ID) ---------------- */
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['editar'])) {
    $pago = recurrente_por_id($uid, (int)$_GET['editar']);
    if ($pago) {
        $form = [
            'id'            => $pago['id'],
            'nombre'        => $pago['nombre'],
            'frecuencia'    => $pago['frecuencia'],
            'monto'         => $pago['monto'],
            'proxima_fecha' => $pago['proxima_fecha'],
            'categoria'     => $pago['categoria'],
            'recordatorio'  => $pago['recordatorio'],
        ];
    }
}
$editando = $form['id'] > 0;

/* ---------------- 3. DATOS PARA LA TABLA ---------------- */
$lista = recurrentes_de($uid);
$hoy   = date('Y-m-d');

$titulo = 'Recurrentes';
$pagina = 'recurrentes';
include 'includes/header.php';
?>

<div class="titulo-pagina">
    <h1>Gastos recurrentes</h1>
    <p>Pagos que se repiten cada semana, quincena o mes: renta, Netflix, Spotify, internet, agua, luz...
       Aparecen en el calendario y no cuentan en tu balance hasta que los marques como pagados.</p>
</div>

<div class="grid-2 grid-form">

    <!-- Formulario para agregar / editar -->
    <div class="tarjeta">
        <h2><?= $editando ? 'Editar pago recurrente' : 'Agregar pago recurrente' ?></h2>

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

            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" maxlength="60" value="<?= e($form['nombre']) ?>" placeholder="Ej: Netflix, Renta, Luz" required>

            <label for="frecuencia">Frecuencia</label>
            <select id="frecuencia" name="frecuencia">
                <?php foreach (FRECUENCIAS_PAGO as $f): ?>
                    <option value="<?= e($f) ?>" <?= $form['frecuencia'] === $f ? 'selected' : '' ?>><?= e($f) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="categoria">Tipo de gasto</label>
            <select id="categoria" name="categoria">
                <?php foreach (CATEGORIAS as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $form['categoria'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="monto">Monto ($)</label>
            <input type="number" id="monto" name="monto" step="0.01" min="0.01" value="<?= e($form['monto']) ?>" placeholder="0.00" required>

            <label for="proxima_fecha">Próxima fecha de pago</label>
            <input type="date" id="proxima_fecha" name="proxima_fecha" value="<?= e($form['proxima_fecha']) ?>" required>

            <!-- El campo oculto manda "0" si la casilla está sin marcar (una casilla vacía no se envía) -->
            <label class="casilla">
                <input type="hidden" name="recordatorio" value="0">
                <input type="checkbox" name="recordatorio" value="1" <?= $form['recordatorio'] ? 'checked' : '' ?>>
                Recordatorio activo (la app avisa con una notificación)
            </label>

            <div class="fila-botones">
                <button type="submit" class="btn btn-primario">
                    <?= $editando ? 'Guardar cambios' : 'Agregar pago' ?>
                </button>
                <?php if ($editando): ?>
                    <a href="recurrentes.php" class="btn btn-secundario">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Lista de pagos recurrentes -->
    <div class="tarjeta">
        <h2>Mis pagos recurrentes</h2>

        <?php if (empty($lista)): ?>
            <p class="vacio">Todavía no tienes pagos recurrentes.</p>
        <?php else: ?>
            <div class="tabla-caja">
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Frecuencia</th>
                            <th class="derecha">Monto</th>
                            <th>Próximo pago</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lista as $r): ?>
                            <tr>
                                <td>
                                    <?= e($r['nombre']) ?>
                                    <div class="pequeno"><?= e($r['categoria']) ?><?= $r['recordatorio'] ? ' · 🔔' : '' ?></div>
                                </td>
                                <td><span class="badge"><?= e($r['frecuencia']) ?></span></td>
                                <td class="derecha monto-gasto"><?= dinero($r['monto']) ?></td>
                                <td>
                                    <?= e($r['proxima_fecha']) ?>
                                    <?php if ($r['proxima_fecha'] < $hoy): ?>
                                        <span class="badge badge-gasto">Vencido</span>
                                    <?php elseif ($r['proxima_fecha'] === $hoy): ?>
                                        <span class="badge badge-aviso">Hoy</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="acciones acciones-columna">
                                        <form method="post">
                                            <?= csrf_campo() ?>
                                            <input type="hidden" name="accion" value="pagar">
                                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                            <button type="submit" class="btn btn-pagar btn-chico">Marcar pagado</button>
                                        </form>
                                        <div class="acciones">
                                            <a class="btn btn-editar btn-chico" href="recurrentes.php?editar=<?= (int)$r['id'] ?>">Editar</a>
                                            <form method="post" class="form-eliminar" data-mensaje="¿Eliminar este pago recurrente?">
                                                <?= csrf_campo() ?>
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                                <button type="submit" class="btn btn-eliminar btn-chico">Eliminar</button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
