<?php
/**
 * api/editar_ingreso.php   (POST)
 * Edita un ingreso del usuario con sesión.
 *
 * Recibe (con "id"):
 *   { "id": 4, "nombre": "Sueldo", "monto": 8000, "fecha": "2026-11-18", "descripcion": "Quincena", "frecuencia": "Quincenal" }
 * Responde 200 con el registro actualizado, 400 con "errores", o 404 si no existe.
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('POST');
$uid = api_requerir_sesion();
$d   = api_entrada();
$id  = (int)($d['id'] ?? 0);

// Buscamos con el usuario: nadie puede editar datos de otra persona
if (!ingreso_por_id($uid, $id)) {
    api_responder(404, false, 'Ese ingreso no existe.');
}

$resultado = validar_ingreso($d);

if (!empty($resultado['errores'])) {
    api_responder(400, false, 'Hay datos no válidos.', ['errores' => $resultado['errores']]);
}

guardar_ingreso($uid, $resultado['datos'], $id);

api_responder(200, true, 'Ingreso actualizado.', [
    'ingreso' => normalizar([ingreso_por_id($uid, $id)])[0],
]);
