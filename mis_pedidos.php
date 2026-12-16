<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

$pedidos = [];
$errorDb = '';
$filtroEmail = trim($_GET['email'] ?? ($_SESSION['cliente_email'] ?? ''));

try {
    if ($filtroEmail !== '') {
        $stmt = $pdo->prepare(
            'SELECT p.id_pedido, p.fecha, p.monto_total, p.estado_delivery, c.nombre, c.telefono, c.direccion, c.email
             FROM pedido p
             INNER JOIN cliente c ON c.id_cliente = p.id_cliente
             WHERE c.email = :email
             ORDER BY p.fecha DESC, p.id_pedido DESC'
        );
        $stmt->execute(['email' => $filtroEmail]);
    } else {
        $stmt = $pdo->query(
            'SELECT p.id_pedido, p.fecha, p.monto_total, p.estado_delivery, c.nombre, c.telefono, c.direccion, c.email
             FROM pedido p
             INNER JOIN cliente c ON c.id_cliente = p.id_cliente
             ORDER BY p.fecha DESC, p.id_pedido DESC'
        );
    }
    $pedidos = $stmt->fetchAll();
} catch (PDOException $e) {
    $errorDb = 'No se pudieron cargar los pedidos: ' . $e->getMessage();
}

function badgeEstado(string $estado): string {
    return match (strtolower(trim($estado))) {
        'entregado', 'completado' => 'bg-success',
        'en camino'               => 'bg-info text-dark',
        'cancelado'               => 'bg-danger',
        default                   => 'bg-warning text-dark',
    };
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis pedidos | POWERFIT LR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-light min-vh-100">
<nav class="navbar navbar-dark bg-black border-bottom border-secondary mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold text-danger" href="index.php">POWERFIT LR</a>
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-sm btn-outline-light">Tienda</a>
            <a href="reportes.php" class="btn btn-sm btn-outline-warning">Reportes</a>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h4 fw-bold mb-0">Pedidos registrados</h1>
        <form method="GET" class="d-flex gap-2">
            <input type="email" name="email" class="form-control form-control-sm bg-black text-white border-secondary"
                   placeholder="Filtrar por correo..." value="<?= htmlspecialchars($filtroEmail) ?>">
            <button type="submit" class="btn btn-sm btn-danger">Buscar</button>
            <?php if ($filtroEmail !== ''): ?>
                <a href="mis_pedidos.php" class="btn btn-sm btn-outline-secondary">Todos</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if ($errorDb !== ''): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errorDb) ?></div>
    <?php elseif (empty($pedidos)): ?>
        <div class="alert alert-secondary text-dark">No hay pedidos registrados para mostrar.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-dark table-striped table-hover align-middle border-secondary">
                <thead>
                <tr>
                    <th># Pedido</th>
                    <th>Cliente</th>
                    <th>Dirección</th>
                    <th>Fecha</th>
                    <th>Total</th>
                    <th>Estado</th>
                    <th>Etiqueta</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($pedidos as $pedido): ?>
                    <tr>
                        <td class="fw-semibold">#<?= (int) $pedido['id_pedido'] ?></td>
                        <td><?= htmlspecialchars((string) $pedido['nombre']) ?></td>
                        <td><?= htmlspecialchars((string) $pedido['direccion']) ?></td>
                        <td><?= htmlspecialchars((string) $pedido['fecha']) ?></td>
                        <td>$<?= number_format((float) $pedido['monto_total'], 0, ',', '.') ?></td>
                        <td>
                            <span class="badge <?= badgeEstado((string) $pedido['estado_delivery']) ?>">
                                <?= htmlspecialchars((string) $pedido['estado_delivery']) ?>
                            </span>
                        </td>
                        <td>
                            <a href="imprimir_etiqueta.php?id=<?= (int) $pedido['id_pedido'] ?>" class="btn btn-sm btn-outline-light">
                                Ver etiqueta
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
</body>
</html>