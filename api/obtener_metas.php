<?php
/**
 * api/obtener_metas.php   (GET)
 * Metas de ahorro del usuario (primero las activas).
 *
 * Responde: { "ok": true, "tipos": ["Semanal","Quincenal","Mensual"],
 *   "metas": [ {id, nombre, descripcion, monto_objetivo, monto_actual, tipo,
 *               fecha_limite, completada, progreso (0-100)}, ... ] }
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';
require_once '../includes/gamificacion.php';

api_iniciar('GET');
$uid = api_requerir_sesion();

gam_estado($uid);   // deja logros y árbol al día

api_responder(200, true, 'Metas obtenidas.', [
    'tipos' => TIPOS_META,
    'metas' => metas_normalizar(metas_de($uid)),
]);
