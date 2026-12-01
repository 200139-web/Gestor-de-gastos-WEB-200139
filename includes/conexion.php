<?php
/**
 * includes/conexion.php
 * ------------------------------------------------------------------
 * Conecta PHP con MySQL usando PDO y deja la conexión en la
 * variable $pdo. La usan TODAS las páginas web y TODOS los
 * endpoints de la API, así que web y app comparten la misma base.
 *
 * Valores por defecto de XAMPP: usuario "root" y sin contraseña.
 * Si tu MySQL tiene otra configuración, cámbiala AQUÍ (solo en
 * este archivo) o con variables de entorno.
 * ------------------------------------------------------------------
 */

$bd_host     = getenv('GG_DB_HOST') ?: 'localhost';
$bd_nombre   = getenv('GG_DB_NAME') ?: 'gestor_gastos';
$bd_usuario  = getenv('GG_DB_USER') ?: 'root';
$bd_password = getenv('GG_DB_PASS') !== false ? getenv('GG_DB_PASS') : '';

try {
    $pdo = new PDO(
        "mysql:host=$bd_host;dbname=$bd_nombre;charset=utf8mb4",
        $bd_usuario,
        $bd_password,
        [
            // Si hay un error de SQL, PHP lanza una excepción (en vez de fallar en silencio)
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Los resultados llegan como arreglos asociativos: $fila['nombre']
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Consultas preparadas reales: protegen contra inyección SQL
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $ex) {
    // No mostramos el error técnico (podría revelar datos del servidor)
    http_response_code(500);

    if (defined('ES_API')) {
        // Las páginas de la API siempre responden en JSON
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'mensaje' => 'No se pudo conectar con la base de datos.']);
    } else {
        echo '<h2>No se pudo conectar con la base de datos</h2>'
           . '<p>Revisa que MySQL esté encendido y que hayas importado <code>database/gestor_gastos.sql</code> en phpMyAdmin.</p>';
    }
    exit;
}
