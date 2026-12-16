<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

$token = trim($_GET['token'] ?? '');
$verificado = false;
$correoMostrado = 'tu correo';

if ($token !== '' && isset($_SESSION['tokens_verificacion'][$token])) {
    $info = $_SESSION['tokens_verificacion'][$token];
    $stmt = $pdo->prepare('SELECT id_cliente, email FROM cliente WHERE id_cliente = :id LIMIT 1');
    $stmt->execute(['id' => (int) $info['id_cliente']]);
    $cli = $stmt->fetch();

    if ($cli) {
        $verificado = true;
        $correoMostrado = (string) $cli['email'];
        $_SESSION['cliente_verificado_email'] = $correoMostrado;
        unset($_SESSION['tokens_verificacion'][$token]);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cuenta verificada | POWERFIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-black text-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card bg-dark border-secondary text-light shadow-lg" style="max-width: 500px; width: 100%;">
        <div class="card-body p-4 text-center">
            <div class="fw-bold fs-4 mb-3">
                <span class="text-white">POWER</span><span class="text-danger">FIT</span>
            </div>
            <?php if ($verificado): ?>
                <div class="alert alert-success mb-4" role="alert">
                    ¡Excelencia! Tu correo <strong><?= htmlspecialchars($correoMostrado) ?></strong> ha sido verificado con éxito. Ya podés realizar compras.
                </div>
            <?php else: ?>
                <div class="alert alert-warning text-dark mb-4" role="alert">
                    El enlace de verificación ya fue utilizado o no es válido.
                </div>
            <?php endif; ?>
            <a href="index.php" class="btn btn-danger fw-bold px-4 py-2">Ir al Catálogo</a>
        </div>
    </div>
</body>
</html>