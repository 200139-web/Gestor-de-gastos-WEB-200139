<?php
/**
 * comprobante.php?id=7  -  Muestra la foto de un comprobante en la web
 *
 * Las fotos NO se pueden abrir directamente por su ruta (la carpeta
 * uploads/ está bloqueada). Siempre pasan por aquí, donde se comprueba
 * que haya sesión y que el comprobante sea del usuario.
 */
require_once 'includes/conexion.php';
require_once 'includes/funciones.php';
requerir_login();

$comprobante = comprobante_por_id(usuario_id(), (int)($_GET['id'] ?? 0));

if (!$comprobante) {
    http_response_code(404);
    exit('Ese comprobante no existe.');
}

enviar_comprobante($comprobante);   // envía la imagen y termina
