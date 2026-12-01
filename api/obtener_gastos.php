<?php
/**
 * api/obtener_gastos.php   (GET)
 * Devuelve los gastos del usuario con sesión (token en Authorization).
 *
 * Responde: { "ok": true, "total": 250.5,
 *             "categorias": ["Alimentación", ...],
 *             "tipos_pago": ["Débito", "Crédito", "Efectivo", "Transferencia"],
 *             "gastos": [ {id, nombre, categoria, monto, fecha, descripcion, tipo_pago,
 *                          comprobante_id (id de su foto, o null)}, ... ] }
 * "categorias" sirve para llenar la lista desplegable de la app.
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('GET');
$uid = api_requerir_sesion();

api_responder(200, true, 'Gastos obtenidos.', [
    'total'      => total_de('gastos', $uid),
    'categorias' => CATEGORIAS,
    'tipos_pago' => TIPOS_PAGO_GASTO,
    'gastos'     => normalizar(gastos_de($uid)),
]);
