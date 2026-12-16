<?php
session_start();
if (!isset($_SESSION['admin_powerfit'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/config/conexion.php';

$errorDb = '';
$ventasCobradas = 0.0;
$gananciaEstimada = 0.0;
$enTransitoMonto = 0.0;
$canceladosCount = 0;
$canceladosMonto = 0.0;
$facturacionPorEstado = [];
$volumenPorEstado = [];
$detalleCronologico = [];

try {
    $ventasCobradas = (float) $pdo->query(
        "SELECT COALESCE(SUM(monto_total), 0)
         FROM pedido
         WHERE LOWER(estado_delivery) = 'entregado'"
    )->fetchColumn();

    $gananciaEstimada = $ventasCobradas * 0.30;

    $enTransitoMonto = (float) $pdo->query(
        "SELECT COALESCE(SUM(monto_total), 0)
         FROM pedido
         WHERE LOWER(estado_delivery) IN ('pendiente', 'en preparación', 'en preparacion', 'en camino')"
    )->fetchColumn();

    $rowCancel = $pdo->query(
        "SELECT COUNT(*) AS cant, COALESCE(SUM(monto_total), 0) AS monto
         FROM pedido
         WHERE LOWER(estado_delivery) = 'cancelado'"
    )->fetch();
    $canceladosCount = (int) ($rowCancel['cant'] ?? 0);
    $canceladosMonto = (float) ($rowCancel['monto'] ?? 0);

    $estadosRows = $pdo->query(
        "SELECT estado_delivery,
                COUNT(*) AS cantidad,
                COALESCE(SUM(monto_total), 0) AS monto
         FROM pedido
         GROUP BY estado_delivery
         ORDER BY monto DESC"
    )->fetchAll();

    foreach ($estadosRows as $r) {
        $est = (string) ($r['estado_delivery'] ?? 'Sin estado');
        $facturacionPorEstado[$est] = (float) ($r['monto'] ?? 0);
        $volumenPorEstado[$est] = (int) ($r['cantidad'] ?? 0);
    }

    $detalleCronologico = $pdo->query(
        "SELECT p.id_pedido, p.fecha, c.nombre AS cliente, c.telefono, c.direccion,
                p.monto_total, p.estado_delivery
         FROM pedido p
         LEFT JOIN cliente c ON c.id_cliente = p.id_cliente
         ORDER BY p.fecha DESC, p.id_pedido DESC"
    )->fetchAll();
} catch (PDOException $e) {
    $errorDb = 'Error al cargar reportes: ' . $e->getMessage();
}

// Exportar a Excel / CSV compatible con planillas
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="reportes_powerfit_' . date('Y-m-d') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Fecha', 'Cliente', 'Telefono', 'Direccion', 'Total', 'Estado']);
    foreach ($detalleCronologico as $row) {
        fputcsv($out, [
            (int) $row['id_pedido'],
            (string) $row['fecha'],
            (string) ($row['cliente'] ?? ''),
            (string) ($row['telefono'] ?? ''),
            (string) ($row['direccion'] ?? ''),
            number_format((float) $row['monto_total'], 0, ',', '.'),
            (string) $row['estado_delivery'],
        ]);
    }
    fclose($out);
    exit;
}

$labelsGrafico = array_keys($facturacionPorEstado);
$valoresFacturacion = array_values($facturacionPorEstado);
$valoresVolumen = array_values($volumenPorEstado);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POWERFIT REPORTES</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #0d0f12;
            color: #ffffff;
        }
        .card-panel {
            background-color: #16191f;
            border: 1px solid #2b303a;
            border-radius: 10px;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background-color: #ffffff !important;
                color: #000000 !important;
            }
            .card-panel, .table {
                background-color: #ffffff !important;
                color: #000000 !important;
                border-color: #cccccc !important;
            }
        }
    </style>
</head>
<body class="min-vh-100">
<nav class="navbar navbar-dark bg-black border-bottom border-secondary py-3 mb-4 no-print">
    <div class="container-fluid px-4">
        <div class="d-flex align-items-center gap-2">
            <img src="img/logopfjpeg.jpeg" alt="POWERFIT" style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover;" class="border border-danger">
            <span class="fw-bold text-danger fs-5">POWERFIT</span>
            <span class="text-secondary small fw-semibold text-uppercase">REPORTES</span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="admin.php" class="btn btn-sm btn-outline-light">
                <i class="bi bi-arrow-left"></i> Volver al Panel Admin
            </a>
            <a href="reportes.php?export=excel" class="btn btn-sm btn-success fw-bold">
                <i class="bi bi-file-earmark-spreadsheet"></i> Exportar a Excel
            </a>
            <button type="button" onclick="window.print()" class="btn btn-sm btn-danger fw-bold">
                <i class="bi bi-file-earmark-pdf"></i> Imprimir / Guardar PDF
            </button>
        </div>
    </div>
</nav>

