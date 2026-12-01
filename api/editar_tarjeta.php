<?php
/**
 * api/editar_tarjeta.php   (POST)
 * Edita una tarjeta del usuario con sesión.
 *
 * Recibe (con "id"):
 *   { "id": 1, "nombre_tarjeta": "BBVA Azul", "banco": "BBVA", "tipo": "Crédito", "ultimos_digitos": "1234", "fecha_corte": 15, "fecha_pago": 5, "color": "#1D4ED8" }
 * Responde 200 con el registro actualizado, 400 con "errores", o 404 si no existe.
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('POST');
$uid = api_requerir_sesion();
$d   = api_entrada();
$id  = (int)($d['id'] ?? 0);

// Buscamos con el usuario: nadie puede editar datos de otra persona
if (!tarjeta_por_id($uid, $id)) {
    api_responder(404, false, 'Esa tarjeta no existe.');
}

$resultado = validar_tarjeta($d);

if (!empty($resultado['errores'])) {
    api_responder(400, false, 'Hay datos no válidos.', ['errores' => $resultado['errores']]);
}

guardar_tarjeta($uid, $resultado['datos'], $id);

api_responder(200, true, 'Tarjeta actualizada.', [
    'tarjeta' => normalizar([tarjeta_por_id($uid, $id)])[0],
]);
