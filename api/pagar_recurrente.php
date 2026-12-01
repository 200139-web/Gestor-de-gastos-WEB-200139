<?php
/**
 * api/pagar_recurrente.php   (POST)
 * "Marcar como pagado": registra un GASTO de hoy con el monto y la categoría
 * del pago recurrente, y mueve su próxima fecha (+7 días, +15 días o +1 mes).
 *
 * Recibe:  { "id": 2 }
 * Responde 200 con el pago ya actualizado, o 404 si no existe.
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('POST');
$uid = api_requerir_sesion();
$id  = (int)(api_entrada()['id'] ?? 0);

if (!pagar_recurrente($uid, $id)) {
    api_responder(404, false, 'Ese pago recurrente no existe.');
}

api_responder(200, true, 'Pago registrado como gasto de hoy.', [
    'recurrente' => normalizar([recurrente_por_id($uid, $id)])[0],
]);
