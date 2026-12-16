<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

$resumen = [
    'total_pedidos'   => 0,
    'total_recaudado' => 0,
    'pendientes'      => 0,
    'cancelados'      => 0,
];
$porEstado = [];
$errorDb = '';

try {
    $stmt = $pdo->query(
        'SELECT
            COUNT(*) AS total_pedidos,
            COALESCE(SUM(CASE WHEN LOWER(estado_delivery) != "cancelado" THEN monto_total ELSE 0 END), 0) AS total_recaudado,
            COALESCE(SUM(CASE WHEN LOWER(estado_delivery) = "pendiente" THEN 1 ELSE 0 END), 0) AS pendientes,
            COALESCE(SUM(CASE WHEN LOWER(estado_delivery) = "cancelado" THEN 1 ELSE 0 END), 0) AS cancelados
         FROM pedido'
    );
    $fila = $stmt->fetch();
    if ($fila) {
        $resumen = $fila;
    }

    $stmtEstado = $pdo->query(
        'SELECT estado_delivery, COUNT(*) AS cantidad, COALESCE(SUM(monto_total), 0) AS subtotal
         FROM pedido
         GROUP BY estado_delivery
         ORDER BY cantidad DESC'
    );
    $porEstado = $stmtEstado->fetchAll();
} catch (PDOException $e) {
    $errorDb = 'Error al generar el reporte: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes | POWERFIT LR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-light min-vh-100">
<nav class="navbar navbar-dark bg-black border-bottom border-secondary mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold text-danger" href="index.php">POWERFIT LR</a>
        <div class="d-flex gap-2">
            <a href="admin.php" class="btn btn-sm btn-outline-light">Panel Admin</a>
            <a href="clientes.php" class="btn btn-sm btn-outline-warning">Clientes</a>
            <a href="index.php" class="btn btn-sm btn-outline-secondary">Tienda</a>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h4 fw-bold mb-0">Reportes de ventas y pedidos</h1>
        <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-light">Imprimir reporte</button>
    </div>

    <?php if ($errorDb !== ''): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errorDb) ?></div>
    <?php else: ?>
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card bg-secondary bg-opacity-10 border-secondary text-light">
                    <div class="card-body">
                        <div class="small text-secondary">Total recaudado</div>
                        <div class="h4 fw-bold text-success mb-0">$<?= number_format((float) $resumen['total_recaudado'], 0, ',', '.') ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-secondary bg-opacity-10 border-secondary text-light">
                    <div class="card-body">
                        <div class="small text-secondary">Pedidos totales</div>
                        <div class="h4 fw-bold mb-0"><?= (int) $resumen['total_pedidos'] ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-secondary bg-opacity-10 border-secondary text-light">
                    <div class="card-body">
                        <div class="small text-secondary">Pendientes</div>
                        <div class="h4 fw-bold text-warning mb-0"><?= (int) $resumen['pendientes'] ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-secondary bg-opacity-10 border-secondary text-light">
                    <div class="card-body">
                        <div class="small text-secondary">Cancelados</div>
                        <div class="h4 fw-bold text-danger mb-0"><?= (int) $resumen['cancelados'] ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-dark table-striped align-middle border-secondary">
                <thead>
                <tr>
                    <th>Estado de envío</th>
                    <th>Cantidad de pedidos</th>
                    <th>Monto acumulado</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($porEstado)): ?>
                    <tr>
                        <td colspan="3" class="text-center">Sin datos de pedidos todavía.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($porEstado as $filaEstado): ?>
                        <tr>
                            <td class="fw-semibold"><?= htmlspecialchars((string) $filaEstado['estado_delivery']) ?></td>
                            <td><?= (int) $filaEstado['cantidad'] ?></td>
                            <td>$<?= number_format((float) $filaEstado['subtotal'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
</body>
</html>