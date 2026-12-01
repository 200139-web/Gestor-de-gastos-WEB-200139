<?php
/**
 * api/obtener_logros.php   (GET)
 * Los 10 logros del sistema, con cuáles están desbloqueados y su avance.
 *
 * Responde: { "ok": true, "puntos": 450, "desbloqueados": 3, "total": 10,
 *   "logros": [ {id, clave, nombre, descripcion, puntos, icono, desbloqueado,
 *                fecha_desbloqueo|null, progreso (0-100)}, ... ],
 *   "nuevos_logros": [ ...los que se desbloquearon justo ahora ] }
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';
require_once '../includes/gamificacion.php';

api_iniciar('GET');
$uid = api_requerir_sesion();

$estado = gam_estado($uid);

api_responder(200, true, 'Logros obtenidos.', [
    'puntos'        => $estado['arbol']['puntos'],
    'desbloqueados' => $estado['arbol']['logros_desbloqueados'],
    'total'         => $estado['arbol']['logros_total'],
    'logros'        => $estado['logros'],
    'nuevos_logros' => $estado['nuevos_logros'],
]);
