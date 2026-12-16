<?php
session_start();
if (!isset($_SESSION['admin_powerfit'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/config/conexion.php';

$clientes = [];
$errorDb = '';
$busqueda = trim($_GET['q'] ?? '');

try {
    if ($busqueda !== '') {
        $stmt = $pdo->prepare(
            "SELECT id_cliente, nombre, email, telefono, direccion
             FROM cliente
             WHERE LOWER(nombre) LIKE LOWER(:q) OR LOWER(email) LIKE LOWER(:q)
             ORDER BY id_cliente ASC"
        );
        $stmt->execute(['q' => '%' . $busqueda . '%']);
    } else {
        $stmt = $pdo->query(
            "SELECT id_cliente, nombre, email, telefono, direccion
             FROM cliente
             ORDER BY id_cliente ASC"
        );
    }
    $clientes = $stmt->fetchAll();
} catch (PDOException $e) {
    $errorDb = 'Error al consultar clientes: ' . $e->getMessage();
}

// Exportación a CSV / Excel
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="clientes_powerfit_' . date('Y-m-d') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Nombre', 'Email', 'Telefono', 'Direccion', 'Estado Cuenta']);
    foreach ($clientes as $c) {
        fputcsv($out, [
            (int) $c['id_cliente'],
            (string) $c['nombre'],
            (string) ($c['email'] ?? ''),
            (string) $c['telefono'],
            (string) $c['direccion'],
            'Activa / Verificada',
        ]);
    }
    fclose($out);
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POWERFIT CLIENTES</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #0d0f12;
            color: #ffffff;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background-color: #ffffff !important;
                color: #000000 !important;
            }
            .table {
                background-color: #ffffff !important;
                color: #000000 !important;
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
            <span class="text-secondary small fw-semibold text-uppercase">CLIENTES</span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="admin.php" class="btn btn-sm btn-outline-light">
                <i class="bi bi-arrow-left"></i> Volver al Panel Admin
            </a>
            <a href="reportes.php" class="btn btn-sm btn-warning text-dark fw-bold">
                <i class="bi bi-bar-chart"></i> Reportes
            </a>
            <a href="clientes.php?export=excel<?= $busqueda !== '' ? '&q=' . urlencode($busqueda) : '' ?>" class="btn btn-sm btn-success fw-bold">
                <i class="bi bi-file-earmark-spreadsheet"></i> Exportar a Excel
            </a>
            <button type="button" onclick="window.print()" class="btn btn-sm btn-danger fw-bold">
                <i class="bi bi-file-earmark-pdf"></i> Imprimir / Guardar PDF
            </button>
        </div>
    </div>
</nav>

<div class="container-fluid px-4 pb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">GESTIÓN DE CLIENTES</h1>
            <div class="text-secondary small">Total registrados: <strong class="text-white"><?= count($clientes) ?></strong></div>
        </div>
        <form method="GET" class="d-flex gap-2 no-print">
            <input type="text" name="q" class="form-control form-control-sm bg-dark text-white border-secondary"
                   style="width: 240px;" placeholder="Buscar por nombre o correo..."
                   value="<?= htmlspecialchars($busqueda) ?>">
            <button type="submit" class="btn btn-sm btn-outline-light">
                <i class="bi bi-search"></i> Buscar
            </button>
            <?php if ($busqueda !== ''): ?>
                <a href="clientes.php" class="btn btn-sm btn-outline-secondary">Limpiar</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if ($errorDb !== ''): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errorDb) ?></div>
    <?php elseif (empty($clientes)): ?>
        <div class="alert alert-secondary text-dark">No hay clientes registrados todavía.</div>
    <?php else: ?>
        <div class="table-responsive border border-secondary rounded">
            <table class="table table-dark table-striped table-hover align-middle mb-0">
                <thead>
                <tr class="text-secondary border-secondary">
                    <th>ID</th>
                    <th>Cliente</th>
                    <th>Correo Electrónico</th>
                    <th>Teléfono (WhatsApp)</th>
                    <th>Dirección Registrada</th>
                    <th>Estado Cuenta</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($clientes as $c): ?>
                    <tr>
                        <td><strong>#<?= (int) $c['id_cliente'] ?></strong></td>
                        <td class="fw-semibold"><?= htmlspecialchars((string) $c['nombre']) ?></td>
                        <td><?= htmlspecialchars((string) ($c['email'] ?? '-')) ?></td>
                        <td class="text-success"><?= htmlspecialchars((string) $c['telefono']) ?></td>
                        <td><?= htmlspecialchars((string) $c['direccion']) ?></td>
                        <td><span class="badge bg-success">Activa / Verificada</span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
</body>
</html>