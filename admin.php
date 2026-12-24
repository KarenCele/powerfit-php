<?php
session_start();
if (!isset($_SESSION['admin_powerfit'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/stock_pedidos.php';

$msg = '';
$error = '';

if (!is_dir(__DIR__ . '/img')) {
    @mkdir(__DIR__ . '/img', 0777, true);
}

// 1. Alta de nuevo producto (con soporte para nueva categoría e imagen)
if (isset($_POST['crear_producto'])) {
    $nombre          = trim($_POST['nombre'] ?? '');
    $descripcion     = trim($_POST['descripcion'] ?? '');
    $precio          = floatval($_POST['precio'] ?? 0);
    $stock           = max(0, intval($_POST['stock'] ?? 0));
    $categoriaSelect = $_POST['id_categoria'] ?? '';
    $nuevaCategoria  = trim($_POST['nueva_categoria'] ?? '');
    $imagenUrl       = trim($_POST['imagen_url'] ?? '');
    $imagen          = 'default.jpg';

    try {
        if ($categoriaSelect === 'nueva') {
            if ($nuevaCategoria === '') {
                throw new Exception("Ingresá el nombre de la nueva categoría.");
            }
            $stmtCat = $pdo->prepare("SELECT id_categoria FROM categoria WHERE LOWER(nombre) = LOWER(?) LIMIT 1");
            $stmtCat->execute([$nuevaCategoria]);
            $catExistente = $stmtCat->fetchColumn();

            if ($catExistente) {
                $id_categoria = (int) $catExistente;
            } else {
                $insCat = $pdo->prepare("INSERT INTO categoria (nombre) VALUES (?)");
                $insCat->execute([$nuevaCategoria]);
                $id_categoria = (int) $pdo->lastInsertId();
            }
        } else {
            $id_categoria = intval($categoriaSelect);
        }

        if ($nombre === '' || $precio <= 0 || $id_categoria <= 0) {
            throw new Exception("Por favor, complete todos los campos obligatorios para el producto.");
        }

        if (!empty($_FILES['imagen_archivo']['name']) && $_FILES['imagen_archivo']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['imagen_archivo']['name'], PATHINFO_EXTENSION));
            $permitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (in_array($ext, $permitidas, true)) {
                $nombreArchivo = 'prod_' . time() . '_' . rand(100, 999) . '.' . $ext;
                if (move_uploaded_file($_FILES['imagen_archivo']['tmp_name'], __DIR__ . '/img/' . $nombreArchivo)) {
                    $imagen = $nombreArchivo;
                }
            }
        } elseif ($imagenUrl !== '') {
            $imagen = $imagenUrl;
        }

        $stmtInsert = $pdo->prepare(
            "INSERT INTO producto (nombre, descripcion, precio, stock, imagen, id_categoria)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmtInsert->execute([$nombre, $descripcion, $precio, $stock, $imagen, $id_categoria]);
        $msg = "¡Producto '" . htmlspecialchars($nombre) . "' dado de alta correctamente!";
    } catch (Throwable $e) {
        $error = $e->getMessage();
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

// 2b. Eliminar producto si no tiene detalle de pedidos
if (isset($_POST['eliminar_producto'])) {
    $idEliminar = intval($_POST['id_producto'] ?? 0);
    try {
        $stmtDel = $pdo->prepare("DELETE FROM producto WHERE id_producto = ?");
        $stmtDel->execute([$idEliminar]);
        $msg = "Producto eliminado correctamente.";
    } catch (Throwable $e) {
        $error = "No se puede eliminar el producto porque está asociado a pedidos existentes.";
    }
}

// 3. Actualizar estado de envío y sincronizar stock
if (isset($_POST['cambiar_estado'])) {
    $idPedido    = intval($_POST['id_pedido'] ?? 0);
    $nuevoEstado = trim($_POST['estado_delivery'] ?? 'Pendiente');

    try {
        $stmtActual = $pdo->prepare("SELECT estado_delivery FROM pedido WHERE id_pedido = ? LIMIT 1");
        $stmtActual->execute([$idPedido]);
        $pedidoActual = $stmtActual->fetch();

        if (!$pedidoActual) {
            $error = "No se encontró el pedido #$idPedido.";
        } else {
            $stmtEstado = $pdo->prepare("UPDATE pedido SET estado_delivery = ? WHERE id_pedido = ?");
            $stmtEstado->execute([$nuevoEstado, $idPedido]);

            sincronizarStockPedido($pdo, $idPedido, $nuevoEstado);

            $msg = "Estado del pedido #$idPedido actualizado a '" . htmlspecialchars($nuevoEstado, ENT_QUOTES, 'UTF-8') . "'.";
        }
    } catch (Throwable $e) {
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
     ORDER BY ped.fecha DESC, ped.id_pedido DESC"
)->fetchAll();

$detallesPorPedido = [];
try {
    $stmtDet = $pdo->query(
        "SELECT dp.id_pedido, dp.cantidad, pr.nombre
         FROM detallepedido dp
         LEFT JOIN producto pr ON dp.id_producto = pr.id_producto"
    );
    foreach ($stmtDet->fetchAll() as $rowDet) {
        $pid  = (int) $rowDet['id_pedido'];
        $cant = (int) $rowDet['cantidad'];
        $nom  = (string) ($rowDet['nombre'] ?? 'Producto');
        $detallesPorPedido[$pid][] = $cant . "x " . $nom;
    }
} catch (Throwable $e) {
    $detallesPorPedido = [];
}

$totalRecaudado = $pdo->query(
    "SELECT COALESCE(SUM(monto_total), 0) FROM pedido WHERE LOWER(estado_delivery) <> 'cancelado'"
)->fetchColumn();
$pedidosTotales = count($pedidos);
$enviosPendientes = $pdo->query(
    "SELECT COUNT(*) FROM pedido WHERE estado_delivery IN ('Pendiente', 'Pagado', 'En Preparación', 'En Camino')"
)->fetchColumn();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POWERFIT ADMIN</title>
    <link rel="icon" type="image/jpeg" href="img/logopfjpeg.jpeg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body style="background-color: #0d0f12; color: #fff;">

    <nav class="navbar navbar-dark bg-black border-bottom border-secondary px-4 py-3 sticky-top">
        <div class="container-fluid">
            <a class="logo-power fs-3 d-flex align-items-center gap-2" href="index.php">
                <img src="img/logopfjpeg.jpeg" alt="POWERFIT" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover;" class="border border-danger">
                <span>POWER<span>FIT</span> <small class="text-secondary fs-6">ADMIN</small></span>
            </a>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="index.php" class="btn btn-outline-light btn-sm" target="_blank">
                    <i class="bi bi-shop"></i> Ver Tienda
                </a>
                <a href="clientes.php" class="btn btn-info btn-sm text-dark fw-bold">
                    <i class="bi bi-people-fill"></i> VER CLIENTES
                </a>
                <a href="reportes.php" class="btn btn-warning btn-sm text-dark fw-bold">
                    <i class="bi bi-graph-up-arrow"></i> Reportes Financieros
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
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-secondary">TOTAL RECAUDADO</div>
                            <div class="fs-3 fw-bold text-success">$<?= number_format((float) $totalRecaudado, 0, ',', '.') ?></div>
                        </div>
                        <i class="bi bi-cash-stack fs-1 text-warning opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-dark border-secondary text-light">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-secondary">PEDIDOS TOTALES</div>
                            <div class="fs-3 fw-bold text-info"><?= (int) $pedidosTotales ?></div>
                        </div>
                        <i class="bi bi-box-seam fs-1 text-secondary opacity-50"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-dark border-secondary text-light">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-secondary">ENVÍOS PENDIENTES</div>
                            <div class="fs-3 fw-bold text-warning"><?= (int) $enviosPendientes ?></div>
                        </div>
                        <i class="bi bi-truck fs-1 text-secondary opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Encabezado, Buscador y Botón Nuevo Producto -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <h3 class="impact-title fs-2 mb-0">CONTROL DE STOCK Y PRECIOS</h3>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <div class="input-group input-group-sm" style="width: 260px;">
                    <input type="text" id="buscarProducto" class="form-control bg-black text-white border-secondary" placeholder="Buscar producto...">
                    <span class="input-group-text bg-dark text-light border-secondary"><i class="bi bi-search"></i></span>
                    <button type="button" id="limpiarBusqueda" class="btn btn-outline-secondary text-light" title="Limpiar búsqueda">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
                <button class="btn btn-danger fw-bold btn-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#modalNuevoProducto">
                    <i class="bi bi-plus-lg"></i> + NUEVO PRODUCTO
                </button>
            </div>
        </div>

        <!-- Tabla de Stock -->
        <div class="table-responsive mb-3 border border-secondary rounded">
            <table class="table table-dark table-striped align-middle mb-0" id="tablaProductos">
                <thead>
                    <tr class="text-light border-bottom border-secondary">
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th style="width: 160px;">Precio ($)</th>
                        <th style="width: 120px;">Stock</th>
                        <th>Estado Visual</th>
                        <th style="width: 170px;">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $p): ?>
                        <?php $pidProd = (int) $p['id_producto']; ?>
                        <tr class="fila-producto" data-nombre="<?= strtolower(htmlspecialchars((string) $p['nombre'] . ' ' . (string) $p['descripcion'])) ?>">
                            <td>
                                <strong><?= htmlspecialchars((string) $p['nombre']) ?></strong>
                                <div class="small text-secondary"><?= htmlspecialchars((string) $p['descripcion']) ?></div>
                            </td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars((string) ($p['categoria'] ?? 'General')) ?></span></td>
                            <td>
                                <input type="number" step="0.01" form="form-prod-<?= $pidProd ?>" name="precio" value="<?= htmlspecialchars((string) $p['precio']) ?>" class="form-control form-control-sm bg-black text-white border-secondary" required>
                            </td>
                            <td>
                                <input type="number" form="form-prod-<?= $pidProd ?>" name="stock" value="<?= (int) $p['stock'] ?>" class="form-control form-control-sm bg-black text-white border-secondary" required>
                            </td>
                            <td>
                                <?php if ((int) $p['stock'] > 0): ?>
                                    <span class="badge bg-success">Disponible</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Sin Stock</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form id="form-prod-<?= $pidProd ?>" method="POST" class="d-inline"></form>
                                <input type="hidden" form="form-prod-<?= $pidProd ?>" name="id_producto" value="<?= $pidProd ?>">
                                <div class="d-flex gap-1 align-items-center">
                                    <button type="submit" form="form-prod-<?= $pidProd ?>" name="actualizar" class="btn btn-danger btn-sm fw-bold">Guardar</button>
                                    <button type="button" class="btn btn-outline-warning btn-sm" title="Editar" onclick="document.querySelector('#form-prod-<?= $pidProd ?> [name=precio]').focus()">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar este producto?');">
                                        <input type="hidden" name="id_producto" value="<?= $pidProd ?>">
                                        <button type="submit" name="eliminar_producto" class="btn btn-outline-secondary btn-sm" title="Eliminar">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Paginación visual -->
        <div class="d-flex justify-content-end mb-5" id="paginacionProductos"></div>

        <!-- Tabla de Pedidos y Actualización de Envíos -->
        <h3 class="impact-title fs-2 mb-3">GESTIÓN DE ENVÍOS (DELIVERY / RETIRO)</h3>
        <div class="table-responsive border border-secondary rounded">
            <table class="table table-dark table-hover align-middle mb-0">
                <thead>
                    <tr class="text-light border-bottom border-secondary">
                        <th>N° Pedido</th>
                        <th>Fecha</th>
                        <th>Cliente</th>
                        <th>Contacto / Dirección</th>
                        <th>Productos / Detalle</th>
                        <th>Monto Total</th>
                        <th>Estado Actual</th>
                        <th>Actualizar Estado</th>
                        <th>Etiqueta</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($pedidos) > 0): ?>
                        <?php foreach ($pedidos as $ped): ?>
                            <?php
                                $idPed      = (int) $ped['id_pedido'];
                                $listaItems = $detallesPorPedido[$idPed] ?? [];
                                $dirTexto   = (string) ($ped['direccion'] ?? '');
                                $esRetiro   = stripos($dirTexto, 'Retiro en') !== false;
                                $sucLabel   = stripos($dirTexto, 'Zona Oeste') !== false ? 'Zona Oeste' : 'Zona Sur';
                            ?>
                            <tr>
                                <td><strong>#<?= $idPed ?></strong></td>
                                <td class="small"><?= htmlspecialchars((string) $ped['fecha']) ?></td>
                                <td><?= htmlspecialchars((string) $ped['cliente']) ?></td>
                                <td>
                                    <div><i class="bi bi-telephone text-secondary"></i> <?= htmlspecialchars((string) $ped['telefono']) ?></div>
                                    <div class="mb-1">
                                        <?php if ($esRetiro): ?>
                                            <span class="badge bg-warning text-dark">Retiro: <?= htmlspecialchars($sucLabel) ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-info text-dark">Delivery</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="small text-secondary"><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($dirTexto) ?></div>
                                </td>
                                <td class="small text-warning fw-semibold">
                                    <?php if (!empty($listaItems)): ?>
                                        <?php foreach ($listaItems as $lineaItem): ?>
                                            <div><?= htmlspecialchars($lineaItem) ?></div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="text-secondary fst-italic">Detalle no registrado</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-danger fw-bold fs-5">$<?= number_format((float) $ped['monto_total'], 0, ',', '.') ?></td>
                                <td>
                                    <?php
                                        $estadoActual = (string) $ped['estado_delivery'];
                                        $badgeColor = match($estadoActual) {
                                            'Pendiente' => 'bg-warning text-dark',
                                            'Pagado' => 'bg-success text-light',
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
                                    <form method="POST" class="d-flex gap-1">
                                        <input type="hidden" name="id_pedido" value="<?= $idPed ?>">
                                        <select name="estado_delivery" class="form-select form-select-sm bg-black text-white border-secondary" style="width: 140px;">
                                            <option value="Pendiente" <?= $estadoActual === 'Pendiente' ? 'selected' : '' ?>>Pendiente</option>
                                            <option value="Pagado" <?= $estadoActual === 'Pagado' ? 'selected' : '' ?>>Pagado</option>
                                            <option value="En Preparación" <?= $estadoActual === 'En Preparación' ? 'selected' : '' ?>>En Preparación</option>
                                            <option value="En Camino" <?= $estadoActual === 'En Camino' ? 'selected' : '' ?>>En Camino</option>
                                            <option value="Entregado" <?= $estadoActual === 'Entregado' ? 'selected' : '' ?>>Entregado</option>
                                            <option value="Cancelado" <?= $estadoActual === 'Cancelado' ? 'selected' : '' ?>>Cancelado</option>
                                        </select>
                                        <button type="submit" name="cambiar_estado" class="btn btn-outline-light btn-sm" title="Guardar estado">
                                            <i class="bi bi-check-lg"></i>
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <a href="imprimir_etiqueta.php?id=<?= $idPed ?>" target="_blank" class="btn btn-warning btn-sm text-dark fw-bold">
                                        <i class="bi bi-printer"></i> Imprimir
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-secondary py-4">No hay pedidos registrados hasta el momento.</td>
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
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label text-secondary small">Nombre del Producto *</label>
                            <input type="text" name="nombre" class="form-control bg-black text-white border-secondary" placeholder="Ej: Barra Proteica Power" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-secondary small">Categoría *</label>
                            <select name="id_categoria" id="selectCategoria" class="form-select bg-black text-white border-secondary" required onchange="toggleNuevaCategoria()">
                                <option value="">Seleccione una categoría</option>
                                <option value="nueva">+ Nueva Categoría...</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?= (int) $cat['id_categoria'] ?>"><?= htmlspecialchars((string) $cat['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3 d-none" id="contenedorNuevaCategoria">
                            <label class="form-label text-warning small">Nombre de la nueva categoría *</label>
                            <input type="text" name="nueva_categoria" id="inputNuevaCategoria" class="form-control bg-black text-white border-warning" placeholder="Ej: Equipamiento">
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
                            <label class="form-label text-secondary small">Foto del Producto (Archivo local o foto)</label>
                            <input type="file" name="imagen_archivo" accept="image/*" class="form-control form-control-sm bg-black text-white border-secondary">
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-secondary small">O enlace directo de imagen (URL Web)</label>
                            <input type="text" name="imagen_url" class="form-control form-control-sm bg-black text-white border-secondary" placeholder="https://ejemplo.com/imagen.jpg">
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
    <script>
        function toggleNuevaCategoria() {
            const sel  = document.getElementById('selectCategoria');
            const cont = document.getElementById('contenedorNuevaCategoria');
            const inp  = document.getElementById('inputNuevaCategoria');
            if (sel.value === 'nueva') {
                cont.classList.remove('d-none');
                inp.required = true;
            } else {
                cont.classList.add('d-none');
                inp.required = false;
                inp.value = '';
            }
        }

        (function () {
            const porPagina = 5;
            let paginaActual = 1;
            const filas = Array.from(document.querySelectorAll('#tablaProductos tbody tr.fila-producto'));
            const buscador = document.getElementById('buscarProducto');
            const btnLimpiar = document.getElementById('limpiarBusqueda');
            const pagCont = document.getElementById('paginacionProductos');

            function renderizarTabla() {
                const filtro = (buscador ? buscador.value : '').trim().toLowerCase();
                const filtradas = filas.filter(f => (f.dataset.nombre || '').includes(filtro));
                const totalPaginas = Math.max(1, Math.ceil(filtradas.length / porPagina));
                if (paginaActual > totalPaginas) paginaActual = 1;

                const inicio = (paginaActual - 1) * porPagina;
                const fin = inicio + porPagina;

                filas.forEach(f => f.style.display = 'none');
                filtradas.slice(inicio, fin).forEach(f => f.style.display = '');

                if (!pagCont) return;
                if (filtradas.length <= porPagina) {
                    pagCont.innerHTML = '';
                    return;
                }

                let html = '<div class="btn-group btn-group-sm">';
                html += `<button type="button" class="btn btn-outline-secondary text-light" ${paginaActual === 1 ? 'disabled' : ''} data-page="${paginaActual - 1}">Anterior</button>`;
                for (let i = 1; i <= totalPaginas; i++) {
                    const activeClass = i === paginaActual ? 'btn-danger fw-bold' : 'btn-outline-secondary text-light';
                    html += `<button type="button" class="btn ${activeClass}" data-page="${i}">${i}</button>`;
                }
                html += `<button type="button" class="btn btn-outline-secondary text-light" ${paginaActual === totalPaginas ? 'disabled' : ''} data-page="${paginaActual + 1}">Siguiente</button>`;
                html += '</div>';
                pagCont.innerHTML = html;

                pagCont.querySelectorAll('button[data-page]').forEach(btn => {
                    btn.addEventListener('click', () => {
                        paginaActual = parseInt(btn.getAttribute('data-page'), 10);
                        renderizarTabla();
                    });
                });
            }

            if (buscador) {
                buscador.addEventListener('input', () => {
                    paginaActual = 1;
                    renderizarTabla();
                });
            }
            if (btnLimpiar && buscador) {
                btnLimpiar.addEventListener('click', () => {
                    buscador.value = '';
                    paginaActual = 1;
                    renderizarTabla();
                    buscador.focus();
                });
            }
            renderizarTabla();
        })();
    </script>
</body>
</html>