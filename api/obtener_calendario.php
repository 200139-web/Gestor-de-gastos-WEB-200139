<?php
/**
 * api/obtener_calendario.php   (GET)
 * Movimientos de un mes para el calendario: ingresos, gastos, pagos recurrentes
 * y fechas de corte / pago de tarjetas.
 *
 * Uso:  GET obtener_calendario.php?mes=2026-11      (si no se manda "mes", usa el actual)
 * Responde: { "ok": true, "mes": "2026-11",
 *             "eventos": { "2026-11-18": [ { "tipo": "gasto", "nombre": "Tacos", "monto": 120.5,
 *                                             "detalle": "Alimentación · Débito", "pendiente": false } ] } }
 * "tipo": ingreso | gasto | recurrente | tarjeta.  "pendiente": true si todavía falta pagarlo.
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('GET');
$uid = api_requerir_sesion();
$mes = (string)(api_entrada()['mes'] ?? date('Y-m'));

if (!preg_match('/^(20\d\d|2100)-(0[1-9]|1[0-2])$/', $mes)) {
    api_responder(400, false, 'El mes debe tener el formato AAAA-MM.');
}

api_responder(200, true, 'Calendario obtenido.', [
    'mes'     => $mes,
    'eventos' => (object)eventos_del_mes($uid, $mes),   // (object): sin eventos queda {} y no []
]);
