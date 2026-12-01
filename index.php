<?php
/**
 * index.php  -  Puerta de entrada
 * Si abres http://localhost/gestor-gastos/ te manda al dashboard
 * (si ya iniciaste sesión) o al login.
 */
require_once 'includes/conexion.php';
require_once 'includes/funciones.php';

redirigir(usuario_logueado() ? 'dashboard.php' : 'login.php');
