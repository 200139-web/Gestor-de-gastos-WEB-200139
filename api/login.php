<?php
/**
 * api/login.php   (POST)
 * Inicia sesión desde la app Android.
 *
 * Recibe (JSON o formulario):  { "usuario": "ana_lopez", "password": "secreto1" }
 *   - "usuario" puede ser el nombre de usuario o el correo.
 * Responde: { "ok": true, "token": "...", "usuario": { id, nombre, usuario, correo } }
 *   - La app guarda el "token" y lo manda en las demás peticiones:
 *       Authorization: Bearer <token>
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('POST');
$d = api_entrada();

$identificador = texto($d, 'usuario');
$password      = is_string($d['password'] ?? null) ? $d['password'] : '';

if ($identificador === '' || $password === '') {
    api_responder(400, false, 'Escribe tu usuario y tu contraseña.');
}

$usuario = autenticar($identificador, $password);

if (!$usuario) {
    api_responder(401, false, 'Usuario o contraseña incorrectos.');
}

$token = api_iniciar_sesion($usuario);

api_responder(200, true, 'Sesión iniciada.', [
    'token'   => $token,
    'usuario' => usuario_por_id((int)$usuario['id']),
]);
