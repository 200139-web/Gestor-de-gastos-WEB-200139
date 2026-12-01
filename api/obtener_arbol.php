<?php
/**
 * api/obtener_arbol.php   (GET)
 * Estado del árbol financiero "Pesoberto" del usuario con sesión.
 * Recalcula todo en el servidor (logros, salud, puntos, niveles), así que
 * la web y la app siempre muestran lo mismo.
 *
 * Responde: { "ok": true,
 *   "arbol": { nivel, nombre, emoji, salud, estado:{clave,nombre,emoji,imagen}, mensaje,
 *              motivos:[...], ahorro, siguiente_nivel:{nombre,ahorro_minimo,falta}|null,
 *              puntos, experiencia, nivel_financiero:{nivel,nombre,progreso,siguiente,experiencia_siguiente},
 *              logros_desbloqueados, logros_total },
 *   "meta_activa": {meta}|null, "proximo_logro": {logro}|null, "nuevos_logros": [...] }
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';
require_once '../includes/gamificacion.php';

api_iniciar('GET');
$uid = api_requerir_sesion();

$estado = gam_estado($uid);

api_responder(200, true, 'Árbol obtenido.', [
    'arbol'         => $estado['arbol'],
    'meta_activa'   => $estado['meta_activa'],
    'proximo_logro' => $estado['proximo_logro'],
    'nuevos_logros' => $estado['nuevos_logros'],
]);
