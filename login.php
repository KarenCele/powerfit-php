<?php
session_start();
require_once 'config/conexion.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? '');
    $pass = trim($_POST['password'] ?? '');

    $stmt = $pdo->prepare("SELECT * FROM UsuarioAdmin WHERE username = ?");
    $stmt->execute([$user]);
    $admin = $stmt->fetch();

    // Verificación directa de credenciales
    if ($admin && $admin['password'] === $pass) {
        $_SESSION['admin_powerfit'] = $admin['username'];
        header("Location: admin.php");
        exit;
    } else {
        $error = "Usuario o clave incorrectos.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POWERFIT ADMIN — Acceso</title>
    <link rel="icon" type="image/jpeg" href="img/logopfjpeg.jpeg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height: 100vh; background-color: #080808;">

    <div class="card bg-dark text-white border-secondary p-4" style="max-width: 400px; width: 100%;">
        <div class="text-center mb-4">
            <img src="img/logopfjpeg.jpeg" alt="POWERFIT" style="width: 64px; height: 64px; border-radius: 50%; object-fit: cover;" class="mb-2 border border-danger">
            <h2 class="impact-title fs-1 mb-0">POWER<span class="text-danger">FIT</span></h2>
            <small class="text-secondary">PANEL DE GESTIÓN INTERNO</small>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 text-center small"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="text-secondary small mb-1">Usuario</label>
                <input type="text" name="username" class="form-control bg-black text-white border-secondary" required autofocus>
            </div>
            <div class="mb-4">
                <label class="text-secondary small mb-1">Contraseña</label>
                <input type="password" name="password" class="form-control bg-black text-white border-secondary" required>
            </div>
            <button type="submit" class="btn btn-powerfit w-100 py-2">INGRESAR AL PANEL</button>
            <a href="index.php" class="btn btn-link text-secondary w-100 text-center mt-2 text-decoration-none small">Volver a la tienda</a>
        </form>
    </div>

</body>
</html>