<?php
/**
 * api/editar_recurrente.php   (POST)
 * Edita un pago recurrente del usuario con sesión.
 *
 * Recibe (con "id"):
 *   { "id": 2, "nombre": "Netflix", "frecuencia": "Mensual", "monto": 219, "proxima_fecha": "2026-12-05", "categoria": "Entretenimiento", "recordatorio": true }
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
if (!recurrente_por_id($uid, $id)) {
    api_responder(404, false, 'Ese recurrente no existe.');
}

$resultado = validar_recurrente($d);

if (!empty($resultado['errores'])) {
    api_responder(400, false, 'Hay datos no válidos.', ['errores' => $resultado['errores']]);
}

guardar_recurrente($uid, $resultado['datos'], $id);

api_responder(200, true, 'Pago recurrente actualizado.', [
    'recurrente' => normalizar([recurrente_por_id($uid, $id)])[0],
]);
