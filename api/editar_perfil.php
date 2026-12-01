<?php
/**
 * api/editar_perfil.php   (POST)
 * Cambia el nombre completo y el nombre de usuario.
 * El correo NO se puede cambiar: si la app lo manda, se ignora.
 *
 * Recibe:  { "nombre": "Ana María López", "usuario": "ana_m" }
 * Responde 200 con el usuario actualizado, o 400 con la lista "errores".
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('POST');
$uid = api_requerir_sesion();

$errores = actualizar_perfil($uid, api_entrada());   // las mismas reglas que la web

if (!empty($errores)) {
    api_responder(400, false, 'Hay datos no válidos.', ['errores' => $errores]);
}

api_responder(200, true, 'Perfil actualizado.', ['usuario' => usuario_por_id($uid)]);
