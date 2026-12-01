<?php
/**
 * logout.php  -  Cerrar sesión
 * Borra todo lo guardado en la sesión y regresa al login.
 */
require_once 'includes/conexion.php';
require_once 'includes/funciones.php';

$_SESSION = [];     // vacía las variables de sesión
session_destroy();  // destruye la sesión

redirigir('login.php');
