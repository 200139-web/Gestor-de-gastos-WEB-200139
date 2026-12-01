<?php
/**
 * api/obtener_ingresos.php   (GET)
 * Devuelve los ingresos del usuario con sesión (token en Authorization).
 *
 * Responde: { "ok": true, "total": 5000, "frecuencias": ["Único", ...],
 *             "ingresos": [ {id, nombre, monto, fecha, descripcion, frecuencia}, ... ] }
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('GET');
$uid = api_requerir_sesion();

api_responder(200, true, 'Ingresos obtenidos.', [
    'total'       => total_de('ingresos', $uid),
    'frecuencias' => FRECUENCIAS_INGRESO,
    'ingresos'    => normalizar(ingresos_de($uid)),
]);
