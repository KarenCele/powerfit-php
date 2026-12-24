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
             WHERE LOWER(c.email) = LOWER(:email)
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

    $itemsPorPedido = [];
    $stmtDet = $pdo->query(
        'SELECT dp.id_pedido, dp.cantidad, pr.nombre, pr.precio
         FROM detallepedido dp
         LEFT JOIN producto pr ON pr.id_producto = dp.id_producto'
    );
    foreach ($stmtDet->fetchAll() as $it) {
        $itemsPorPedido[(int) $it['id_pedido']][] = $it;
    }
} catch (PDOException $e) {
    $errorDb = 'No se pudieron cargar los pedidos: ' . $e->getMessage();
    $itemsPorPedido = [];
}

function badgeEstado(string $estado): string {
    return match (strtolower(trim($estado))) {
        'entregado', 'completado'          => 'bg-success',
        'en camino'                        => 'bg-primary',
        'en preparación', 'en preparacion' => 'bg-info text-dark',
        'cancelado'                        => 'bg-danger',
        default                            => 'bg-warning text-dark',
    };
}

$mapsSucursales = [
    'Zona Sur' => [
        'titulo'  => 'Power fit LR. Zona sur',
        'dir'     => 'Flor del Aire 19, F5300 La Rioja',
        'horario' => '09:00 a 14:00 hs y 18:00 a 22:00 hs',
        'url'     => 'https://maps.app.goo.gl/5jbqc9SKq7HCjQTYA',
    ],
    'Zona Oeste' => [
        'titulo'  => 'Power Fit LR (Zona Oeste)',
        'dir'     => '8 de Diciembre y C. Barcelona, F5300 La Rioja',
        'horario' => '09:00 a 13:00 hs y 18:00 a 22:00 hs',
        'url'     => 'https://maps.app.goo.gl/FRnYAkXjeMEEaKSo9',
    ],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seguimiento de Pedido | POWERFIT LR</title>
    <link rel="icon" type="image/jpeg" href="img/logopfjpeg.jpeg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="bg-dark text-light min-vh-100">
<nav class="navbar navbar-dark bg-black border-bottom border-secondary py-3 mb-4">
    <div class="container">
        <a class="logo-power fs-4 d-flex align-items-center gap-2" href="index.php">
            <img src="img/logopfjpeg.jpeg" alt="POWERFIT" style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover;" class="border border-danger">
            <span>POWER<span>FIT</span> <small class="text-secondary fs-6">LR</small></span>
        </a>
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-sm btn-outline-light">
                <i class="bi bi-arrow-left"></i> Volver a la Tienda
            </a>
        </div>
    </div>
</nav>

<div class="container pb-5" style="max-width: 780px;">
    <div class="text-center mb-4">
        <h1 class="impact-title display-5 fw-bold mb-1">SEGUIMIENTO DE PEDIDO</h1>
        <p class="text-light opacity-75 small">Ingresá el correo con el que realizaste tu compra para consultar el estado en tiempo real</p>
    </div>

    <form method="GET" class="card bg-black border border-secondary p-2 mb-4">
        <div class="input-group">
            <span class="input-group-text bg-dark text-secondary border-0"><i class="bi bi-envelope"></i></span>
            <input type="email" name="email" class="form-control bg-dark text-white border-0"
                   placeholder="ejemplo@correo.com" value="<?= htmlspecialchars($filtroEmail) ?>">
            <button type="submit" class="btn btn-danger fw-bold px-4">CONSULTAR</button>
        </div>
    </form>

    <?php if ($errorDb !== ''): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errorDb) ?></div>
    <?php elseif (empty($pedidos)): ?>
        <div class="alert alert-secondary text-dark text-center">No hay pedidos registrados para mostrar.</div>
    <?php else: ?>
        <?php $nombreCliente = (string) ($pedidos[0]['nombre'] ?? 'Cliente'); ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="small text-light opacity-75">Pedidos de <strong class="text-white"><?= htmlspecialchars($nombreCliente) ?></strong></div>
            <a href="<?= htmlspecialchars($_SERVER['PHP_SELF']) . ($filtroEmail !== '' ? '?email=' . urlencode($filtroEmail) : '') ?>" class="btn btn-outline-secondary btn-sm text-light">
                <i class="bi bi-arrow-clockwise"></i> Actualizar estado
            </a>
        </div>

        <div class="d-flex flex-column gap-3">
            <?php foreach ($pedidos as $pedido): ?>
                <?php
                    $idPed = (int) $pedido['id_pedido'];
                    $items = $itemsPorPedido[$idPed] ?? [];
                    $dirPedido = (string) ($pedido['direccion'] ?? '');
                    $esRetiro = stripos($dirPedido, 'Retiro en') !== false;
                    $sucKey = stripos($dirPedido, 'Zona Oeste') !== false ? 'Zona Oeste' : 'Zona Sur';
                ?>
                <div class="card bg-black border border-secondary text-light">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5 class="impact-title fs-4 mb-0">PEDIDO #<?= $idPed ?></h5>
                            <span class="badge <?= badgeEstado((string) $pedido['estado_delivery']) ?> px-3 py-2">
                                <?= htmlspecialchars((string) $pedido['estado_delivery']) ?>
                            </span>
                        </div>

                        <?php if ($esRetiro && isset($mapsSucursales[$sucKey])): ?>
                            <?php $suc = $mapsSucursales[$sucKey]; ?>
                            <div class="p-2 mb-2 rounded bg-dark border border-secondary small">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <span class="badge bg-warning text-dark me-1">Retiro en local</span>
                                        <strong class="text-white"><?= htmlspecialchars($suc['titulo']) ?></strong>
                                        <div class="text-light opacity-75 mt-1">
                                            <?= htmlspecialchars($suc['dir']) ?> · <?= htmlspecialchars($suc['horario']) ?>
                                        </div>
                                    </div>
                                    <a href="<?= htmlspecialchars($suc['url']) ?>"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="btn btn-outline-warning btn-sm">
                                        <i class="bi bi-geo-alt"></i> Ver en mapa
                                    </a>
                                </div>
                            </div>
                        <?php elseif ($dirPedido !== ''): ?>
                            <div class="small text-light opacity-75 mb-2">
                                <span class="badge bg-info text-dark me-1">Delivery</span>
                                <?= htmlspecialchars($dirPedido) ?>
                            </div>
                        <?php endif; ?>

                        <hr class="border-secondary my-2">
                        <?php if (!empty($items)): ?>
                            <?php foreach ($items as $it): ?>
                                <?php
                                    $cant = (int) $it['cantidad'];
                                    $subItem = $cant * (float) ($it['precio'] ?? 0);
                                ?>
                                <div class="d-flex justify-content-between small py-1">
                                    <span>- <?= $cant ?>x <strong><?= htmlspecialchars((string) ($it['nombre'] ?? 'Producto')) ?></strong></span>
                                    <span class="text-light opacity-75">$<?= number_format($subItem, 0, ',', '.') ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="small text-light opacity-75 py-1">Pedido registrado el <?= htmlspecialchars((string) $pedido['fecha']) ?></div>
                        <?php endif; ?>
                        <hr class="border-secondary my-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="small text-light opacity-75">Estado actualizado en tiempo real</span>
                            <span class="fw-bold text-danger fs-5">Total: $<?= number_format((float) $pedido['monto_total'], 0, ',', '.') ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>