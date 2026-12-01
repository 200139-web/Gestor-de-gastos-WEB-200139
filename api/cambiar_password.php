<?php
/**
 * api/cambiar_password.php   (POST)
 * Cambia la contraseña del usuario.
 *
 * Recibe:  { "password_actual": "secreto1", "password_nueva": "otraClave9" }
 * Responde 200 si se cambió, o 400 con la lista "errores"
 * (por ejemplo, si la contraseña actual no es correcta).
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('POST');
$uid = api_requerir_sesion();
$d   = api_entrada();

$actual = is_string($d['password_actual'] ?? null) ? $d['password_actual'] : '';
$nueva  = is_string($d['password_nueva'] ?? null)  ? $d['password_nueva']  : '';

$errores = cambiar_password($uid, $actual, $nueva);

if (!empty($errores)) {
    api_responder(400, false, 'No se pudo cambiar la contraseña.', ['errores' => $errores]);
}

api_responder(200, true, 'Contraseña actualizada.');
