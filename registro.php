<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$cuentaCreada = false;
$correoEnviado = false;
$errorMsg = '';
$emailRegistrado = '';

function enviarCorreoActivacionPowerfit(string $destino, string $nombre, string $enlace): bool {
    $phpmailer = __DIR__ . '/phpmailer/src/PHPMailer.php';
    $exception = __DIR__ . '/phpmailer/src/Exception.php';
    $smtp      = __DIR__ . '/phpmailer/src/SMTP.php';

    if (!file_exists($phpmailer) || !file_exists($exception) || !file_exists($smtp)) {
        error_log('PHPMailer: faltan archivos en phpmailer/src');
        return false;
    }

    require_once $exception;
    require_once $phpmailer;
    require_once $smtp;

    $remitente = defined('SMTP_USER') ? SMTP_USER : (getenv('SMTP_USER') ?: 'eliaskaren212@gmail.com');
    $claveApp  = defined('SMTP_PASS') ? SMTP_PASS : (getenv('SMTP_PASS') ?: '');

    if ($claveApp === '') {
        error_log('PHPMailer: falta SMTP_PASS en config.local.php o entorno');
        return false;
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = defined('SMTP_HOST') ? SMTP_HOST : (getenv('SMTP_HOST') ?: 'smtp.gmail.com');
        $mail->SMTPAuth   = true;
        $mail->Username   = $remitente;
        $mail->Password   = $claveApp;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = defined('SMTP_PORT') ? (int) SMTP_PORT : (int) (getenv('SMTP_PORT') ?: 587);
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom($remitente, 'POWERFIT LR');
        $mail->addAddress($destino, $nombre);

        $rutaLogo = __DIR__ . '/img/logopfjpeg.jpeg';
        $imgHtml = '';
        if (file_exists($rutaLogo)) {
            $mail->addEmbeddedImage($rutaLogo, 'logo_pf', 'logopfjpeg.jpeg');
            $imgHtml = "<img src='cid:logo_pf' alt='POWERFIT' style='width:86px;height:86px;border-radius:50%;object-fit:cover;margin-bottom:12px;'><br>";
        }

        $mail->isHTML(true);
        $mail->Subject = 'Activá tu cuenta en POWERFIT LR';
        $mail->Body = "
            <div style='background:#0d0d0d;color:#ffffff;padding:28px;font-family:Arial,sans-serif;text-align:center;border-radius:8px;max-width:480px;margin:auto;'>
                {$imgHtml}
                <h2 style='color:#dc3545;margin:0 0 10px;letter-spacing:1px;'>POWERFIT</h2>
                <p style='font-size:18px;font-weight:bold;margin:0 0 12px;'>¡Hola, " . htmlspecialchars($nombre) . "!</p>
                <p style='color:#cccccc;font-size:14px;line-height:1.5;margin:0 0 22px;'>
                    Gracias por registrarte. Para completar tu cuenta y poder realizar compras, confirmá tu correo tocando el botón:
                </p>
                <a href='" . htmlspecialchars($enlace) . "' style='display:inline-block;background:#dc3545;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 24px;border-radius:6px;'>
                    ACTIVAR MI CUENTA
                </a>
                <p style='color:#999999;font-size:11px;margin-top:20px;'>O copiá este enlace en tu navegador:<br><span style='color:#6ea8fe;word-break:break-all;'>" . htmlspecialchars($enlace) . "</span></p>
            </div>
        ";
        $mail->AltBody = "¡Hola, {$nombre}! Activá tu cuenta en POWERFIT LR ingresando aquí: {$enlace}";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('PHPMailer error: ' . $mail->ErrorInfo);
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre    = trim($_POST['nombre'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $telefono  = trim($_POST['telefono'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');

    if ($nombre === '' || $email === '' || $telefono === '' || $direccion === '') {
        $errorMsg = 'Completá todos los campos del formulario.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = 'Ingresá un correo electrónico válido.';
    } else {
        try {
            $stmtCheck = $pdo->prepare('SELECT id_cliente FROM cliente WHERE email = :email LIMIT 1');
            $stmtCheck->execute(['email' => $email]);
            $existente = $stmtCheck->fetch();

            if ($existente) {
                $idCliente = (int) $existente['id_cliente'];
                $stmtUpd = $pdo->prepare(
                    'UPDATE cliente SET nombre = :nombre, telefono = :telefono, direccion = :direccion
                     WHERE id_cliente = :id_cliente'
                );
                $stmtUpd->execute([
                    'nombre'     => $nombre,
                    'telefono'   => $telefono,
                    'direccion'  => $direccion,
                    'id_cliente' => $idCliente,
                ]);
            } else {
                $stmtIns = $pdo->prepare(
                    'INSERT INTO cliente (nombre, telefono, direccion, email)
                     VALUES (:nombre, :telefono, :direccion, :email)'
                );
                $stmtIns->execute([
                    'nombre'    => $nombre,
                    'telefono'  => $telefono,
                    'direccion' => $direccion,
                    'email'     => $email,
                ]);
                $idCliente = (int) $pdo->lastInsertId();
            }

            $token = bin2hex(random_bytes(16));
            $expira = (new DateTime('+24 hours'))->format('Y-m-d H:i:s');
            $stmtToken = $pdo->prepare(
                'UPDATE cliente
                 SET token_verificacion = :token, token_expira = :expira, verificado = 0
                 WHERE id_cliente = :id'
            );
            $stmtToken->execute([
                'token'  => $token,
                'expira' => $expira,
                'id'     => $idCliente,
            ]);

            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
            $scheme = $isHttps ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $dir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
            $enlaceActivacion = "{$scheme}://{$host}{$dir}/verificar.php?token=" . urlencode($token);

            $correoEnviado = enviarCorreoActivacionPowerfit($email, $nombre, $enlaceActivacion);
            $cuentaCreada = true;
            $emailRegistrado = $email;
        } catch (PDOException $e) {
            error_log('Error registro cliente: ' . $e->getMessage());
            $errorMsg = 'No pudimos completar el registro en este momento. Intentá nuevamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Clientes | POWERFIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-black text-light d-flex align-items-center justify-content-center min-vh-100 py-4 px-3">
    <div class="card bg-dark border-secondary text-light shadow-lg" style="max-width: 480px; width: 100%;">
        <div class="card-body p-4">
            <div class="text-center mb-2">
                <img src="img/logopfjpeg.jpeg" alt="POWERFIT" style="width: 68px; height: 68px; border-radius: 50%; object-fit: cover;" class="mb-2 border border-danger">
                <div class="fw-bold fs-4">
                    <span class="text-white">POWER</span><span class="text-danger">FIT</span>
                </div>
                <h1 class="h5 fw-bold mt-1 mb-3">Registro de Clientes</h1>
            </div>

            <?php if ($cuentaCreada): ?>
                <div class="alert <?= $correoEnviado ? 'alert-success' : 'alert-warning text-dark' ?> text-center mb-4" role="alert">
                    <div class="fw-bold fs-6 mb-1">¡Cuenta creada con éxito!</div>
                    <?php if ($correoEnviado): ?>
                        <div class="small mb-2">
                            Te enviamos un correo a <strong><?= htmlspecialchars($emailRegistrado) ?></strong>.<br>
                            Revisá tu bandeja (y spam) y confirmá tu cuenta antes de comprar.
                        </div>
                    <?php else: ?>
                        <div class="small mb-2">
                            Guardamos tus datos, pero no pudimos enviar el correo a <strong><?= htmlspecialchars($emailRegistrado) ?></strong> en este momento.<br>
                            Revisá la configuración SMTP o consultá con el local.
                        </div>
                    <?php endif; ?>
                    <a href="https://mail.google.com" target="_blank" rel="noopener noreferrer"
                       class="btn btn-light btn-sm fw-bold mt-1">
                        Abrir mi Gmail
                    </a>
                </div>
            <?php endif; ?>

            <?php if ($errorMsg !== ''): ?>
                <div class="alert alert-danger small mb-3" role="alert">
                    <?= htmlspecialchars($errorMsg) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="registro.php">
                <div class="mb-3">
                    <label for="nombre" class="form-label small text-secondary">Nombre y Apellido</label>
                    <input type="text" class="form-control bg-black text-light border-secondary" id="nombre" name="nombre" required
                           value="<?= htmlspecialchars($_POST['nombre'] ?? ($_GET['nombre'] ?? '')) ?>">
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label small text-secondary">Correo Electrónico</label>
                    <input type="email" class="form-control bg-black text-light border-secondary" id="email" name="email" required
                           value="<?= htmlspecialchars($_POST['email'] ?? ($_GET['email'] ?? '')) ?>">
                </div>
                <div class="mb-3">
                    <label for="telefono" class="form-label small text-secondary">Teléfono (WhatsApp)</label>
                    <input type="text" class="form-control bg-black text-light border-secondary" id="telefono" name="telefono" required
                           value="<?= htmlspecialchars($_POST['telefono'] ?? ($_GET['telefono'] ?? '')) ?>">
                </div>
                <div class="mb-4">
                    <label for="direccion" class="form-label small text-secondary">Dirección de Entrega</label>
                    <input type="text" class="form-control bg-black text-light border-secondary" id="direccion" name="direccion" required
                           value="<?= htmlspecialchars($_POST['direccion'] ?? ($_GET['direccion'] ?? '')) ?>">
                </div>
                <button type="submit" class="btn btn-danger w-100 fw-bold py-2">REGISTRARME</button>
            </form>

            <div class="text-center mt-3">
                <a href="index.php" class="text-secondary text-decoration-none small">← Volver al catálogo</a>
            </div>
        </div>
    </div>
</body>
</html>