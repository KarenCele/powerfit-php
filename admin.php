<?php
session_start();
if (!isset($_SESSION['admin_powerfit'])) {
    header("Location: login.php");
    exit;
}

require_once 'config/conexion.php';

$msg = '';
$error = '';

// 1. LÓGICA: Alta de nuevo producto
if (isset($_POST['crear_producto'])) {
    $nombre       = trim($_POST['nombre'] ?? '');
    $descripcion  = trim($_POST['descripcion'] ?? '');
    $precio       = floatval($_POST['precio'] ?? 0);
    $stock        = intval($_POST['stock'] ?? 0);
    $id_categoria = intval($_POST['id_categoria'] ?? 0);
    $imagen       = 'default.jpg'; // Imagen por defecto

    if (!empty($nombre) && $precio > 0 && $id_categoria > 0) {
        $stmtInsert = $pdo->prepare("INSERT INTO Producto (nombre, descripcion, precio, stock, imagen, id_categoria) 
                                     VALUES (?, ?, ?, ?, ?, ?)");
        $stmtInsert->execute([$nombre, $descripcion, $precio, $stock, $imagen, $id_categoria]);
        $msg = "¡Producto '$nombre' dado de alta correctamente!";
    } else {
        $error = "Por favor, complete todos los campos obligatorios para el producto.";
    }
}

// 2. LÓGICA: Actualizar Stock o Precio existente
if (isset($_POST['actualizar'])) {
    $id          = intval($_POST['id_producto']);
    $nuevoStock  = intval($_POST['stock']);
    $nuevoPrecio = floatval($_POST['precio']);

    $stmt = $pdo->prepare("UPDATE Producto SET stock = ?, precio = ? WHERE id_producto = ?");
    $stmt->execute([$nuevoStock, $nuevoPrecio, $id]);
    $msg = "Producto actualizado correctamente.";
}

// 3. LÓGICA: Actualizar Estado de Envío (Delivery)
if (isset($_POST['cambiar_estado'])) {
    $idPedido    = intval($_POST['id_pedido']);
    $nuevoEstado = trim($_POST['estado_delivery']);

    $stmtEstado = $pdo->prepare("UPDATE Pedido SET estado_delivery = ? WHERE id_pedido = ?");
    $stmtEstado->execute([$nuevoEstado, $idPedido]);
    $msg = "Estado del pedido #$idPedido actualizado a '$nuevoEstado'.";
}

// Consultas de datos
$categorias = $pdo->query("SELECT * FROM Categoria ORDER BY nombre ASC")->fetchAll();
$productos  = $pdo->query("SELECT p.*, c.nombre AS categoria 
                           FROM Producto p 
                           LEFT JOIN Categoria c ON p.id_categoria = c.id_categoria 
                           ORDER BY p.id_producto DESC")->fetchAll();

$pedidos    = $pdo->query("SELECT ped.*, cli.nombre AS cliente, cli.telefono, cli.direccion 
                           FROM Pedido ped 
                           JOIN Cliente cli ON ped.id_cliente = cli.id_cliente 
                           ORDER BY ped.fecha DESC")->fetchAll();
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

    <!-- Navbar Admin -->
    <nav class="navbar navbar-dark bg-black border-bottom border-secondary px-4 py-3 sticky-top">
        <div class="container-fluid">
            <a class="logo-power fs-3" href="#">POWER<span>FIT</span> <small class="text-secondary fs-6">ADMIN</small></a>
            <div class="d-flex align-items-center gap-3">
                <a href="index.php" class="btn btn-outline-light btn-sm" target="_blank">
                    <i class="bi bi-shop"></i> Ver Tienda
                </a>
                <span class="small text-secondary d-none d-md-inline">Usuario: <strong><?= htmlspecialchars($_SESSION['admin_powerfit']) ?></strong></span>
                <a href="logout.php" class="btn btn-outline-danger btn-sm">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        
        <!-- Notificaciones -->
        <?php if (!empty($msg)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $msg ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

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
                                <input type="hidden" name="id_producto" value="<?= $p['id_producto'] ?>">
                                <td>
                                    <strong><?= htmlspecialchars($p['nombre']) ?></strong>
                                    <div class="small text-secondary"><?= htmlspecialchars($p['descripcion']) ?></div>
                                </td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($p['categoria'] ?? 'General') ?></span></td>
                                <td>
                                    <input type="number" step="0.01" name="precio" value="<?= $p['precio'] ?>" class="form-control form-control-sm bg-black text-white border-secondary" required>
                                </td>
                                <td>
                                    <input type="number" name="stock" value="<?= $p['stock'] ?>" class="form-control form-control-sm bg-black text-white border-secondary" required>
                                </td>
                                <td>
                                    <?php if ($p['stock'] > 0): ?>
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
                        <th style="width: 200px;">Actualizar Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($pedidos) > 0): ?>
                        <?php foreach ($pedidos as $ped): ?>
                            <tr>
                                <td><strong>#<?= $ped['id_pedido'] ?></strong></td>
                                <td class="small"><?= $ped['fecha'] ?></td>
                                <td><?= htmlspecialchars($ped['cliente']) ?></td>
                                <td>
                                    <div><i class="bi bi-telephone text-secondary"></i> <?= htmlspecialchars($ped['telefono']) ?></div>
                                    <div class="small text-secondary"><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($ped['direccion']) ?></div>
                                </td>
                                <td class="text-danger fw-bold fs-5">$<?= number_format($ped['monto_total'], 0, ',', '.') ?></td>
                                <td>
                                    <?php 
                                        $badgeColor = match($ped['estado_delivery']) {
                                            'Pendiente' => 'bg-warning text-dark',
                                            'En Preparación' => 'bg-info text-dark',
                                            'En Camino' => 'bg-primary',
                                            'Entregado' => 'bg-success',
                                            'Cancelado' => 'bg-danger',
                                            default => 'bg-secondary'
                                        };
                                    ?>
                                    <span class="badge <?= $badgeColor ?>"><?= $ped['estado_delivery'] ?></span>
                                </td>
                                <td>
                                    <form method="POST" class="d-flex gap-2">
                                        <input type="hidden" name="id_pedido" value="<?= $ped['id_pedido'] ?>">
                                        <select name="estado_delivery" class="form-select form-select-sm bg-black text-white border-secondary">
                                            <option value="Pendiente" <?= $ped['estado_delivery'] == 'Pendiente' ? 'selected' : '' ?>>Pendiente</option>
                                            <option value="En Preparación" <?= $ped['estado_delivery'] == 'En Preparación' ? 'selected' : '' ?>>En Preparación</option>
                                            <option value="En Camino" <?= $ped['estado_delivery'] == 'En Camino' ? 'selected' : '' ?>>En Camino</option>
                                            <option value="Entregado" <?= $ped['estado_delivery'] == 'Entregado' ? 'selected' : '' ?>>Entregado</option>
                                            <option value="Cancelado" <?= $ped['estado_delivery'] == 'Cancelado' ? 'selected' : '' ?>>Cancelado</option>
                                        </select>
                                        <button type="submit" name="cambiar_estado" class="btn btn-outline-light btn-sm" title="Guardar estado">
                                            <i class="bi bi-check-lg"></i>
                                        </button>
                                    </form>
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
                                    <option value="<?= $cat['id_categoria'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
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

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>