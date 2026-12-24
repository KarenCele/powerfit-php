<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$nombre           = trim($_POST['nombre'] ?? '');
$telefono         = trim($_POST['telefono'] ?? '');
$direccion        = trim($_POST['direccion'] ?? '');
$email            = trim($_POST['email'] ?? '');
$modalidadEntrega = trim($_POST['modalidad_entrega'] ?? 'Envío a domicilio (Delivery)');
$sucursalRetiro   = trim($_POST['sucursal_retiro'] ?? '');
$metodoPago       = trim($_POST['metodo_pago'] ?? 'Efectivo');
$carritoRaw       = $_POST['datos_carrito'] ?? ($_POST['carrito_json'] ?? '[]');
$items            = json_decode($carritoRaw, true);

if (!is_array($items) || count($items) === 0) {
    header('Location: index.php');
    exit;
}

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die('Ingresá un correo electrónico válido para confirmar el pedido.');
}

// Validación y normalización de modalidad y sucursal de retiro
$esRetiro = stripos($modalidadEntrega, 'retiro') !== false;
$sucursalesValidas = [
    'Zona Sur'   => 'Flor del Aire 19',
    'Zona Oeste' => '8 de Diciembre y C. Barcelona',
];

if ($esRetiro) {
    if (!array_key_exists($sucursalRetiro, $sucursalesValidas)) {
        $sucursalRetiro = 'Zona Sur';
    }
    $etiquetaModalidad   = 'Retiro en local - ' . $sucursalRetiro;
    $direccionBase       = 'Retiro en ' . $sucursalRetiro . ' (' . $sucursalesValidas[$sucursalRetiro] . ')';
    $direccionConDetalle = $direccionBase . ' [' . $etiquetaModalidad . ' - ' . $metodoPago . ']';
} else {
    $etiquetaModalidad   = 'Delivery';
    $direccionConDetalle = $direccion !== ''
        ? $direccion . ' [' . $etiquetaModalidad . ' - ' . $metodoPago . ']'
        : '';
}

$stmtCliente = $pdo->prepare(
    'SELECT id_cliente, nombre, telefono, direccion, email
     FROM cliente
     WHERE LOWER(email) = LOWER(:email)
     LIMIT 1'
);
$stmtCliente->execute(['email' => $email]);
$cliente = $stmtCliente->fetch();

if (!$cliente):
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cuenta requerida | POWERFIT</title>
    <link rel="icon" type="image/jpeg" href="img/logopfjpeg.jpeg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-black text-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card bg-dark border-secondary text-light shadow-lg" style="max-width: 520px; width: 100%;">
        <div class="card-body p-4 text-center">
            <div class="fw-bold fs-4 mb-3">
                <span class="text-white">POWER</span><span class="text-danger">FIT</span>
            </div>
            <div class="alert alert-warning text-dark fw-medium mb-4" role="alert">
                ¡Atención! Para realizar una compra tenés que tener una cuenta registrada.
                <div class="mt-2 small">
                    El correo <strong><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></strong> no figura registrado en nuestra tienda.
                </div>
            </div>
            <a href="registro.php?email=<?= urlencode($email) ?>&nombre=<?= urlencode($nombre) ?>&telefono=<?= urlencode($telefono) ?>&direccion=<?= urlencode($direccion) ?>"
               class="btn btn-danger w-100 fw-bold py-2 mb-2">
                REGISTRARME AHORA
            </a>
            <a href="index.php" class="btn btn-outline-secondary w-100 text-light">
                Volver al carrito
            </a>
        </div>
    </div>
</body>
</html>
<?php
    exit;
endif;

if ($direccionConDetalle === '') {
    $direccionConDetalle = (string) $cliente['direccion'];
}

try {
    $pdo->beginTransaction();

    $montoTotal = 0.0;
    $productosValidados = [];

    $stmtProd = $pdo->prepare(
        'SELECT id_producto, nombre, precio, stock
         FROM producto
         WHERE id_producto = :id
         FOR UPDATE'
    );

    foreach ($items as $item) {
        $idProd   = (int) ($item['id_producto'] ?? $item['id'] ?? 0);
        $cantidad = max(1, (int) ($item['cantidad'] ?? 1));

        if ($idProd <= 0) {
            continue;
        }

        $stmtProd->execute(['id' => $idProd]);
        $prod = $stmtProd->fetch();
        if (!$prod) {
            throw new RuntimeException("Producto #$idProd no encontrado.");
        }

        $stockActual = (int) $prod['stock'];
        if ($stockActual < $cantidad) {
            throw new RuntimeException('Stock insuficiente para ' . $prod['nombre'] . '.');
        }

        $precioUnitario = (float) $prod['precio'];
        $montoTotal += $precioUnitario * $cantidad;

        $productosValidados[] = [
            'id_producto' => $idProd,
            'cantidad'    => $cantidad,
        ];
    }

    if (count($productosValidados) === 0) {
        throw new RuntimeException('No hay productos válidos en el pedido.');
    }

    $idCliente = (int) $cliente['id_cliente'];

    if ($nombre !== '' || $telefono !== '' || $direccionConDetalle !== '') {
        $stmtUpdCli = $pdo->prepare(
            'UPDATE cliente
             SET nombre = COALESCE(NULLIF(:nombre, ""), nombre),
                 telefono = COALESCE(NULLIF(:telefono, ""), telefono),
                 direccion = COALESCE(NULLIF(:direccion, ""), direccion)
             WHERE id_cliente = :id_cliente'
        );
        $stmtUpdCli->execute([
            'nombre'     => $nombre,
            'telefono'   => $telefono,
            'direccion'  => $direccionConDetalle,
            'id_cliente' => $idCliente,
        ]);
    }

    // Nace pendiente de pago y sin descontar stock definitivo (estilo Mercado Libre).
    $stmtPedido = $pdo->prepare(
        'INSERT INTO pedido (id_cliente, fecha, monto_total, estado_delivery, stock_descontado)
         VALUES (:id_cliente, NOW(), :monto_total, :estado_delivery, 0)'
    );
    $stmtPedido->execute([
        'id_cliente'      => $idCliente,
        'monto_total'     => $montoTotal,
        'estado_delivery' => 'Pendiente',
    ]);

    $idPedido = (int) $pdo->lastInsertId();

    $stmtDetalle = $pdo->prepare(
        'INSERT INTO detallepedido (id_pedido, id_producto, cantidad)
         VALUES (:id_pedido, :id_producto, :cantidad)'
    );

    foreach ($productosValidados as $pv) {
        $stmtDetalle->execute([
            'id_pedido'   => $idPedido,
            'id_producto' => $pv['id_producto'],
            'cantidad'    => $pv['cantidad'],
        ]);
    }

    $pdo->commit();
    $_SESSION['cliente_email'] = $email;
    header('Location: index.php?pedido=exito&nro=' . $idPedido);
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Error procesar_pedido: ' . $e->getMessage());
    die('No se pudo registrar el pedido: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}