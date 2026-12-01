<?php
/**
 * api/eliminar_ingreso.php   (POST)
 * Elimina un ingreso del usuario con sesión.
 *
 * Recibe:  { "id": 4 }
 * Responde 200 si se eliminó, o 404 si no existe.
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('POST');
$uid = api_requerir_sesion();
$id  = (int)(api_entrada()['id'] ?? 0);

if (!ingreso_por_id($uid, $id)) {
    api_responder(404, false, 'Ese ingreso no existe.');
}

eliminar_ingreso($uid, $id);

api_responder(200, true, 'Ingreso eliminado.');
