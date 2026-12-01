<?php
/**
 * api/editar_meta.php   (POST)
 * Edita nombre, descripción, objetivo, tipo y fecha límite de una meta.
 * Lo ya ahorrado se conserva.
 *
 * Recibe: { "id": 3, "nombre": ..., "descripcion": ..., "monto_objetivo": ..., "tipo": ..., "fecha_limite": ... }
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';
require_once '../includes/gamificacion.php';

api_iniciar('POST');
$uid     = api_requerir_sesion();
$entrada = api_entrada();
$id      = (int)($entrada['id'] ?? 0);

if (!meta_por_id($uid, $id)) {
    api_responder(404, false, 'Esa meta no existe.');
}

$resultado = validar_meta($entrada);
if (!empty($resultado['errores'])) {
    api_responder(400, false, 'Hay datos no válidos.', ['errores' => $resultado['errores']]);
}

guardar_meta($uid, $resultado['datos'], $id);

api_responder(200, true, 'Meta actualizada.', [
    'meta' => metas_normalizar([meta_por_id($uid, $id)])[0],
]);
