<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

$resultado = '';
$tipoAlerta = '';
$detalleTecnico = '';

$phpmailerPath = __DIR__ . '/phpmailer/src/PHPMailer.php';
$tieneLibreria = file_exists($phpmailerPath) && file_exists(__DIR__ . '/phpmailer/src/Exception.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $destino = trim($_POST['destino'] ?? '');
    $asunto  = trim($_POST['asunto'] ?? 'Prueba de correo - POWERFIT LR');
    $mensaje = trim($_POST['mensaje'] ?? 'Mensaje de prueba del sistema POWERFIT LR.');

    if ($destino === '' || !filter_var($destino, FILTER_VALIDATE_EMAIL)) {
        $resultado = 'Ingresá un correo de destino válido.';
        $tipoAlerta = 'danger';
    } else {
        if ($tieneLibreria) {
            require_once __DIR__ . '/phpmailer/src/Exception.php';
            require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
            require_once __DIR__ . '/phpmailer/src/SMTP.php';

            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            try {
                // Configurá aquí tu SMTP si vas a enviar correos reales
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'tu_correo@gmail.com';
                $mail->Password   = 'tu_clave_de_aplicacion';
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;
                $mail->CharSet    = 'UTF-8';

                $mail->setFrom('tu_correo@gmail.com', 'POWERFIT LR');
                $mail->addAddress($destino);

                $mail->isHTML(false);
                $mail->Subject = $asunto;
                $mail->Body    = $mensaje;

                $mail->send();
                $resultado = 'Correo enviado correctamente vía PHPMailer a ' . $destino . '.';
                $tipoAlerta = 'success';
            } catch (\PHPMailer\PHPMailer\Exception $e) {
                $resultado = 'No se pudo enviar vía PHPMailer.';
                $tipoAlerta = 'warning';
                $detalleTecnico = $mail->ErrorInfo;
            }
        } else {
            $cabeceras = "From: noreply@powerfitlr.local\r\nContent-Type: text/plain; charset=UTF-8";
            $enviado = @mail($destino, $asunto, $mensaje, $cabeceras);

            if ($enviado) {
                $resultado = 'La función mail() de PHP aceptó el envío para ' . $destino . '.';
                $tipoAlerta = 'success';
            } else {
                $resultado = 'En XAMPP local no hay servidor SMTP configurado aún (la carpeta phpmailer/ está vacía o sin credenciales SMTP).';
                $tipoAlerta = 'warning';
                $detalleTecnico = 'Para envío real, colocá PHPMailer dentro de /phpmailer/src/ y configurá Host, Username y Password SMTP.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Probar Mail | POWERFIT LR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-light min-vh-100">
<nav class="navbar navbar-dark bg-black border-bottom border-secondary mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold text-danger" href="index.php">POWERFIT LR</a>
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-sm btn-outline-light">Tienda</a>
            <a href="registro.php" class="btn btn-sm btn-outline-warning">Registro</a>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            <div class="card bg-secondary bg-opacity-10 border-secondary text-light shadow">
                <div class="card-body p-4">
                    <h1 class="h4 fw-bold mb-2">Prueba de envío de correo</h1>
                    <p class="small text-secondary mb-3">
                        Estado de librería <code>phpmailer/</code>:
                        <?php if ($tieneLibreria): ?>
                            <span class="badge bg-success">Detectada</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Pendiente de copiar</span>
                        <?php endif; ?>
                    </p>

                    <?php if ($resultado !== ''): ?>
                        <div class="alert alert-<?= htmlspecialchars($tipoAlerta) ?>" role="alert">
                            <div class="fw-semibold"><?= htmlspecialchars($resultado) ?></div>
                            <?php if ($detalleTecnico !== ''): ?>
                                <div class="small mt-1"><?= htmlspecialchars($detalleTecnico) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="probar_mail.php">
                        <div class="mb-3">
                            <label for="destino" class="form-label">Correo destino</label>
                            <input type="email" class="form-control" id="destino" name="destino" required
                                   value="<?= htmlspecialchars($_POST['destino'] ?? '') ?>" placeholder="ejemplo@correo.com">
                        </div>
                        <div class="mb-3">
                            <label for="asunto" class="form-label">Asunto</label>
                            <input type="text" class="form-control" id="asunto" name="asunto"
                                   value="<?= htmlspecialchars($_POST['asunto'] ?? 'Prueba de correo - POWERFIT LR') ?>">
                        </div>
                        <div class="mb-3">
                            <label for="mensaje" class="form-label">Mensaje</label>
                            <textarea class="form-control" id="mensaje" name="mensaje" rows="3"><?= htmlspecialchars($_POST['mensaje'] ?? 'Prueba de funcionamiento del módulo de correo de POWERFIT LR.') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-danger w-100 fw-semibold">Enviar prueba</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>