<?php

$esLocal = in_array($_SERVER['HTTP_HOST'] ?? 'localhost', ['localhost', '127.0.0.1'], true)
    || str_starts_with($_SERVER['HTTP_HOST'] ?? '', 'localhost:');

if ($esLocal) {
    $host = '127.0.0.1';
    $db   = 'powerfit_db';
    $user = 'root';
    $pass = '';
} else {
    // Cuando contrates el hosting, acá van los datos reales (o en config.local.php)
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $db   = getenv('DB_NAME') ?: 'powerfit_db';
    $user = getenv('DB_USER') ?: 'root';
    $pass = getenv('DB_PASS') ?: '';
}

$localConfig = __DIR__ . '/config.local.php';
if (file_exists($localConfig)) {
    require $localConfig;
}

$charset = 'utf8mb4';
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    if ($esLocal) {
        die("Error al conectar con la base de datos: " . $e->getMessage());
    }
    error_log("Error de conexión BD: " . $e->getMessage());
    die("No pudimos conectar con el servicio en este momento. Intentá nuevamente en unos minutos.");
}
?>