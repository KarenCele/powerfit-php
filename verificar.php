<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

$token = trim($_GET['token'] ?? '');
$estado = 'error';
$titulo = 'Enlace de verificación no válido';
$detalle = 'No se encontró un código de verificación activo para esta sesión.';
$datosCliente = null;

if ($token !== '' && isset($_SESSION['tokens_verificacion'][$token])) {
    $infoToken = $_SESSION['tokens_verificacion'][$token];

    try {
        $stmt = $pdo->prepare('SELECT id_cliente, nombre, telefono, direccion, email FROM cliente WHERE id_cliente = :id LIMIT 1');
        $stmt->execute(['id' => (int) $infoToken['id_cliente']]);
        $datosCliente = $stmt->fetch();

        if ($datosCliente) {
            $_SESSION['cliente_verificado'] = true;
            $_SESSION['cliente_id'] = (int) $datosCliente['id_cliente'];
            $_SESSION['cliente_email'] = (string) $datosCliente['email'];
            unset($_SESSION['tokens_verificacion'][$token]);

            $estado = 'success';
            $titulo = '¡Correo verificado!';
            $detalle = 'La cuenta de ' . htmlspecialchars((string) $datosCliente['nombre']) . ' (' . htmlspecialchars((string) $datosCliente['email']) . ') quedó confirmada en POWERFIT LR.';
        } else {
            $detalle = 'El registro del cliente ya no existe en la base de datos.';
        }
    } catch (PDOException $e) {
        $detalle = 'Error al consultar el cliente: ' . $e->getMessage();
    }
}

$claseAlerta = match ($estado) {
    'success' => 'alert-success',
    default   => 'alert-warning text-dark',
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificar cuenta | POWERFIT LR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-light d-flex align-items-center min-vh-100">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card bg-secondary bg-opacity-10 border-secondary text-light shadow">
                <div class="card-body p-4 text-center">
                    <h1 class="h4 mb-3 fw-bold">POWERFIT LR</h1>
                    <div class="alert <?= $claseAlerta ?> text-start" role="alert">
                        <h2 class="h6 fw-bold"><?= htmlspecialchars($titulo) ?></h2>
                        <p class="mb-0"><?= $detalle ?></p>
                    </div>
                    <a href="mis_pedidos.php" class="btn btn-danger fw-semibold me-2">Ir a Mis Pedidos</a>
                    <a href="index.php" class="btn btn-outline-light">Ir a la tienda</a>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>