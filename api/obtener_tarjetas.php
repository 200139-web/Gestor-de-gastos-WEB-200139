<?php
/**
 * api/obtener_tarjetas.php   (GET)
 * Devuelve las tarjetas del usuario.
 * "fecha_corte" y "fecha_pago" son el DÍA DEL MES (1 a 31); en tarjetas de débito vienen null.
 *
 * Responde: { "ok": true, "tarjetas": [ {id, nombre_tarjeta, banco, tipo, ultimos_digitos,
 *                                         fecha_corte, fecha_pago, color}, ... ] }
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('GET');
$uid = api_requerir_sesion();

api_responder(200, true, 'Tarjetas obtenidas.', [
    'tarjetas' => normalizar(tarjetas_de($uid)),
]);
