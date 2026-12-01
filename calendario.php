<?php
/**
 * calendario.php  -  Vista de calendario del mes
 *
 * PHP dibuja la cuadrícula del mes y junta los movimientos de cada día
 * (eventos_del_mes). Esos movimientos viajan al JavaScript en un
 * atributo data-eventos (en formato JSON). Cuando el usuario toca un
 * día, el JavaScript muestra los movimientos de esa fecha en el panel.
 *
 * Se navega entre meses con ?mes=AAAA-MM
 */
require_once 'includes/conexion.php';
require_once 'includes/funciones.php';
requerir_login();

/* ---------------- 1. ¿QUÉ MES MOSTRAMOS? ---------------- */
$mes = $_GET['mes'] ?? date('Y-m');
if (!preg_match('/^(20\d\d|2100)-(0[1-9]|1[0-2])$/', $mes)) {
    $mes = date('Y-m'); // si el dato no es válido, usamos el mes actual
}

$primer_dia    = new DateTime($mes . '-01');
$dias_del_mes  = (int)$primer_dia->format('t');   // cuántos días tiene el mes
$huecos        = (int)$primer_dia->format('w');   // 0 = el mes empieza en domingo

$mes_anterior  = (clone $primer_dia)->modify('-1 month')->format('Y-m');
$mes_siguiente = (clone $primer_dia)->modify('+1 month')->format('Y-m');

$nombres_meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio',
                  'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
$titulo_mes    = $nombres_meses[(int)$primer_dia->format('n') - 1] . ' ' . $primer_dia->format('Y');

/* ---------------- 2. MOVIMIENTOS DEL MES, AGRUPADOS POR FECHA ---------------- */
$eventos = eventos_del_mes(usuario_id(), $mes);

$titulo = 'Calendario';
$pagina = 'calendario';
include 'includes/header.php';
?>

<div class="titulo-pagina">
    <h1>Calendario</h1>
    <p>Toca un día para ver sus movimientos.</p>
</div>

<!-- data-eventos lleva todos los movimientos del mes al JavaScript -->
<div class="grid-2 grid-calendario" id="calendario"
     data-eventos="<?= e(json_encode($eventos, JSON_UNESCAPED_UNICODE)) ?>">

    <!-- Cuadrícula del mes -->
    <div class="tarjeta">
        <div class="cal-nav">
            <a class="btn btn-secundario btn-chico" href="calendario.php?mes=<?= e($mes_anterior) ?>">← Anterior</a>
            <h2><?= e($titulo_mes) ?></h2>
            <a class="btn btn-secundario btn-chico" href="calendario.php?mes=<?= e($mes_siguiente) ?>">Siguiente →</a>
        </div>

        <div class="cal-grid">
            <!-- Nombres de los días de la semana -->
            <?php foreach (['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'] as $nombre_dia): ?>
                <div class="cal-semana"><?= $nombre_dia ?></div>
            <?php endforeach; ?>

            <!-- Espacios vacíos antes del día 1 -->
            <?php for ($h = 0; $h < $huecos; $h++): ?>
                <div class="dia-vacio"></div>
            <?php endfor; ?>

            <!-- Un botón por cada día del mes -->
            <?php for ($d = 1; $d <= $dias_del_mes; $d++):
                $fecha = sprintf('%s-%02d', $mes, $d);
                $clase = 'dia' . ($fecha === date('Y-m-d') ? ' hoy' : '');
                // ¿Qué tipos de movimiento hay ese día? (para los puntitos de color)
                $tipos = array_unique(array_column($eventos[$fecha] ?? [], 'tipo'));
            ?>
                <button type="button" class="<?= $clase ?>" data-fecha="<?= $fecha ?>">
                    <span><?= $d ?></span>
                    <span class="puntos">
                        <?php foreach ($tipos as $tipo): ?>
                            <span class="punto punto-<?= e($tipo) ?>"></span>
                        <?php endforeach; ?>
                    </span>
                </button>
            <?php endfor; ?>
        </div>

        <div class="leyenda">
            <span><span class="punto punto-ingreso"></span>Ingreso</span>
            <span><span class="punto punto-gasto"></span>Gasto</span>
            <span><span class="punto punto-recurrente"></span>Pago recurrente</span>
            <span><span class="punto punto-tarjeta"></span>Tarjeta (corte / pago)</span>
        </div>
    </div>

    <!-- Panel con el detalle del día seleccionado (lo llena el JavaScript) -->
    <div class="tarjeta">
        <h2 id="detalle-titulo">Selecciona un día</h2>
        <ul id="detalle-lista" class="lista-movs"></ul>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
