<?php
/**
 * reportes.php  -  Reportes, buscador e historial
 *
 * Muestra:
 *  - Total de ingresos, total de gastos y balance
 *  - Gastos agrupados por categoría (con barras de porcentaje)
 *  - Historial de movimientos, con un buscador por nombre, fecha y categoría
 */
require_once 'includes/conexion.php';
require_once 'includes/funciones.php';
requerir_login();

$uid = usuario_id();

/* ---------------- 1. TOTALES ---------------- */
$total_ingresos = total_de('ingresos', $uid);
$total_gastos   = total_de('gastos', $uid);
$balance        = $total_ingresos - $total_gastos;

/* ---------------- 2. GASTOS POR CATEGORÍA ---------------- */
$por_categoria = gastos_por_categoria($uid);

/* ---------------- 2B. HISTORIAL MENSUAL Y ANUAL ---------------- */
$mensual = array_reverse(historial_mensual($uid));   // el mes más reciente primero
$anual   = array_reverse(historial_anual($uid));

/* ---------------- 3. BUSCADOR + HISTORIAL ---------------- */
// Los filtros llegan por GET (en la URL): reportes.php?q=...&categoria=...&fecha=...
$q         = trim($_GET['q'] ?? '');
$categoria = trim($_GET['categoria'] ?? '');
$fecha     = trim($_GET['fecha'] ?? '');
$buscando  = ($q !== '' || $categoria !== '' || $fecha !== '');

// Una fecha o categoría inválida simplemente no se usa como filtro
if ($fecha !== '' && !fecha_valida($fecha)) {
    $fecha = '';
}
if ($categoria !== '' && $categoria !== 'Ingreso' && !in_array($categoria, CATEGORIAS, true)) {
    $categoria = '';
}

// Sin filtros mostramos los últimos 50; con filtros, todos los que coincidan
$historial = movimientos($uid, $q, $categoria, $fecha, $buscando ? 0 : 50);

$titulo = 'Reportes';
$pagina = 'reportes';
include 'includes/header.php';
?>

<div class="titulo-pagina">
    <h1>Reportes</h1>
    <p>Un vistazo completo a tus finanzas.</p>
</div>

<!-- Totales -->
<div class="grid-3">
    <div class="tarjeta tarjeta-dato tarjeta-ingreso">
        <div class="etiqueta">Total de ingresos</div>
        <div class="valor verde"><?= dinero($total_ingresos) ?></div>
    </div>
    <div class="tarjeta tarjeta-dato tarjeta-gasto">
        <div class="etiqueta">Total de gastos</div>
        <div class="valor rojo"><?= dinero($total_gastos) ?></div>
    </div>
    <div class="tarjeta tarjeta-dato tarjeta-balance">
        <div class="etiqueta">Balance</div>
        <div class="valor <?= $balance < 0 ? 'rojo' : '' ?>"><?= dinero($balance) ?></div>
    </div>
</div>

<!-- Gastos por categoría -->
<div class="tarjeta espacio-abajo">
    <h2>Gastos por categoría</h2>

    <?php foreach ($por_categoria as $cat => $monto):
        // Porcentaje de esta categoría respecto al total de gastos
        $porcentaje = $total_gastos > 0 ? ($monto / $total_gastos) * 100 : 0;
    ?>
        <div class="fila-categoria">
            <span><?= e($cat) ?></span>
            <progress max="100" value="<?= round($porcentaje) ?>"></progress>
            <span class="derecha"><?= dinero($monto) ?> <span class="pequeno">(<?= round($porcentaje) ?>%)</span></span>
        </div>
    <?php endforeach; ?>
</div>

<!-- Historial mensual y anual -->
<div class="grid-2">
    <div class="tarjeta">
        <h2>Historial mensual (12 meses)</h2>
        <div class="tabla-caja">
            <table>
                <thead><tr><th>Mes</th><th class="derecha">Ingresos</th><th class="derecha">Gastos</th><th class="derecha">Balance</th></tr></thead>
                <tbody>
                    <?php foreach ($mensual as $m): ?>
                        <tr>
                            <td><?= e($m['mes']) ?></td>
                            <td class="derecha monto-ingreso"><?= dinero($m['ingresos']) ?></td>
                            <td class="derecha monto-gasto"><?= dinero($m['gastos']) ?></td>
                            <td class="derecha"><?= dinero($m['ingresos'] - $m['gastos']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="tarjeta">
        <h2>Historial anual</h2>
        <?php if (empty($anual)): ?>
            <p class="vacio">Aún no hay movimientos.</p>
        <?php else: ?>
            <div class="tabla-caja">
                <table>
                    <thead><tr><th>Año</th><th class="derecha">Ingresos</th><th class="derecha">Gastos</th><th class="derecha">Balance</th></tr></thead>
                    <tbody>
                        <?php foreach ($anual as $a): ?>
                            <tr>
                                <td><?= (int)$a['anio'] ?></td>
                                <td class="derecha monto-ingreso"><?= dinero($a['ingresos']) ?></td>
                                <td class="derecha monto-gasto"><?= dinero($a['gastos']) ?></td>
                                <td class="derecha"><?= dinero($a['ingresos'] - $a['gastos']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Buscador e historial -->
<div class="tarjeta">
    <h2>Historial de movimientos</h2>

    <form method="get" class="formulario form-buscar">
        <div>
            <label for="q">Nombre</label>
            <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Ej: Netflix">
        </div>
        <div>
            <label for="categoria">Categoría</label>
            <select id="categoria" name="categoria">
                <option value="">Todas</option>
                <option value="Ingreso" <?= $categoria === 'Ingreso' ? 'selected' : '' ?>>Ingreso</option>
                <?php foreach (CATEGORIAS as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $categoria === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="fecha">Fecha</label>
            <input type="date" id="fecha" name="fecha" value="<?= e($fecha) ?>">
        </div>
        <button type="submit" class="btn btn-primario">Buscar</button>
        <a href="reportes.php" class="btn btn-secundario">Limpiar</a>
    </form>

    <p class="pequeno espacio-arriba">
        <?= $buscando ? count($historial) . ' resultado(s) encontrado(s)' : 'Mostrando los últimos 50 movimientos' ?>
    </p>

    <?php if (empty($historial)): ?>
        <p class="vacio"><?= $buscando ? 'No se encontraron movimientos con esos datos.' : 'Aún no hay movimientos.' ?></p>
    <?php else: ?>
        <div class="tabla-caja">
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Nombre</th>
                        <th>Categoría</th>
                        <th>Tipo</th>
                        <th class="derecha">Monto</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($historial as $m): ?>
                        <tr>
                            <td><?= e($m['fecha']) ?></td>
                            <td><?= e($m['nombre']) ?></td>
                            <td><span class="badge"><?= e($m['categoria']) ?></span></td>
                            <td>
                                <span class="badge <?= $m['tipo'] === 'Ingreso' ? 'badge-ingreso' : 'badge-gasto' ?>"><?= e($m['tipo']) ?></span>
                            </td>
                            <td class="derecha <?= $m['tipo'] === 'Ingreso' ? 'monto-ingreso' : 'monto-gasto' ?>">
                                <?= $m['tipo'] === 'Ingreso' ? '+' : '-' ?><?= dinero($m['monto']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
