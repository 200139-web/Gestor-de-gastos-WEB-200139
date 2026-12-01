<?php
/**
 * api/aportar_meta.php   (POST)
 * Suma dinero ahorrado a una meta. Si con eso se completa, responde con
 * "celebracion" (solo la primera vez) y los logros que se desbloquearon.
 *
 * Recibe: { "id": 3, "monto": 500 }
 * Responde: { "ok": true, "meta": {...}, "celebracion": {mensaje, puntos, detalle} | null,
 *             "nuevos_logros": [...], "arbol": {...} }
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';
require_once '../includes/gamificacion.php';

api_iniciar('POST');
$uid     = api_requerir_sesion();
$entrada = api_entrada();
$id      = (int)($entrada['id'] ?? 0);

$meta = meta_por_id($uid, $id);
if (!$meta) {
    api_responder(404, false, 'Esa meta no existe.');
}

$monto = monto_valido($entrada['monto'] ?? '');
if ($monto === false) {
    api_responder(400, false, 'Hay datos no válidos.', ['errores' => ['El monto debe ser un número mayor que cero.']]);
}

$se_completo = abonar_meta($uid, $id, $monto);
$estado      = gam_estado($uid);

$celebracion = $se_completo
    ? ['mensaje' => '🎉 Felicidades, completaste tu meta.', 'puntos' => PUNTOS_META, 'detalle' => 'Tu árbol creció.']
    : null;

api_responder(200, true, $se_completo ? 'Meta completada.' : 'Abono guardado.', [
    'meta'          => metas_normalizar([meta_por_id($uid, $id)])[0],
    'celebracion'   => $celebracion,
    'nuevos_logros' => $estado['nuevos_logros'],
    'arbol'         => $estado['arbol'],
]);
