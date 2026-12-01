<?php
/**
 * api/agregar_meta.php   (POST)
 * Crea una meta de ahorro (empieza en $0 ahorrado).
 *
 * Recibe: { "nombre": "Laptop", "descripcion": "Gamer", "monto_objetivo": 25000,
 *           "tipo": "Mensual", "fecha_limite": "2027-03-01" }
 * Responde 201 con la meta, o 400 con la lista "errores".
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';
require_once '../includes/gamificacion.php';

api_iniciar('POST');
$uid = api_requerir_sesion();

$resultado = validar_meta(api_entrada());
if (!empty($resultado['errores'])) {
    api_responder(400, false, 'Hay datos no válidos.', ['errores' => $resultado['errores']]);
}

$id = guardar_meta($uid, $resultado['datos']);

api_responder(201, true, 'Meta guardada.', [
    'meta' => metas_normalizar([meta_por_id($uid, $id)])[0],
]);
