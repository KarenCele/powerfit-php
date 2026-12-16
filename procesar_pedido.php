<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$nombre    = trim($_POST['nombre'] ?? '');
$telefono  = trim($_POST['telefono'] ?? '');
$direccion = trim($_POST['direccion'] ?? '');
$email     = trim($_POST['email'] ?? '');
$carritoJson = $_POST['carrito_json'] ?? '[]';
$items = json_decode($carritoJson, true);

if (!is_array($items) || count($items) === 0) {
    $_SESSION['flash_error'] = 'Tu pedido está vacío.';
    header('Location: index.php');
    exit;
}

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['flash_error'] = 'Ingresá un correo electrónico válido para confirmar el pedido.';
    header('Location: index.php');
    exit;
}

$stmtCliente = $pdo->prepare('SELECT id_cliente, nombre, telefono, direccion, email FROM cliente WHERE email = :email LIMIT 1');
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
                    El correo <strong><?= htmlspecialchars($email) ?></strong> no figura registrado en nuestra tienda.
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

try {
    $pdo->beginTransaction();

    $montoTotal = 0;
    $productosValidados = [];

    $stmtProd = $pdo->prepare('SELECT id_producto, nombre, precio, stock FROM producto WHERE id_producto = :id FOR UPDATE');

    foreach ($items as $item) {
        $idProd = (int) ($item['id_producto'] ?? $item['id'] ?? 0);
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
            throw new RuntimeException("Stock insuficiente para " . $prod['nombre'] . ".");
        }

        $precioUnitario = (float) $prod['precio'];
        $montoTotal += $precioUnitario * $cantidad;

        $productosValidados[] = [
            'id_producto'     => $idProd,
            'cantidad'        => $cantidad,
            'precio_unitario' => $precioUnitario,
        ];
    }

    if (count($productosValidados) === 0) {
        throw new RuntimeException('No hay productos válidos en el pedido.');
    }

    $idCliente = (int) $cliente['id_cliente'];
    $direccionPedido = $direccion !== '' ? $direccion : (string) $cliente['direccion'];

    if ($nombre !== '' || $telefono !== '' || $direccion !== '') {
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
            'direccion'  => $direccion,
            'id_cliente' => $idCliente,
        ]);
    }

    $stmtPedido = $pdo->prepare(
        'INSERT INTO pedido (id_cliente, fecha, direccion, estado_delivery, monto_total)
         VALUES (:id_cliente, NOW(), :direccion, :estado_delivery, :monto_total)'
    );
    $stmtPedido->execute([
        'id_cliente'      => $idCliente,
        'direccion'       => $direccionPedido,
        'estado_delivery' => 'Pendiente',
        'monto_total'     => $montoTotal,
    ]);

    $idPedido = (int) $pdo->lastInsertId();

    $stmtDetalle = $pdo->prepare(
        'INSERT INTO detallepedido (id_pedido, id_producto, cantidad, precio_unitario)
         VALUES (:id_pedido, :id_producto, :cantidad, :precio_unitario)'
    );
    $stmtStock = $pdo->prepare(
        'UPDATE producto SET stock = stock - :cantidad WHERE id_producto = :id_producto'
    );

    foreach ($productosValidados as $pv) {
        $stmtDetalle->execute([
            'id_pedido'       => $idPedido,
            'id_producto'     => $pv['id_producto'],
            'cantidad'        => $pv['cantidad'],
            'precio_unitario' => $pv['precio_unitario'],
        ]);
        $stmtStock->execute([
            'cantidad'    => $pv['cantidad'],
            'id_producto' => $pv['id_producto'],
        ]);
    }

    $pdo->commit();
    $_SESSION['flash_pedido_ok'] = "¡Pedido N° {$idPedido} registrado correctamente! El área de delivery preparará su paquete.";
    header('Location: index.php');
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['flash_error'] = 'No se pudo registrar el pedido: ' . $e->getMessage();
    header('Location: index.php');
    exit;
}