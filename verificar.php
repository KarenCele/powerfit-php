<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

$token = trim($_GET['token'] ?? '');
$verificado = false;
$correoMostrado = 'tu correo';
$motivoError = '';

if ($token === '') {
    $motivoError = 'Falta el token de verificación en el enlace.';
} else {
    $stmt = $pdo->prepare(
        'SELECT id_cliente, email, verificado, token_expira
         FROM cliente
         WHERE token_verificacion = :token
         LIMIT 1'
    );
    $stmt->execute(['token' => $token]);
    $cli = $stmt->fetch();

    if (!$cli) {
        $motivoError = 'El enlace de verificación ya fue utilizado o no es válido.';
    } elseif (!empty($cli['token_expira']) && strtotime((string) $cli['token_expira']) < time()) {
        $motivoError = 'El enlace de verificación venció. Volvé a registrarte para recibir uno nuevo.';
    } else {
        $stmtUpd = $pdo->prepare(
            'UPDATE cliente
             SET verificado = 1, token_verificacion = NULL, token_expira = NULL
             WHERE id_cliente = :id'
        );
        $stmtUpd->execute(['id' => (int) $cli['id_cliente']]);

        $verificado = true;
        $correoMostrado = (string) $cli['email'];
        $_SESSION['cliente_verificado_email'] = $correoMostrado;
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
            <img src="img/logopfjpeg.jpeg" alt="POWERFIT" style="width: 64px; height: 64px; border-radius: 50%; object-fit: cover;" class="mb-2 border border-danger">
            <div class="fw-bold fs-4 mb-3">
                <span class="text-white">POWER</span><span class="text-danger">FIT</span>
            </div>
            <?php if ($verificado): ?>
                <div class="alert alert-success mb-4" role="alert">
                    ¡Excelente! Tu correo <strong><?= htmlspecialchars($correoMostrado, ENT_QUOTES, 'UTF-8') ?></strong> ha sido verificado con éxito. Ya podés realizar compras.
                </div>
            <?php else: ?>
                <div class="alert alert-warning text-dark mb-3" role="alert">
                    <?= htmlspecialchars($motivoError, ENT_QUOTES, 'UTF-8') ?>
                </div>
                <p class="small text-secondary mb-4">
                    Si necesitás activar tu cuenta, volvé a registrarte o consultá con el local.
                </p>
            <?php endif; ?>
            <div class="d-flex justify-content-center gap-2 flex-wrap">
                <a href="index.php" class="btn btn-danger fw-bold px-4 py-2">Ir al Catálogo</a>
                <?php if (!$verificado): ?>
                    <a href="registro.php" class="btn btn-outline-light fw-bold px-4 py-2">Ir a Registro</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>