<?php
/**
 * api/agregar_recurrente.php   (POST)
 * Guarda un pago recurrente nuevo. Lo que se guarda aquí se ve en la web.
 *
 * Recibe (sin "id"):
 *   { "nombre": "Netflix", "frecuencia": "Mensual", "monto": 219, "proxima_fecha": "2026-12-05", "categoria": "Entretenimiento", "recordatorio": true }
 * Responde 201 con el registro guardado, o 400 con la lista "errores".
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('POST');
$uid = api_requerir_sesion();

$resultado = validar_recurrente(api_entrada());   // las mismas reglas que la web

if (!empty($resultado['errores'])) {
    api_responder(400, false, 'Hay datos no válidos.', ['errores' => $resultado['errores']]);
}

$id = guardar_recurrente($uid, $resultado['datos']);

api_responder(201, true, 'Pago recurrente guardado.', [
    'recurrente' => normalizar([recurrente_por_id($uid, $id)])[0],
]);
