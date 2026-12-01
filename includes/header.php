<?php
/**
 * includes/header.php
 * Parte de arriba que se repite en todas las páginas web:
 * <head>, barra de navegación y avisos (mensajes de éxito o error).
 *
 * Cada página define antes de incluirlo:
 *   $titulo -> texto de la pestaña del navegador
 *   $pagina -> nombre de la página activa (para resaltar el menú)
 */
$titulo = $titulo ?? 'Gestor de Gastos';
$pagina = $pagina ?? '';

// Opciones del menú cuando hay sesión: archivo => texto
$menu = [
    'dashboard'   => 'Dashboard',
    'ingresos'    => 'Ingresos',
    'gastos'      => 'Gastos',
    'recurrentes' => 'Recurrentes',
    'tarjetas'    => 'Tarjetas',
    'calendario'  => 'Calendario',
    'reportes'    => 'Reportes',
    'metas'       => 'Mis Metas',
    'logros'      => 'Logros',
    'perfil'      => 'Mi Perfil',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo) ?> | Gestor de Gastos</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

<header class="barra">
    <a class="logo" href="<?= usuario_logueado() ? 'dashboard.php' : 'login.php' ?>">💰 Gestor de Gastos</a>

    <nav>
        <?php if (usuario_logueado()): ?>
            <?php foreach ($menu as $archivo => $texto): ?>
                <a href="<?= $archivo ?>.php" class="<?= $pagina === $archivo ? 'activo' : '' ?>"><?= $texto ?></a>
            <?php endforeach; ?>
            <a href="logout.php">Salir</a>
        <?php else: ?>
            <a href="login.php"    class="<?= $pagina === 'login'    ? 'activo' : '' ?>">Iniciar sesión</a>
            <a href="registro.php" class="<?= $pagina === 'registro' ? 'activo' : '' ?>">Registrarse</a>
        <?php endif; ?>
    </nav>
</header>

<main class="contenedor">
    <?php mostrar_mensaje(); ?>
