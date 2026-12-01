<?php
/**
 * api/registro.php   (POST)
 * Crea una cuenta desde la app Android.
 *
 * Recibe:  { "nombre": "Ana López", "usuario": "ana_lopez",
 *            "correo": "ana@correo.com", "password": "secreto1" }
 * Responde 201 con el usuario creado. Después la app debe llamar a login.php.
 * Si algo no es válido responde 400 con la lista "errores".
 */
define('ES_API', true);
require_once '../includes/conexion.php';
require_once '../includes/funciones.php';

api_iniciar('POST');

$resultado = validar_registro(api_entrada());   // las mismas reglas que la web

if (!empty($resultado['errores'])) {
    api_responder(400, false, 'Hay datos no válidos.', ['errores' => $resultado['errores']]);
}

$id = crear_usuario($resultado['datos']);

api_responder(201, true, 'Cuenta creada.', ['usuario' => usuario_por_id($id)]);
