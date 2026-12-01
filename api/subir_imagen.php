<?php
/**
 * api/subir_imagen.php   (POST, multipart/form-data)
 * Sube la foto (ticket, factura o comprobante) de un gasto.
 *
 * Campos del formulario:
 *   gasto_id  -> id del gasto
 *   imagen    -> archivo .jpg (la app convierte a JPG antes de enviar)
 *
 * El archivo se guarda en uploads/comprobantes/ y en MySQL solo se guarda la ruta.
 * Cada gasto tiene un solo comprobante: si ya tenía uno, se reemplaza.
 * Responde 201 con { "comprobante_id": 7 }.
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('POST');
$uid = api_requerir_sesion();

// Si la imagen pesa más que el límite de PHP, el formulario llega vacío
if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    api_responder(413, false, 'La imagen es demasiado grande.');
}

$gasto_id = (int)($_POST['gasto_id'] ?? 0);

if (!gasto_por_id($uid, $gasto_id)) {
    api_responder(404, false, 'Ese gasto no existe.');
}

$resultado = guardar_comprobante($uid, $gasto_id, $_FILES['imagen'] ?? []);

if (!empty($resultado['errores'])) {
    api_responder(400, false, 'No se pudo guardar la imagen.', ['errores' => $resultado['errores']]);
}

api_responder(201, true, 'Comprobante guardado.', ['comprobante_id' => $resultado['id']]);
