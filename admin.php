<?php
session_start();
if (!isset($_SESSION['admin_powerfit'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/config/conexion.php';

$msg = '';
$error = '';

// 1. Alta de nuevo producto
if (isset($_POST['crear_producto'])) {
    $nombre       = trim($_POST['nombre'] ?? '');
    $descripcion  = trim($_POST['descripcion'] ?? '');
    $precio       = floatval($_POST['precio'] ?? 0);
    $stock        = intval($_POST['stock'] ?? 0);
    $id_categoria = intval($_POST['id_categoria'] ?? 0);
    $imagen       = 'default.jpg';

    if ($nombre !== '' && $precio > 0 && $id_categoria > 0) {
        $stmtInsert = $pdo->prepare(
            "INSERT INTO producto (nombre, descripcion, precio, stock, imagen, id_categoria)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmtInsert->execute([$nombre, $descripcion, $precio, $stock, $imagen, $id_categoria]);
        $msg = "¡Producto '" . htmlspecialchars($nombre) . "' dado de alta correctamente!";
    } else {
        $error = "Por favor, complete todos los campos obligatorios para el producto.";
    }
}

// 2. Actualizar stock o precio existente
if (isset($_POST['actualizar'])) {
    $id          = intval($_POST['id_producto'] ?? 0);
    $nuevoStock  = max(0, intval($_POST['stock'] ?? 0));
    $nuevoPrecio = max(0, floatval($_POST['precio'] ?? 0));

    $stmt = $pdo->prepare("UPDATE producto SET stock = ?, precio = ? WHERE id_producto = ?");
    $stmt->execute([$nuevoStock, $nuevoPrecio, $id]);
    $msg = "Producto actualizado correctamente.";
}

// 3. Actualizar estado de envío y reponer stock si pasa a Cancelado
if (isset($_POST['cambiar_estado'])) {
    $idPedido    = intval($_POST['id_pedido'] ?? 0);
    $nuevoEstado = trim($_POST['estado_delivery'] ?? 'Pendiente');

    try {
        $pdo->beginTransaction();

        $stmtActual = $pdo->prepare("SELECT estado_delivery FROM pedido WHERE id_pedido = ? FOR UPDATE");
        $stmtActual->execute([$idPedido]);
        $pedidoActual = $stmtActual->fetch();

        if ($pedidoActual) {
            $estadoAnterior = (string) ($pedidoActual['estado_delivery'] ?? '');

            $stmtEstado = $pdo->prepare("UPDATE pedido SET estado_delivery = ? WHERE id_pedido = ?");
            $stmtEstado->execute([$nuevoEstado, $idPedido]);

            if ($nuevoEstado === 'Cancelado' && $estadoAnterior !== 'Cancelado') {
                $stmtItems = $pdo->prepare("SELECT id_producto, cantidad FROM detallepedido WHERE id_pedido = ?");
                $stmtItems->execute([$idPedido]);
                $itemsPedido = $stmtItems->fetchAll();

                $stmtStock = $pdo->prepare("UPDATE producto SET stock = stock + ? WHERE id_producto = ?");
                foreach ($itemsPedido as $item) {
                    $stmtStock->execute([intval($item['cantidad']), intval($item['id_producto'])]);
                }
            }

            $pdo->commit();
            $msg = "Estado del pedido #$idPedido actualizado a '" . htmlspecialchars($nuevoEstado) . "'.";
        } else {
            $pdo->rollBack();
            $error = "No se encontró el pedido #$idPedido.";
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = "Error al actualizar el estado: " . $e->getMessage();
    }
}

$categorias = $pdo->query("SELECT * FROM categoria ORDER BY nombre ASC")->fetchAll();
$productos  = $pdo->query(
    "SELECT p.*, c.nombre AS categoria
     FROM producto p
     LEFT JOIN categoria c ON p.id_categoria = c.id_categoria
     ORDER BY p.id_producto DESC"
)->fetchAll();

$pedidos = $pdo->query(
    "SELECT ped.*, cli.nombre AS cliente, cli.telefono, cli.direccion
     FROM pedido ped
     JOIN cliente cli ON ped.id_cliente = cli.id_cliente
     ORDER BY ped.fecha DESC"
)->fetchAll();

$totalRecaudado = $pdo->query(
    "SELECT COALESCE(SUM(monto_total), 0) FROM pedido WHERE estado_delivery <> 'Cancelado'"
)->fetchColumn();
$pedidosTotales = count($pedidos);
$enviosPendientes = $pdo->query(
    "SELECT COUNT(*) FROM pedido WHERE estado_delivery IN ('Pendiente', 'En Preparación', 'En Camino')"
)->fetchColumn();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Control — POWERFIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body style="background-color: #0d0f12; color: #fff;">

    <nav class="navbar navbar-dark bg-black border-bottom border-secondary px-4 py-3 sticky-top">
        <div class="container-fluid">
            <a class="logo-power fs-3" href="index.php">POWER<span>FIT</span> <small class="text-secondary fs-6">ADMIN</small></a>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="index.php" class="btn btn-outline-light btn-sm" target="_blank">
                    <i class="bi bi-shop"></i> Ver Tienda
                </a>
                <a href="clientes.php" class="btn btn-outline-info btn-sm">
                    <i class="bi bi-people"></i> Ver Clientes
                </a>
                <a href="reportes.php" class="btn btn-outline-warning btn-sm">
                    <i class="bi bi-bar-chart"></i> Reportes Financieros
                </a>
                <span class="small text-secondary d-none d-md-inline ms-1">Usuario: <strong><?= htmlspecialchars((string) $_SESSION['admin_powerfit']) ?></strong></span>
                <a href="logout.php" class="btn btn-outline-danger btn-sm">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container my-5">

        <?php if (!empty($msg)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $msg ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Indicadores principales -->
        <div class="row g-3 mb-5">
            <div class="col-md-4">
                <div class="card bg-dark border-secondary text-light">
                    <div class="card-body">
                        <div class="small text-secondary">TOTAL RECAUDADO</div>
                        <div class="fs-3 fw-bold text-success">$<?= number_format((float) $totalRecaudado, 0, ',', '.') ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-dark border-secondary text-light">
                    <div class="card-body">
                        <div class="small text-secondary">PEDIDOS TOTALES</div>
                        <div class="fs-3 fw-bold text-info"><?= (int) $pedidosTotales ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-dark border-secondary text-light">
                    <div class="card-body">
                        <div class="small text-secondary">ENVÍOS PENDIENTES</div>
                        <div class="fs-3 fw-bold text-warning"><?= (int) $enviosPendientes ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Encabezado y Botón Nuevo Producto -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="impact-title fs-2 mb-0">Control de Stock y Precios</h3>
            <button class="btn btn-danger fw-bold" data-bs-toggle="modal" data-bs-target="#modalNuevoProducto">
                <i class="bi bi-plus-lg"></i> NUEVO PRODUCTO
            </button>
        </div>

        <!-- Tabla de Stock -->
        <div class="table-responsive mb-5 border border-secondary rounded">
            <table class="table table-dark table-striped align-middle mb-0">
                <thead>
                    <tr class="text-danger border-bottom border-secondary">
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th style="width: 160px;">Precio ($)</th>
                        <th style="width: 140px;">Stock</th>
                        <th>Estado Visual</th>
                        <th style="width: 120px;">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $p): ?>
                        <tr>
                            <form method="POST">
                                <input type="hidden" name="id_producto" value="<?= (int) $p['id_producto'] ?>">
                                <td>
                                    <strong><?= htmlspecialchars((string) $p['nombre']) ?></strong>
                                    <div class="small text-secondary"><?= htmlspecialchars((string) $p['descripcion']) ?></div>
                                </td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars((string) ($p['categoria'] ?? 'General')) ?></span></td>
                                <td>
                                    <input type="number" step="0.01" name="precio" value="<?= htmlspecialchars((string) $p['precio']) ?>" class="form-control form-control-sm bg-black text-white border-secondary" required>
                                </td>
                                <td>
                                    <input type="number" name="stock" value="<?= (int) $p['stock'] ?>" class="form-control form-control-sm bg-black text-white border-secondary" required>
                                </td>
                                <td>
                                    <?php if ((int) $p['stock'] > 0): ?>
                                        <span class="badge bg-success">Disponible</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Sin Stock</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button type="submit" name="actualizar" class="btn btn-powerfit btn-sm w-100">Guardar</button>
                                </td>
                            </form>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Tabla de Pedidos y Actualización de Envíos -->
        <h3 class="impact-title fs-2 mb-3">Gestión de Envíos (Delivery)</h3>
        <div class="table-responsive border border-secondary rounded">
            <table class="table table-dark table-hover align-middle mb-0">
                <thead>
                    <tr class="text-danger border-bottom border-secondary">
                        <th>N° Pedido</th>
                        <th>Fecha</th>
                        <th>Cliente</th>
                        <th>Contacto / Dirección</th>
                        <th>Monto Total</th>
                        <th>Estado Actual</th>
                        <th style="width: 250px;">Actualizar / Imprimir</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($pedidos) > 0): ?>
                        <?php foreach ($pedidos as $ped): ?>
                            <tr>
                                <td><strong>#<?= (int) $ped['id_pedido'] ?></strong></td>
                                <td class="small"><?= htmlspecialchars((string) $ped['fecha']) ?></td>
                                <td><?= htmlspecialchars((string) $ped['cliente']) ?></td>
                                <td>
                                    <div><i class="bi bi-telephone text-secondary"></i> <?= htmlspecialchars((string) $ped['telefono']) ?></div>
                                    <div class="small text-secondary"><i class="bi bi-geo-alt"></i> <?= htmlspecialchars((string) $ped['direccion']) ?></div>
                                </td>
                                <td class="text-danger fw-bold fs-5">$<?= number_format((float) $ped['monto_total'], 0, ',', '.') ?></td>
                                <td>
                                    <?php
                                        $estadoActual = (string) $ped['estado_delivery'];
                                        $badgeColor = match($estadoActual) {
                                            'Pendiente' => 'bg-warning text-dark',
                                            'En Preparación' => 'bg-info text-dark',
                                            'En Camino' => 'bg-primary',
                                            'Entregado' => 'bg-success',
                                            'Cancelado' => 'bg-danger',
                                            default => 'bg-secondary'
                                        };
                                    ?>
                                    <span class="badge <?= $badgeColor ?>"><?= htmlspecialchars($estadoActual) ?></span>
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        <form method="POST" class="d-flex gap-1">
                                            <input type="hidden" name="id_pedido" value="<?= (int) $ped['id_pedido'] ?>">
                                            <select name="estado_delivery" class="form-select form-select-sm bg-black text-white border-secondary">
                                                <option value="Pendiente" <?= $estadoActual === 'Pendiente' ? 'selected' : '' ?>>Pendiente</option>
                                                <option value="En Preparación" <?= $estadoActual === 'En Preparación' ? 'selected' : '' ?>>En Preparación</option>
                                                <option value="En Camino" <?= $estadoActual === 'En Camino' ? 'selected' : '' ?>>En Camino</option>
                                                <option value="Entregado" <?= $estadoActual === 'Entregado' ? 'selected' : '' ?>>Entregado</option>
                                                <option value="Cancelado" <?= $estadoActual === 'Cancelado' ? 'selected' : '' ?>>Cancelado</option>
                                            </select>
                                            <button type="submit" name="cambiar_estado" class="btn btn-outline-light btn-sm" title="Guardar estado">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </form>
                                        <a href="imprimir_etiqueta.php?id=<?= (int) $ped['id_pedido'] ?>" target="_blank" class="btn btn-outline-secondary btn-sm">
                                            <i class="bi bi-printer"></i> Imprimir
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-4">No hay pedidos registrados hasta el momento.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

    <!-- Modal: Formulario Alta de Producto -->
    <div class="modal fade" id="modalNuevoProducto" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content bg-dark text-white border border-secondary">
                <div class="modal-header border-bottom border-secondary">
                    <h5 class="modal-title impact-title fs-3">NUEVO PRODUCTO</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label text-secondary small">Nombre del Producto *</label>
                            <input type="text" name="nombre" class="form-control bg-black text-white border-secondary" placeholder="Ej: Barra Proteica Power" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-secondary small">Categoría *</label>
                            <select name="id_categoria" class="form-select bg-black text-white border-secondary" required>
                                <option value="">Seleccione una categoría</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?= (int) $cat['id_categoria'] ?>"><?= htmlspecialchars((string) $cat['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-secondary small">Precio ($) *</label>
                                <input type="number" step="0.01" name="precio" class="form-control bg-black text-white border-secondary" placeholder="0.00" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label text-secondary small">Stock Inicial *</label>
                                <input type="number" name="stock" class="form-control bg-black text-white border-secondary" value="1" min="0" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-secondary small">Descripción</label>
                            <textarea name="descripcion" rows="3" class="form-control bg-black text-white border-secondary" placeholder="Detalles de presentación o sabor..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-top border-secondary">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="crear_producto" class="btn btn-powerfit px-4">DAR DE ALTA</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>