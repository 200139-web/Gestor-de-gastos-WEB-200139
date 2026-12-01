<?php
/**
 * logros.php  -  Pantalla de logros
 * Muestra los 10 logros (bloqueados y desbloqueados), su avance y los puntos totales.
 * La lógica está en includes/gamificacion.php (la misma que usa la app Android).
 */
require_once 'includes/conexion.php';
require_once 'includes/funciones.php';
require_once 'includes/gamificacion.php';
requerir_login();

$g = gam_estado(usuario_id());
$a = $g['arbol'];

$titulo = 'Logros';
$pagina = 'logros';
include 'includes/header.php';
?>

<div class="titulo-pagina">
    <h1>🏅 Mis logros</h1>
    <p>Desbloquea logros para ganar puntos y subir de nivel financiero.</p>
</div>

<?php foreach ($g['nuevos_logros'] as $n): ?>
    <div class="alerta alerta-exito">🎉 ¡Logro desbloqueado! <?= e($n['icono']) ?> <?= e($n['nombre']) ?> (+<?= (int)$n['puntos'] ?> puntos)</div>
<?php endforeach; ?>

<div class="grid-3">
    <div class="tarjeta tarjeta-dato tarjeta-balance">
        <div class="etiqueta">Puntos totales</div>
        <div class="valor"><?= number_format($a['puntos']) ?></div>
    </div>
    <div class="tarjeta tarjeta-dato tarjeta-ingreso">
        <div class="etiqueta">Logros desbloqueados</div>
        <div class="valor verde"><?= (int)$a['logros_desbloqueados'] ?> de <?= (int)$a['logros_total'] ?></div>
    </div>
    <div class="tarjeta tarjeta-dato">
        <div class="etiqueta">Nivel financiero</div>
        <div class="valor"><?= (int)$a['nivel_financiero']['nivel'] ?> · <?= e($a['nivel_financiero']['nombre']) ?></div>
        <?php if ($a['nivel_financiero']['siguiente']): ?>
            <div class="barra-fondo"><div class="barra-relleno salud-sano" style="width: <?= (int)$a['nivel_financiero']['progreso'] ?>%"></div></div>
            <p class="pequeno">Siguiente: <?= e($a['nivel_financiero']['siguiente']) ?> (<?= (int)$a['experiencia'] ?> / <?= (int)$a['nivel_financiero']['experiencia_siguiente'] ?> XP)</p>
        <?php endif; ?>
    </div>
</div>

<div class="grid-logros">
    <?php foreach ($g['logros'] as $l): ?>
        <div class="logro <?= $l['desbloqueado'] ? 'logro-si' : 'logro-no' ?>">
            <div class="logro-icono"><?= $l['desbloqueado'] ? e($l['icono']) : '🔒' ?></div>
            <div class="logro-texto">
                <strong><?= e($l['nombre']) ?></strong>
                <p><?= e($l['descripcion']) ?></p>
                <?php if ($l['desbloqueado']): ?>
                    <span class="badge badge-ingreso">Desbloqueado · <?= e(substr($l['fecha_desbloqueo'], 0, 10)) ?></span>
                <?php else: ?>
                    <div class="barra-fondo"><div class="barra-relleno salud-preocupado" style="width: <?= (int)$l['progreso'] ?>%"></div></div>
                    <span class="pequeno">Avance: <?= (int)$l['progreso'] ?>%</span>
                <?php endif; ?>
            </div>
            <div class="logro-puntos">+<?= (int)$l['puntos'] ?></div>
        </div>
    <?php endforeach; ?>
</div>

<?php include 'includes/footer.php'; ?>
