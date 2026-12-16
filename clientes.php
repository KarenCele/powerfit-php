<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

$clientes = [];
$errorDb = '';

try {
    $stmt = $pdo->query(
        'SELECT c.id_cliente, c.nombre, c.telefono, c.direccion, c.email,
                COUNT(p.id_pedido) AS total_pedidos,
                COALESCE(SUM(CASE WHEN LOWER(p.estado_delivery) != "cancelado" THEN p.monto_total ELSE 0 END), 0) AS monto_total
         FROM cliente c
         LEFT JOIN pedido p ON p.id_cliente = c.id_cliente
         GROUP BY c.id_cliente, c.nombre, c.telefono, c.direccion, c.email
         ORDER BY c.id_cliente DESC'
    );
    $clientes = $stmt->fetchAll();
} catch (PDOException $e) {
    $errorDb = 'Error al consultar clientes: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clientes | POWERFIT LR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-light min-vh-100">
<nav class="navbar navbar-dark bg-black border-bottom border-secondary mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold text-danger" href="index.php">POWERFIT LR</a>
        <div class="d-flex gap-2">
            <a href="admin.php" class="btn btn-sm btn-outline-light">Panel Admin</a>
            <a href="reportes.php" class="btn btn-sm btn-outline-warning">Reportes</a>
            <a href="index.php" class="btn btn-sm btn-outline-secondary">Tienda</a>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <h1 class="h4 fw-bold mb-4">Clientes</h1>

    <?php if ($errorDb !== ''): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errorDb) ?></div>
    <?php elseif (empty($clientes)): ?>
        <div class="alert alert-secondary text-dark">No hay clientes registrados todavía.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-dark table-striped table-hover align-middle border-secondary">
                <thead>
                <tr>
                    <th>#</th>
                    <th>Nombre</th>
                    <th>Teléfono</th>
                    <th>Dirección</th>
                    <th>Correo</th>
                    <th>Pedidos</th>
                    <th>Total comprado</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($clientes as $c): ?>
                    <tr>
                        <td><?= (int) $c['id_cliente'] ?></td>
                        <td class="fw-semibold"><?= htmlspecialchars((string) $c['nombre']) ?></td>
                        <td><?= htmlspecialchars((string) $c['telefono']) ?></td>
                        <td><?= htmlspecialchars((string) $c['direccion']) ?></td>
                        <td><?= htmlspecialchars((string) ($c['email'] ?? '-')) ?></td>
                        <td><?= (int) $c['total_pedidos'] ?></td>
                        <td>$<?= number_format((float) $c['monto_total'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
</body>
</html>