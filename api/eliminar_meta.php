<?php
/**
 * api/eliminar_meta.php   (POST)
 * Elimina una meta del usuario.
 *
 * Recibe: { "id": 3 }
 * Responde 200, o 404 si no existe.
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';
require_once '../includes/gamificacion.php';

api_iniciar('POST');
$uid = api_requerir_sesion();
$id  = (int)(api_entrada()['id'] ?? 0);

if (!meta_por_id($uid, $id)) {
    api_responder(404, false, 'Esa meta no existe.');
}

eliminar_meta($uid, $id);

api_responder(200, true, 'Meta eliminada.');
