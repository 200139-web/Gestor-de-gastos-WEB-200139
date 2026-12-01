<?php
/**
 * api/eliminar_gasto.php   (POST)
 * Elimina un gasto del usuario con sesión.
 *
 * Recibe:  { "id": 4 }
 * Responde 200 si se eliminó, o 404 si no existe.
 * Si el gasto tenía foto (comprobante), también se borra.
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('POST');
$uid = api_requerir_sesion();
$id  = (int)(api_entrada()['id'] ?? 0);

if (!gasto_por_id($uid, $id)) {
    api_responder(404, false, 'Ese gasto no existe.');
}

eliminar_gasto($uid, $id);

api_responder(200, true, 'Gasto eliminado.');
