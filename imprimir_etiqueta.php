<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

$pedidoId = (int) ($_GET['id'] ?? 0);
$pedido = null;
$items = [];
$errorDb = '';

try {
    if ($pedidoId > 0) {
        $stmt = $pdo->prepare(
            'SELECT p.id_pedido, p.fecha, p.monto_total, p.estado_delivery, c.nombre, c.telefono, c.direccion, c.email
             FROM pedido p
             INNER JOIN cliente c ON c.id_cliente = p.id_cliente
             WHERE p.id_pedido = :id LIMIT 1'
        );
        $stmt->execute(['id' => $pedidoId]);
        $pedido = $stmt->fetch();
    } else {
        $stmt = $pdo->query(
            'SELECT p.id_pedido, p.fecha, p.monto_total, p.estado_delivery, c.nombre, c.telefono, c.direccion, c.email
             FROM pedido p
             INNER JOIN cliente c ON c.id_cliente = p.id_cliente
             ORDER BY p.id_pedido DESC LIMIT 1'
        );
        $pedido = $stmt->fetch();
    }

    if ($pedido) {
        $stmtItems = $pdo->prepare(
            'SELECT d.cantidad, d.precio_unitario, pr.nombre
             FROM detallepedido d
             INNER JOIN producto pr ON pr.id_producto = d.id_producto
             WHERE d.id_pedido = :id_pedido'
        );
        $stmtItems->execute(['id_pedido' => $pedido['id_pedido']]);
        $items = $stmtItems->fetchAll();
    }
} catch (PDOException $e) {
    $errorDb = 'Error al cargar la etiqueta: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Etiqueta de Envío | POWERFIT LR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; color: #000 !important; }
        }
    </style>
</head>
<body class="bg-light text-dark py-4">
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <a href="mis_pedidos.php" class="btn btn-outline-dark btn-sm">Volver a pedidos</a>
        <button type="button" onclick="window.print()" class="btn btn-dark btn-sm fw-semibold">Imprimir etiqueta</button>
    </div>

    <?php if ($errorDb !== ''): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errorDb) ?></div>
    <?php elseif (!$pedido): ?>
        <div class="alert alert-warning">No hay pedidos disponibles para generar etiqueta.</div>
    <?php else: ?>
        <div class="card border-2 border-dark mx-auto shadow-sm" style="max-width: 560px;">
            <div class="card-header bg-dark text-danger d-flex justify-content-between align-items-center">
                <span class="fw-bold">POWERFIT LR — ENVÍO</span>
                <span class="badge bg-danger text-white">PEDIDO #<?= (int) $pedido['id_pedido'] ?></span>
            </div>
            <div class="card-body">
                <p class="mb-1"><strong>Destinatario:</strong> <?= htmlspecialchars((string) $pedido['nombre']) ?></p>
                <p class="mb-1"><strong>Teléfono:</strong> <?= htmlspecialchars((string) $pedido['telefono']) ?></p>
                <p class="mb-1"><strong>Dirección:</strong> <?= htmlspecialchars((string) $pedido['direccion']) ?></p>
                <p class="mb-1"><strong>Correo:</strong> <?= htmlspecialchars((string) ($pedido['email'] ?? '-')) ?></p>
                <p class="mb-1"><strong>Fecha:</strong> <?= htmlspecialchars((string) $pedido['fecha']) ?></p>
                <p class="mb-2"><strong>Estado:</strong> <?= htmlspecialchars((string) $pedido['estado_delivery']) ?></p>

                <?php if (!empty($items)): ?>
                    <hr>
                    <p class="small fw-bold mb-1">Productos:</p>
                    <ul class="small mb-2">
                        <?php foreach ($items as $item): ?>
                            <li><?= (int) $item['cantidad'] ?>x <?= htmlspecialchars((string) $item['nombre']) ?> ($<?= number_format((float) $item['precio_unitario'], 0, ',', '.') ?>)</li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <hr>
                <p class="h5 mb-0"><strong>Total:</strong> $<?= number_format((float) $pedido['monto_total'], 0, ',', '.') ?></p>
            </div>
        </div>
    <?php endif; ?>
</div>
</body>
</html>