<?php
/**
 * api/agregar_ingreso.php   (POST)
 * Guarda un ingreso nuevo. Lo que se guarda aquí se ve en la web.
 *
 * Recibe (sin "id"):
 *   { "nombre": "Sueldo", "monto": 8000, "fecha": "2026-11-18", "descripcion": "Quincena", "frecuencia": "Quincenal" }
 * Responde 201 con el registro guardado, o 400 con la lista "errores".
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('POST');
$uid = api_requerir_sesion();

$resultado = validar_ingreso(api_entrada());   // las mismas reglas que la web

if (!empty($resultado['errores'])) {
    api_responder(400, false, 'Hay datos no válidos.', ['errores' => $resultado['errores']]);
}

$id = guardar_ingreso($uid, $resultado['datos']);

api_responder(201, true, 'Ingreso guardado.', [
    'ingreso' => normalizar([ingreso_por_id($uid, $id)])[0],
]);
