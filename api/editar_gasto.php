<?php
/**
 * api/editar_gasto.php   (POST)
 * Edita un gasto del usuario con sesión.
 *
 * Recibe (con "id"):
 *   { "id": 4, "nombre": "Tacos", "categoria": "Alimentación", "monto": 120.5, "fecha": "2026-11-18", "descripcion": "Cena", "tipo_pago": "Débito" }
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
if (!gasto_por_id($uid, $id)) {
    api_responder(404, false, 'Ese gasto no existe.');
}

$resultado = validar_gasto($d);

if (!empty($resultado['errores'])) {
    api_responder(400, false, 'Hay datos no válidos.', ['errores' => $resultado['errores']]);
}

guardar_gasto($uid, $resultado['datos'], $id);

api_responder(200, true, 'Gasto actualizado.', [
    'gasto' => normalizar([gasto_por_id($uid, $id)])[0],
]);