<div class="container-fluid px-4 pb-5">
    <?php if ($errorDb !== ''): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errorDb) ?></div>
    <?php endif; ?>

    <!-- Tarjetas de Balance -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card card-panel h-100">
                <div class="card-body">
                    <div class="text-secondary small mb-1">Ventas Cobradas</div>
                    <div class="fs-3 fw-bold text-success">$<?= number_format($ventasCobradas, 0, ',', '.') ?></div>
                    <div class="small text-secondary mt-1">Pedidos entregados</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-panel h-100">
                <div class="card-body">
                    <div class="text-secondary small mb-1">Ganancia Estimada (30%)</div>
                    <div class="fs-3 fw-bold text-info">$<?= number_format($gananciaEstimada, 0, ',', '.') ?></div>
                    <div class="small text-secondary mt-1">Margen neto aprox</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-panel h-100">
                <div class="card-body">
                    <div class="text-secondary small mb-1">En Tránsito / Curso</div>
                    <div class="fs-3 fw-bold text-warning">$<?= number_format($enTransitoMonto, 0, ',', '.') ?></div>
                    <div class="small text-secondary mt-1">Por cobrar</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-panel h-100">
                <div class="card-body">
                    <div class="text-secondary small mb-1">Cancelaciones</div>
                    <div class="fs-3 fw-bold text-danger"><?= $canceladosCount ?></div>
                    <div class="small text-secondary mt-1">Monto: $<?= number_format($canceladosMonto, 0, ',', '.') ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Gráficos -->
    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="card card-panel h-100">
                <div class="card-body">
                    <h6 class="text-uppercase fw-bold text-secondary small mb-3">FACTURACIÓN POR ESTADO ($)</h6>
                    <div style="height: 260px;">
                        <canvas id="graficoFacturacion"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card card-panel h-100">
                <div class="card-body">
                    <h6 class="text-uppercase fw-bold text-secondary small mb-3">VOLUMEN DE PEDIDOS POR ESTADO</h6>
                    <div style="height: 260px;">
                        <canvas id="graficoVolumen"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detalle Cronológico de Pedidos -->
    <div class="card card-panel">
        <div class="card-body">
            <h5 class="fw-bold mb-3">Detalle Cronológico de Pedidos</h5>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                    <tr class="text-secondary border-secondary">
                        <th>N°</th>
                        <th>Fecha</th>
                        <th>Cliente</th>
                        <th>Contacto</th>
                        <th>Total</th>
                        <th>Estado</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($detalleCronologico)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-4">No hay pedidos registrados.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($detalleCronologico as $ped): ?>
                            <?php
                                $est = (string) ($ped['estado_delivery'] ?? 'Pendiente');
                                $badge = match (strtolower(trim($est))) {
                                    'entregado' => 'bg-success',
                                    'en camino' => 'bg-primary',
                                    'en preparación', 'en preparacion' => 'bg-info text-dark',
                                    'cancelado' => 'bg-danger',
                                    default => 'bg-warning text-dark'
                                };
                            ?>
                            <tr>
                                <td><strong>#<?= (int) $ped['id_pedido'] ?></strong></td>
                                <td class="small"><?= htmlspecialchars((string) $ped['fecha']) ?></td>
                                <td><?= htmlspecialchars((string) ($ped['cliente'] ?? '-')) ?></td>
                                <td>
                                    <div><?= htmlspecialchars((string) ($ped['telefono'] ?? '-')) ?></div>
                                    <div class="small text-secondary"><?= htmlspecialchars((string) ($ped['direccion'] ?? '-')) ?></div>
                                </td>
                                <td class="fw-bold">$<?= number_format((float) $ped['monto_total'], 0, ',', '.') ?></td>
                                <td><span class="badge <?= $badge ?>"><?= htmlspecialchars($est) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    const labelsEstado = <?= json_encode($labelsGrafico, JSON_UNESCAPED_UNICODE) ?>;
    const dataFacturacion = <?= json_encode($valoresFacturacion) ?>;
    const dataVolumen = <?= json_encode($valoresVolumen) ?>;

    const palette = ['#dc3545', '#198754', '#ffc107', '#0dcaf0', '#0d6efd', '#6c757d'];

    const ctxBar = document.getElementById('graficoFacturacion');
    if (ctxBar && labelsEstado.length > 0) {
        new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: labelsEstado,
                datasets: [{
                    label: 'Monto ($)',
                    data: dataFacturacion,
                    backgroundColor: '#dc3545',
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { color: '#adb5bd' }, grid: { color: '#22262e' } },
                    y: { ticks: { color: '#adb5bd' }, grid: { color: '#22262e' } }
                }
            }
        });
    }

    const ctxDoughnut = document.getElementById('graficoVolumen');
    if (ctxDoughnut && labelsEstado.length > 0) {
        new Chart(ctxDoughnut, {
            type: 'doughnut',
            data: {
                labels: labelsEstado,
                datasets: [{
                    data: dataVolumen,
                    backgroundColor: labelsEstado.map((_, i) => palette[i % palette.length]),
                    borderColor: '#16191f',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: '#dee2e6' }
                    }
                }
            }
        });
    }
</script>
</body>
</html>