<?php
/**
 * gastos.php  -  Gestión de gastos (CRUD)
 * Funciona igual que ingresos.php, pero con el campo extra "categoría".
 * (Los pagos que se repiten están en recurrentes.php)
 */
require_once 'includes/conexion.php';
require_once 'includes/funciones.php';
requerir_login();

$uid     = usuario_id();
$errores = [];

// Valores iniciales del formulario
$form = ['id' => 0, 'nombre' => '', 'categoria' => 'Alimentación', 'monto' => '', 'fecha' => date('Y-m-d'), 'descripcion' => '', 'tipo_pago' => 'Efectivo'];

/* ---------------- 1. PROCESAR EL FORMULARIO (POST) ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $accion = $_POST['accion'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($accion === 'eliminar') {
        eliminar_gasto($uid, $id);
        poner_mensaje('exito', 'Gasto eliminado.');
        redirigir('gastos.php');
    }

    if ($accion === 'agregar' || $accion === 'editar') {
        $resultado = validar_gasto($_POST);
        $errores   = $resultado['errores'];
        $form      = ['id' => $id] + $resultado['datos'];

        if ($accion === 'editar' && !gasto_por_id($uid, $id)) {
            $errores[] = 'Ese gasto no existe.';
        }

        if (empty($errores)) {
            guardar_gasto($uid, $resultado['datos'], $accion === 'editar' ? $id : 0);
            poner_mensaje('exito', $accion === 'editar' ? 'Gasto actualizado.' : 'Gasto agregado.');
            redirigir('gastos.php');
        }
    }
}

/* ---------------- 2. MODO EDICIÓN (GET ?editar=ID) ---------------- */
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['editar'])) {
    $gasto = gasto_por_id($uid, (int)$_GET['editar']);
    if ($gasto) {
        $form = [
            'id'          => $gasto['id'],
            'nombre'      => $gasto['nombre'],
            'categoria'   => $gasto['categoria'],
            'monto'       => $gasto['monto'],
            'fecha'       => $gasto['fecha'],
            'descripcion' => $gasto['descripcion'],
            'tipo_pago'   => $gasto['tipo_pago'],
        ];
    }
}
$editando = $form['id'] > 0;

/* ---------------- 3. DATOS PARA LA TABLA ---------------- */
$lista = gastos_de($uid);
$total = total_de('gastos', $uid);

$titulo = 'Gastos';
$pagina = 'gastos';
include 'includes/header.php';
?>

<div class="titulo-pagina">
    <h1>Gastos</h1>
    <p>Todo el dinero que sale: comida, transporte, servicios, diversión...</p>
</div>

<div class="grid-2 grid-form">

    <!-- Formulario para agregar / editar -->
    <div class="tarjeta">
        <h2><?= $editando ? 'Editar gasto' : 'Agregar gasto' ?></h2>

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
            <input type="text" id="nombre" name="nombre" maxlength="60" value="<?= e($form['nombre']) ?>" placeholder="Ej: Comida, Gasolina, Luz" required>

            <label for="categoria">Categoría</label>
            <select id="categoria" name="categoria">
                <?php foreach (CATEGORIAS as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $form['categoria'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="tipo_pago">Tipo de pago</label>
            <select id="tipo_pago" name="tipo_pago">
                <?php foreach (TIPOS_PAGO_GASTO as $tp): ?>
                    <option value="<?= e($tp) ?>" <?= $form['tipo_pago'] === $tp ? 'selected' : '' ?>><?= e($tp) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="monto">Monto ($)</label>
            <input type="number" id="monto" name="monto" step="0.01" min="0.01" value="<?= e($form['monto']) ?>" placeholder="0.00" required>

            <label for="fecha">Fecha</label>
            <input type="date" id="fecha" name="fecha" value="<?= e($form['fecha']) ?>" required>

            <label for="descripcion">Descripción (opcional)</label>
            <textarea id="descripcion" name="descripcion" maxlength="200" placeholder="Ej: Comida con amigos"><?= e($form['descripcion']) ?></textarea>

            <div class="fila-botones">
                <button type="submit" class="btn btn-primario">
                    <?= $editando ? 'Guardar cambios' : 'Agregar gasto' ?>
                </button>
                <?php if ($editando): ?>
                    <a href="gastos.php" class="btn btn-secundario">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Lista de gastos -->
    <div class="tarjeta">
        <h2>Mis gastos · Total: <span class="rojo"><?= dinero($total) ?></span></h2>

        <?php if (empty($lista)): ?>
            <p class="vacio">Todavía no has registrado gastos.</p>
        <?php else: ?>
            <div class="tabla-caja">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Nombre</th>
                            <th>Categoría</th>
                            <th class="derecha">Monto</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lista as $g): ?>
                            <tr>
                                <td><?= e($g['fecha']) ?></td>
                                <td>
                                    <?= e($g['nombre']) ?>
                                    <div class="pequeno"><?= e($g['descripcion']) ?></div>
                                </td>
                                <td>
                                    <span class="badge"><?= e($g['categoria']) ?></span>
                                    <div class="pequeno"><?= e($g['tipo_pago']) ?></div>
                                    <?php if ($g['comprobante_id']): ?>
                                        <!-- La foto la sube la app Android; aquí solo se consulta -->
                                        <a class="pequeno" href="comprobante.php?id=<?= (int)$g['comprobante_id'] ?>" target="_blank">📎 Ver comprobante</a>
                                    <?php endif; ?>
                                </td>
                                <td class="derecha monto-gasto"><?= dinero($g['monto']) ?></td>
                                <td>
                                    <div class="acciones">
                                        <a class="btn btn-editar btn-chico" href="gastos.php?editar=<?= (int)$g['id'] ?>">Editar</a>
                                        <form method="post" class="form-eliminar" data-mensaje="¿Eliminar este gasto?">
                                            <?= csrf_campo() ?>
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
                                            <button type="submit" class="btn btn-eliminar btn-chico">Eliminar</button>
                                        </form>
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
