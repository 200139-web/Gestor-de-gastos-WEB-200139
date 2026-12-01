<?php
/**
 * api/obtener_recurrentes.php   (GET)
 * Devuelve los pagos recurrentes del usuario, el más próximo primero.
 *
 * Responde: { "ok": true,
 *             "frecuencias": ["Semanal", "Quincenal", "Mensual"],
 *             "recurrentes": [ {id, nombre, frecuencia, monto, proxima_fecha, categoria, recordatorio}, ... ] }
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('GET');
$uid = api_requerir_sesion();

api_responder(200, true, 'Pagos recurrentes obtenidos.', [
    'frecuencias' => FRECUENCIAS_PAGO,
    'recurrentes' => normalizar(recurrentes_de($uid)),
]);
