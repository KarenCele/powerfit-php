<?php
function sincronizarStockPedido(PDO $pdo, int $idPedido, string $nuevoEstado): void {
    $estadoNormalizado = mb_strtolower(trim($nuevoEstado), 'UTF-8');
    $estadosQueDescuentan = ['pagado', 'confirmado', 'en preparacion', 'en preparación', 'enviado', 'entregado'];
    $estadosQueDevuelven  = ['cancelado', 'anulado', 'rechazado', 'devuelto'];

    $debeEstarDescontado = in_array($estadoNormalizado, $estadosQueDescuentan, true);
    $debeDevolverStock   = in_array($estadoNormalizado, $estadosQueDevuelven, true);

    if (!$debeEstarDescontado && !$debeDevolverStock) {
        return;
    }

    $pdo->beginTransaction();
    try {
        $stmtPedido = $pdo->prepare(
            'SELECT id_pedido, stock_descontado
             FROM pedido
             WHERE id_pedido = :id
             FOR UPDATE'
        );
        $stmtPedido->execute(['id' => $idPedido]);
        $pedido = $stmtPedido->fetch();

        if (!$pedido) {
            throw new RuntimeException("Pedido #$idPedido no encontrado.");
        }

        $yaDescontado = (int) $pedido['stock_descontado'] === 1;

        $stmtItems = $pdo->prepare(
            'SELECT id_producto, cantidad
             FROM detallepedido
             WHERE id_pedido = :id_pedido'
        );
        $stmtItems->execute(['id_pedido' => $idPedido]);
        $items = $stmtItems->fetchAll();

        if ($debeEstarDescontado && !$yaDescontado) {
            $stmtLockProd = $pdo->prepare('SELECT nombre, stock FROM producto WHERE id_producto = :id FOR UPDATE');
            $stmtRestar   = $pdo->prepare('UPDATE producto SET stock = stock - :cant WHERE id_producto = :id');

            foreach ($items as $it) {
                $idProd = (int) $it['id_producto'];
                $cant   = (int) $it['cantidad'];

                $stmtLockProd->execute(['id' => $idProd]);
                $prod = $stmtLockProd->fetch();
                if (!$prod || (int) $prod['stock'] < $cant) {
                    $nombreProd = $prod['nombre'] ?? "Producto #$idProd";
                    throw new RuntimeException("Stock insuficiente para confirmar el pedido #$idPedido ($nombreProd).");
                }

                $stmtRestar->execute(['cant' => $cant, 'id' => $idProd]);
            }

            $pdo->prepare('UPDATE pedido SET stock_descontado = 1 WHERE id_pedido = :id')
                ->execute(['id' => $idPedido]);
        } elseif ($debeDevolverStock && $yaDescontado) {
            $stmtSumar = $pdo->prepare('UPDATE producto SET stock = stock + :cant WHERE id_producto = :id');

            foreach ($items as $it) {
                $stmtSumar->execute([
                    'cant' => (int) $it['cantidad'],
                    'id'   => (int) $it['id_producto'],
                ]);
            }

            $pdo->prepare('UPDATE pedido SET stock_descontado = 0 WHERE id_pedido = :id')
                ->execute(['id' => $idPedido]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}