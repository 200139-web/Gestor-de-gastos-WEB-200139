<?php
/**
 * api/agregar_gasto.php   (POST)
 * Guarda un gasto nuevo. Lo que se guarda aquí se ve en la web.
 *
 * Recibe (sin "id"):
 *   { "nombre": "Tacos", "categoria": "Alimentación", "monto": 120.5, "fecha": "2026-11-18", "descripcion": "Cena", "tipo_pago": "Débito" }
 * Responde 201 con el registro guardado, o 400 con la lista "errores".
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('POST');
$uid = api_requerir_sesion();

$resultado = validar_gasto(api_entrada());   // las mismas reglas que la web

if (!empty($resultado['errores'])) {
    api_responder(400, false, 'Hay datos no válidos.', ['errores' => $resultado['errores']]);
}

$id = guardar_gasto($uid, $resultado['datos']);

api_responder(201, true, 'Gasto guardado.', [
    'gasto' => normalizar([gasto_por_id($uid, $id)])[0],
]);
