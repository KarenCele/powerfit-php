<?php
session_start();
require_once __DIR__ . '/config/conexion.php';

$idPedido = intval($_GET['id'] ?? 0);
$pedido = null;
$errorMsg = '';

if ($idPedido <= 0) {
    $errorMsg = 'ID de pedido inválido.';
} else {
    try {
        $stmt = $pdo->prepare(
            'SELECT p.id_pedido, p.fecha, p.monto_total, p.estado_delivery,
                    c.nombre, c.telefono, c.direccion, c.email
             FROM pedido p
             INNER JOIN cliente c ON c.id_cliente = p.id_cliente
             WHERE p.id_pedido = ?
             LIMIT 1'
        );
        $stmt->execute([$idPedido]);
        $pedido = $stmt->fetch();

        if (!$pedido) {
            $errorMsg = 'No se encontró el pedido #' . $idPedido . '.';
        }
    } catch (PDOException $e) {
        $errorMsg = 'Error al consultar la etiqueta: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Etiqueta de Envío | POWERFIT LR</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 24px 12px;
            background: #e9ecef;
            font-family: "Courier New", Courier, monospace;
            color: #111111;
        }
        .ticket-wrapper {
            width: 390px;
            max-width: 100%;
            margin: 0 auto;
            background: #ffffff;
            padding: 18px 20px 22px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.12);
        }
        .btn-imprimir-full {
            display: block;
            width: 100%;
            background: #080808;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 12px 16px;
            font-family: "Courier New", Courier, monospace;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            cursor: pointer;
            margin-bottom: 18px;
        }
        .btn-imprimir-full:hover {
            background: #222222;
        }
        .ticket-header {
            text-align: center;
            padding-bottom: 12px;
            border-bottom: 2px solid #111111;
        }
        .ticket-brand {
            font-size: 22px;
            font-weight: 700;
            letter-spacing: 2px;
            margin: 0 0 4px;
        }
        .ticket-sub {
            font-size: 13px;
            line-height: 1.35;
            margin: 0;
        }
        .ticket-despacho {
            text-align: center;
            padding: 12px 0;
            border-bottom: 1px dashed #222222;
        }
        .ticket-despacho-titulo {
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 1.5px;
            margin: 0 0 4px;
        }
        .ticket-meta {
            font-size: 13px;
            margin: 0;
        }
        .ticket-body {
            padding: 12px 0;
            border-bottom: 1px dashed #222222;
            font-size: 14px;
            line-height: 1.5;
        }
        .ticket-label-dest {
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .ticket-dest-nombre {
            font-size: 16px;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 6px;
        }
        .ticket-linea {
            margin: 2px 0;
        }
        .ticket-total {
            text-align: right;
            font-size: 17px;
            font-weight: 700;
            letter-spacing: 1px;
            padding: 12px 0;
            border-bottom: 2px solid #111111;
        }
        .ticket-footer {
            text-align: center;
            padding-top: 14px;
            font-size: 13px;
            line-height: 1.45;
        }
        .error-box {
            max-width: 420px;
            margin: 30px auto;
            background: #fff;
            border: 1px solid #dc3545;
            color: #842029;
            padding: 16px;
            text-align: center;
            font-family: Arial, sans-serif;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .ticket-wrapper {
                box-shadow: none;
                width: 100%;
                max-width: 100%;
                padding: 8px 12px;
            }
        }
    </style>
</head>
<body>
    <?php if ($errorMsg !== ''): ?>
        <div class="error-box"><?= htmlspecialchars($errorMsg) ?></div>
    <?php else: ?>
        <?php
            $nroFormateado = '#' . str_pad((string) (int) $pedido['id_pedido'], 5, '0', STR_PAD_LEFT);
            $fechaRaw = (string) $pedido['fecha'];
            $fechaFormateada = $fechaRaw;
            $ts = strtotime($fechaRaw);
            if ($ts !== false) {
                $fechaFormateada = date('d/m/Y H:i', $ts);
            }
        ?>
        <div class="ticket-wrapper">
            <button type="button" onclick="window.print()" class="btn-imprimir-full no-print">
                🖨️ IMPRIMIR ETIQUETA
            </button>

            <div class="ticket-header">
                <p class="ticket-brand">POWERFIT LR</p>
                <p class="ticket-sub">Suplementos &amp; Indumentaria<br>La Rioja, Capital</p>
            </div>

            <div class="ticket-despacho">
                <p class="ticket-despacho-titulo">DESPACHO / DELIVERY</p>
                <p class="ticket-meta">Pedido: <?= htmlspecialchars($nroFormateado) ?> | <?= htmlspecialchars($fechaFormateada) ?></p>
            </div>

            <div class="ticket-body">
                <div class="ticket-label-dest">DESTINATARIO:</div>
                <div class="ticket-dest-nombre"><?= htmlspecialchars((string) $pedido['nombre']) ?></div>
                <div class="ticket-linea"><strong>Dirección:</strong> <?= htmlspecialchars((string) $pedido['direccion']) ?></div>
                <div class="ticket-linea"><strong>Teléfono:</strong> <?= htmlspecialchars((string) $pedido['telefono']) ?></div>
                <div class="ticket-linea"><strong>Estado:</strong> <?= htmlspecialchars((string) $pedido['estado_delivery']) ?></div>
            </div>

            <div class="ticket-total">
                TOTAL A COBRAR: $<?= number_format((float) $pedido['monto_total'], 0, ',', '.') ?>
            </div>

            <div class="ticket-footer">
                ¡Gracias por tu compra!<br>
                Instagram: @powerfit.lr
            </div>
        </div>
    <?php endif; ?>
</body>
</html>