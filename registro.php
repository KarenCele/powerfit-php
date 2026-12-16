<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

$mensaje = '';
$tipoAlerta = '';
$enlaceActivacion = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre    = trim($_POST['nombre'] ?? '');
    $telefono  = trim($_POST['telefono'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $email     = trim($_POST['email'] ?? '');

    if ($nombre === '' || $telefono === '' || $direccion === '' || $email === '') {
        $mensaje = 'Completá nombre, teléfono, dirección y correo electrónico.';
        $tipoAlerta = 'danger';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje = 'Ingresá un correo electrónico válido.';
        $tipoAlerta = 'danger';
    } else {
        try {
            $stmtCheck = $pdo->prepare('SELECT id_cliente, nombre FROM cliente WHERE email = :email LIMIT 1');
            $stmtCheck->execute(['email' => $email]);
            $existente = $stmtCheck->fetch();

            if ($existente) {
                $idCliente = (int) $existente['id_cliente'];
                $stmtUpdate = $pdo->prepare(
                    'UPDATE cliente SET nombre = :nombre, telefono = :telefono, direccion = :direccion
                     WHERE id_cliente = :id_cliente'
                );
                $stmtUpdate->execute([
                    'nombre'     => $nombre,
                    'telefono'   => $telefono,
                    'direccion'  => $direccion,
                    'id_cliente' => $idCliente,
                ]);
                $mensaje = 'Datos de cliente actualizados correctamente.';
                $tipoAlerta = 'success';
            } else {
                $stmtInsert = $pdo->prepare(
                    'INSERT INTO cliente (nombre, telefono, direccion, email)
                     VALUES (:nombre, :telefono, :direccion, :email)'
                );
                $stmtInsert->execute([
                    'nombre'    => $nombre,
                    'telefono'  => $telefono,
                    'direccion' => $direccion,
                    'email'     => $email,
                ]);
                $idCliente = (int) $pdo->lastInsertId();
                $mensaje = 'Cliente registrado correctamente en POWERFIT LR.';
                $tipoAlerta = 'success';
            }

            $_SESSION['cliente_id'] = $idCliente;
            $_SESSION['cliente_nombre'] = $nombre;
            $_SESSION['cliente_email'] = $email;

            $token = bin2hex(random_bytes(16));
            $_SESSION['tokens_verificacion'][$token] = [
                'id_cliente' => $idCliente,
                'email'      => $email,
            ];

            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $hostActual = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
            $enlaceActivacion = "{$scheme}://{$hostActual}{$basePath}/verificar.php?token=" . urlencode($token);
        } catch (PDOException $e) {
            $mensaje = 'Error al registrar el cliente: ' . $e->getMessage();
            $tipoAlerta = 'danger';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Cliente | POWERFIT LR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-light min-vh-100">
<nav class="navbar navbar-dark bg-black border-bottom border-secondary mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold text-danger" href="index.php">POWERFIT LR</a>
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-sm btn-outline-light">Tienda</a>
            <a href="mis_pedidos.php" class="btn btn-sm btn-outline-warning">Mis Pedidos</a>
            <a href="clientes.php" class="btn btn-sm btn-outline-secondary">Clientes</a>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card bg-secondary bg-opacity-10 border-secondary text-light shadow">
                <div class="card-body p-4">
                    <h1 class="h4 mb-3 text-center fw-bold">Registro de cliente — POWERFIT LR</h1>

                    <?php if ($mensaje !== ''): ?>
                        <div class="alert alert-<?= htmlspecialchars($tipoAlerta) ?>" role="alert">
                            <?= htmlspecialchars($mensaje) ?>
                            <?php if ($enlaceActivacion !== ''): ?>
                                <hr>
                                <div class="small text-break">
                                    Enlace de verificación:
                                    <a href="<?= htmlspecialchars($enlaceActivacion) ?>" class="link-light fw-semibold">
                                        <?= htmlspecialchars($enlaceActivacion) ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="registro.php" novalidate>
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre completo</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" required
                                   value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label for="telefono" class="form-label">Teléfono</label>
                            <input type="tel" class="form-control" id="telefono" name="telefono" required
                                   value="<?= htmlspecialchars($_POST['telefono'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label for="direccion" class="form-label">Dirección y barrio (La Rioja)</label>
                            <input type="text" class="form-control" id="direccion" name="direccion" required
                                   value="<?= htmlspecialchars($_POST['direccion'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Correo electrónico</label>
                            <input type="email" class="form-control" id="email" name="email" required
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                        </div>
                        <button type="submit" class="btn btn-danger w-100 fw-semibold">Guardar registro</button>
                    </form>

                    <div class="mt-3 text-center small">
                        <a href="mis_pedidos.php" class="link-warning">Ver mis pedidos</a> ·
                        <a href="index.php" class="link-light">Volver a la tienda</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>