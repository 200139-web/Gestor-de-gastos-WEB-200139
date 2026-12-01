<?php
/**
 * api/ver_imagen.php   (GET)
 * Devuelve la foto de un comprobante (image/jpeg).
 * Requiere el token: así solo el dueño del gasto puede ver su foto.
 *
 * Uso:  GET ver_imagen.php?id=7      (el id sale de "comprobante_id" en obtener_gastos.php)
 * Si no existe responde 404 en JSON.
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('GET');
$uid         = api_requerir_sesion();
$comprobante = comprobante_por_id($uid, (int)(api_entrada()['id'] ?? 0));

if (!$comprobante) {
    api_responder(404, false, 'Ese comprobante no existe.');
}

enviar_comprobante($comprobante);   // envía la imagen y termina
