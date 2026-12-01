<?php
/**
 * ingresos.php  -  Gestión de ingresos (CRUD)
 *
 * CRUD = Crear, Leer, Actualizar y Borrar (Create, Read, Update, Delete)
 *  - Agregar : formulario con accion = "agregar"
 *  - Editar  : el botón "Editar" abre esta página con ?editar=ID y el
 *              formulario se envía con accion = "editar"
 *  - Eliminar: formulario pequeño con accion = "eliminar"
 *  - Leer    : la tabla de la derecha
 * Las consultas a MySQL están en includes/funciones.php.
 */
require_once 'includes/conexion.php';
require_once 'includes/funciones.php';
requerir_login();

$uid     = usuario_id();
$errores = [];

// Valores iniciales del formulario (vacío, con la fecha de hoy)
$form = ['id' => 0, 'nombre' => '', 'monto' => '', 'fecha' => date('Y-m-d'), 'descripcion' => '', 'frecuencia' => 'Único'];

/* ---------------- 1. PROCESAR EL FORMULARIO (POST) ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $accion = $_POST['accion'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($accion === 'eliminar') {
        eliminar_ingreso($uid, $id);
        poner_mensaje('exito', 'Ingreso eliminado.');
        redirigir('ingresos.php');
    }

    if ($accion === 'agregar' || $accion === 'editar') {
        $resultado = validar_ingreso($_POST);
        $errores   = $resultado['errores'];
        $form      = ['id' => $id] + $resultado['datos'];

        // Al editar, comprobamos que el ingreso exista y sea del usuario
        if ($accion === 'editar' && !ingreso_por_id($uid, $id)) {
            $errores[] = 'Ese ingreso no existe.';
        }

        if (empty($errores)) {
            guardar_ingreso($uid, $resultado['datos'], $accion === 'editar' ? $id : 0);
            poner_mensaje('exito', $accion === 'editar' ? 'Ingreso actualizado.' : 'Ingreso agregado.');
            redirigir('ingresos.php');
        }
    }
}

/* ---------------- 2. MODO EDICIÓN (GET ?editar=ID) ---------------- */
// Si el usuario tocó "Editar", llenamos el formulario con los datos guardados
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['editar'])) {
    $ingreso = ingreso_por_id($uid, (int)$_GET['editar']);
    if ($ingreso) {
        $form = [
            'id'          => $ingreso['id'],
            'nombre'      => $ingreso['nombre'],
            'monto'       => $ingreso['monto'],
            'fecha'       => $ingreso['fecha'],
            'descripcion' => $ingreso['descripcion'],
            'frecuencia'  => $ingreso['frecuencia'],
        ];
    }
}
$editando = $form['id'] > 0;

/* ---------------- 3. DATOS PARA LA TABLA ---------------- */
$lista = ingresos_de($uid);
$total = total_de('ingresos', $uid);

$titulo = 'Ingresos';
$pagina = 'ingresos';
include 'includes/header.php';
?>

<div class="titulo-pagina">
    <h1>Ingresos</h1>
    <p>Todo el dinero que entra: sueldo, ventas, becas, apoyo familiar...</p>
</div>

<div class="grid-2 grid-form">

    <!-- Formulario para agregar / editar -->
    <div class="tarjeta">
        <h2><?= $editando ? 'Editar ingreso' : 'Agregar ingreso' ?></h2>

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
            <input type="text" id="nombre" name="nombre" maxlength="60" value="<?= e($form['nombre']) ?>" placeholder="Ej: Sueldo, Venta, Beca" required>

            <label for="monto">Monto ($)</label>
            <input type="number" id="monto" name="monto" step="0.01" min="0.01" value="<?= e($form['monto']) ?>" placeholder="0.00" required>

            <label for="fecha">Fecha</label>
            <input type="date" id="fecha" name="fecha" value="<?= e($form['fecha']) ?>" required>

            <label for="frecuencia">Frecuencia</label>
            <select id="frecuencia" name="frecuencia">
                <?php foreach (FRECUENCIAS_INGRESO as $f): ?>
                    <option value="<?= e($f) ?>" <?= $form['frecuencia'] === $f ? 'selected' : '' ?>><?= e($f) ?></option>
                <?php endforeach; ?>
            </select>

            <label for="descripcion">Descripción (opcional)</label>
            <textarea id="descripcion" name="descripcion" maxlength="200" placeholder="Ej: Pago de la quincena"><?= e($form['descripcion']) ?></textarea>

            <div class="fila-botones">
                <button type="submit" class="btn btn-primario">
                    <?= $editando ? 'Guardar cambios' : 'Agregar ingreso' ?>
                </button>
                <?php if ($editando): ?>
                    <a href="ingresos.php" class="btn btn-secundario">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Lista de ingresos -->
    <div class="tarjeta">
        <h2>Mis ingresos · Total: <span class="verde"><?= dinero($total) ?></span></h2>

        <?php if (empty($lista)): ?>
            <p class="vacio">Todavía no has registrado ingresos.</p>
        <?php else: ?>
            <div class="tabla-caja">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Nombre</th>
                            <th>Frecuencia</th>
                            <th>Descripción</th>
                            <th class="derecha">Monto</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lista as $i): ?>
                            <tr>
                                <td><?= e($i['fecha']) ?></td>
                                <td><?= e($i['nombre']) ?></td>
                                <td><span class="badge"><?= e($i['frecuencia']) ?></span></td>
                                <td class="pequeno"><?= e($i['descripcion']) ?></td>
                                <td class="derecha monto-ingreso"><?= dinero($i['monto']) ?></td>
                                <td>
                                    <div class="acciones">
                                        <a class="btn btn-editar btn-chico" href="ingresos.php?editar=<?= (int)$i['id'] ?>">Editar</a>
                                        <!-- data-mensaje lo usa el JavaScript para preguntar antes de borrar -->
                                        <form method="post" class="form-eliminar" data-mensaje="¿Eliminar este ingreso?">
                                            <?= csrf_campo() ?>
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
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
