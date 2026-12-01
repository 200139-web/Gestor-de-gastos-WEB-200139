<?php
/**
 * includes/arbol_tarjeta.php
 * Sección "Mi Árbol Financiero" del dashboard (se incluye con una sola línea).
 * Muestra el árbol, su nivel, salud, puntos, logros, meta activa y próximo logro.
 * Usa gam_estado() (includes/gamificacion.php): lo mismo que muestra la app.
 */
require_once __DIR__ . '/gamificacion.php';

$g = gam_estado(usuario_id());
$a = $g['arbol'];
$meta = $g['meta_activa'];
$prox = $g['proximo_logro'];
?>
<?php foreach ($g['nuevos_logros'] as $n): ?>
    <div class="alerta alerta-exito">🎉 ¡Logro desbloqueado! <?= e($n['icono']) ?> <?= e($n['nombre']) ?> (+<?= (int)$n['puntos'] ?> puntos)</div>
<?php endforeach; ?>

<div class="tarjeta arbol-seccion">
    <h2>🌳 Mi Árbol Financiero · Pesoberto</h2>

    <div class="arbol-grid">
        <div class="arbol-imagen">
            <?= arbol_svg($a['nivel'], $a['estado']['clave'], 190) ?>
            <div class="arbol-nombre"><?= e($a['emoji']) ?> Nivel <?= (int)$a['nivel'] ?> · <?= e($a['nombre']) ?></div>
        </div>

        <div class="arbol-datos">
            <div class="arbol-mensaje"><?= e($a['mensaje']) ?></div>

            <div class="barra-etiqueta">
                <span>Salud: <?= e($a['estado']['emoji']) ?> <?= e($a['estado']['nombre']) ?></span>
                <strong><?= (int)$a['salud'] ?>%</strong>
            </div>
            <div class="barra-fondo"><div class="barra-relleno salud-<?= e($a['estado']['clave']) ?>" style="width: <?= (int)$a['salud'] ?>%"></div></div>

            <ul class="lista-resumen">
                <li><span>Nivel financiero</span> <strong><?= (int)$a['nivel_financiero']['nivel'] ?> · <?= e($a['nivel_financiero']['nombre']) ?></strong></li>
                <li><span>Puntos totales</span> <strong><?= number_format($a['puntos']) ?></strong></li>
                <li><span>Logros desbloqueados</span> <strong><a href="logros.php"><?= (int)$a['logros_desbloqueados'] ?> de <?= (int)$a['logros_total'] ?></a></strong></li>
                <li><span>Ahorrado (ingresos − gastos)</span> <strong><?= dinero($a['ahorro']) ?></strong></li>
                <?php if ($a['siguiente_nivel']): ?>
                    <li><span>Para ser <?= e($a['siguiente_nivel']['nombre']) ?></span> <strong>faltan <?= dinero($a['siguiente_nivel']['falta']) ?></strong></li>
                <?php endif; ?>
            </ul>
        </div>

        <div class="arbol-datos">
            <h3>🎯 Meta activa</h3>
            <?php if ($meta): ?>
                <div class="barra-etiqueta"><span><?= e($meta['nombre']) ?></span><strong><?= (int)$meta['progreso'] ?>%</strong></div>
                <div class="barra-fondo"><div class="barra-relleno salud-sano" style="width: <?= (int)$meta['progreso'] ?>%"></div></div>
                <p class="pequeno"><?= dinero($meta['monto_actual']) ?> de <?= dinero($meta['monto_objetivo']) ?> · hasta <?= e($meta['fecha_limite']) ?></p>
            <?php else: ?>
                <p class="pequeno">No tienes una meta activa. <a href="metas.php">Crea una</a>.</p>
            <?php endif; ?>

            <h3 class="espacio-arriba">🏅 Próximo logro</h3>
            <?php if ($prox): ?>
                <div class="barra-etiqueta"><span><?= e($prox['icono']) ?> <?= e($prox['nombre']) ?></span><strong><?= (int)$prox['progreso'] ?>%</strong></div>
                <div class="barra-fondo"><div class="barra-relleno salud-preocupado" style="width: <?= (int)$prox['progreso'] ?>%"></div></div>
                <p class="pequeno"><?= e($prox['descripcion']) ?> (+<?= (int)$prox['puntos'] ?> puntos)</p>
            <?php else: ?>
                <p class="pequeno">¡Desbloqueaste todos los logros! 🎖</p>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($a['motivos'])): ?>
        <details class="arbol-motivos">
            <summary>¿Por qué está así la salud de mi árbol?</summary>
            <ul>
                <?php foreach ($a['motivos'] as $m): ?><li><?= e($m) ?></li><?php endforeach; ?>
            </ul>
        </details>
    <?php endif; ?>
</div>
