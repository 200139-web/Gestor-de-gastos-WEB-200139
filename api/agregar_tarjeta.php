<?php
/**
 * api/agregar_tarjeta.php   (POST)
 * Guarda una tarjeta nueva. Lo que se guarda aquí se ve en la web.
 *
 * Recibe (sin "id"):
 *   { "nombre_tarjeta": "BBVA Azul", "banco": "BBVA", "tipo": "Crédito", "ultimos_digitos": "1234", "fecha_corte": 15, "fecha_pago": 5, "color": "#1D4ED8" }
 * Responde 201 con el registro guardado, o 400 con la lista "errores".
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('POST');
$uid = api_requerir_sesion();

$resultado = validar_tarjeta(api_entrada());   // las mismas reglas que la web

if (!empty($resultado['errores'])) {
    api_responder(400, false, 'Hay datos no válidos.', ['errores' => $resultado['errores']]);
}

$id = guardar_tarjeta($uid, $resultado['datos']);

api_responder(201, true, 'Tarjeta guardada.', [
    'tarjeta' => normalizar([tarjeta_por_id($uid, $id)])[0],
]);
