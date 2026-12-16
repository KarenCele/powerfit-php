<?php
// procesar_pedido.php
require_once 'config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre    = trim($_POST['nombre'] ?? '');
    $telefono  = trim($_POST['telefono'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $carritoRaw = $_POST['datos_carrito'] ?? '[]';
    $carrito   = json_decode($carritoRaw, true);

    if (empty($nombre) || empty($telefono) || empty($direccion) || empty($carrito)) {
        die("Error: Faltan datos esenciales para registrar el pedido.");
    }

    try {
        $pdo->beginTransaction();

        // 1. Registrar o actualizar cliente
        $stmtCli = $pdo->prepare("INSERT INTO Cliente (nombre, telefono, direccion, email) 
                                  VALUES (?, ?, ?, ?)");
        $stmtCli->execute([$nombre, $telefono, $direccion, $email]);
        $idCliente = $pdo->lastInsertId();

        // 2. Calcular monto total
        $montoTotal = 0;
        foreach ($carrito as $item) {
            $montoTotal += $item['precio'] * $item['cantidad'];
        }

        // 3. Crear el Pedido
        $stmtPed = $pdo->prepare("INSERT INTO Pedido (monto_total, estado_delivery, id_cliente) 
                                  VALUES (?, 'Pendiente', ?)");
        $stmtPed->execute([$montoTotal, $idCliente]);
        $idPedido = $pdo->lastInsertId();

        // 4. Detalle de los artículos e impacto en stock
        $stmtDet = $pdo->prepare("INSERT INTO DetallePedido (id_pedido, id_producto, cantidad, precio_unitario) 
                                  VALUES (?, ?, ?, ?)");
        $stmtStock = $pdo->prepare("UPDATE Producto SET stock = stock - ? WHERE id_producto = ?");

        foreach ($carrito as $item) {
            $stmtDet->execute([$idPedido, $item['id'], $item['cantidad'], $item['precio']]);
            $stmtStock->execute([$item['cantidad'], $item['id']]);
        }

        $pdo->commit();

        // Redireccionar al catálogo con aviso de éxito
        header("Location: index.php?pedido=exito&nro=" . $idPedido);
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error al procesar el pedido: " . $e->getMessage());
    }
}
?>