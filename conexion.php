<?php
// Conexión a MySQL/MariaDB.
// Los valores por defecto corresponden al XAMPP del equipo (puerto 3307).
// Cada integrante puede cambiarlos SIN tocar este archivo creando
// config.local.php (copia de config.local.example.php, no se sube a Git).
$servidor   = "localhost";
$usuario    = "root";
$password   = "";
$base_datos = "filacerocr_db";
$puerto     = 3307;

$config_local = __DIR__ . '/config.local.php';
if (is_file($config_local)) {
    include $config_local;
}

// Que los errores de MySQL lancen excepciones (permite usar try/catch).
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conexion = new mysqli($servidor, $usuario, $password, $base_datos, $puerto);
    $conexion->set_charset("utf8mb4");
} catch (mysqli_sql_exception $ex) {
    error_log("FilaCeroCR - error de conexión: " . $ex->getMessage());
    http_response_code(500);
    die("No se pudo conectar con la base de datos. Revise conexion.php o config.local.php.");
}
