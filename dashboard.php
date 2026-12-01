<?php
/**
 * dashboard.php  -  Pantalla principal
 * Muestra: total de ingresos, total de gastos, balance, resumen rápido,
 * últimos movimientos y la gráfica (Chart.js) de ingresos vs gastos.
 */
require_once 'includes/conexion.php';
require_once 'includes/funciones.php';
requerir_login();

$uid = usuario_id();

// Totales (los suma MySQL con SUM)
$total_ingresos = total_de('ingresos', $uid);
$total_gastos   = total_de('gastos', $uid);
$balance        = $total_ingresos - $total_gastos;

// Resumen rápido: este mes
$desde_mes     = date('Y-m-01');
$hasta_mes     = date('Y-m-t');
$ingresos_mes  = total_de('ingresos', $uid, $desde_mes, $hasta_mes);
$gastos_mes    = total_de('gastos', $uid, $desde_mes, $hasta_mes);

// Categoría en la que más se gasta
$por_categoria = gastos_por_categoria($uid);
arsort($por_categoria);                       // de mayor a menor
$cat_top       = key($por_categoria);         // primera = la mayor
$monto_top     = current($por_categoria);

// Alertas importantes (saldo bajo, presupuesto, gastos hormiga, sobreendeudamiento)
$alertas    = alertas_de($uid);

// Últimos 5 movimientos y próximos 3 pagos recurrentes
$ultimos    = movimientos($uid, '', '', '', 5);
$proximos   = recurrentes_de($uid, 3);

$titulo     = 'Dashboard';
$pagina     = 'dashboard';
$usar_chart = true; // el footer cargará Chart.js
include 'includes/header.php';
?>

<div class="titulo-pagina">
    <h1>Hola, <?= e($_SESSION['usuario_nombre']) ?> 👋</h1>
    <p>Así van tus finanzas hasta hoy.</p>
</div>

<!-- Tres tarjetas con los totales -->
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
        <div class="etiqueta">Balance actual</div>
        <div class="valor <?= $balance < 0 ? 'rojo' : '' ?>"><?= dinero($balance) ?></div>
    </div>
</div>

<!-- Alertas: la misma lógica que usa la app Android (alertas_de en funciones.php) -->
<?php foreach ($alertas as $a): ?>
    <div class="alerta alerta-<?= $a['nivel'] === 'peligro' ? 'error' : 'aviso' ?>">
        <?= $a['nivel'] === 'peligro' ? '⚠️' : '💡' ?> <?= e($a['mensaje']) ?>
    </div>
<?php endforeach; ?>

<!-- Módulo de gamificación: Mi Árbol Financiero (includes/arbol_tarjeta.php) -->
<?php include 'includes/arbol_tarjeta.php'; ?>

<div class="grid-2">
    <!-- Gráfica: los valores viajan al JavaScript con atributos data- -->
    <div class="tarjeta">
        <h2>Dinero ingresado vs gastado</h2>
        <div class="grafica-caja">
            <canvas id="grafica"
                    data-ingresos="<?= e($total_ingresos) ?>"
                    data-gastos="<?= e($total_gastos) ?>"></canvas>
        </div>
    </div>

    <!-- Resumen rápido -->
    <div class="tarjeta">
        <h2>Resumen rápido</h2>
        <ul class="lista-resumen">
            <li><span>Ingresos de este mes</span> <strong class="verde"><?= dinero($ingresos_mes) ?></strong></li>
            <li><span>Gastos de este mes</span>   <strong class="rojo"><?= dinero($gastos_mes) ?></strong></li>
            <li><span>Balance del mes</span>      <strong class="<?= ($ingresos_mes - $gastos_mes) < 0 ? 'rojo' : '' ?>"><?= dinero($ingresos_mes - $gastos_mes) ?></strong></li>
            <li>
                <span>Donde más gastas</span>
                <strong><?= $monto_top > 0 ? e($cat_top) . ' (' . dinero($monto_top) . ')' : 'Sin gastos aún' ?></strong>
            </li>
        </ul>

        <h2 class="espacio-arriba">Próximos pagos</h2>
        <?php if (empty($proximos)): ?>
            <p class="pequeno">No tienes pagos recurrentes. <a href="recurrentes.php">Agrega uno</a>.</p>
        <?php else: ?>
            <ul class="lista-resumen">
                <?php foreach ($proximos as $p): ?>
                    <li><span><?= e($p['nombre']) ?> · <?= e($p['proxima_fecha']) ?></span> <strong class="rojo"><?= dinero($p['monto']) ?></strong></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<!-- Últimos movimientos -->
<div class="tarjeta">
    <h2>Últimos movimientos</h2>

    <?php if (empty($ultimos)): ?>
        <p class="vacio">Aún no tienes movimientos. ¡Registra tu primer <a href="ingresos.php">ingreso</a> o <a href="gastos.php">gasto</a>!</p>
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
                    <?php foreach ($ultimos as $m): ?>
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
