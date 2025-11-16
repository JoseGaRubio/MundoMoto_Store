<?php
// order_detail.php

// 1. Inicia la sesión y chequea si el usuario está logueado
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$base_path = '/MundoMoto_Sistema/'; 
require_once './includes/db_config.php';

// Redireccionar si el usuario NO ha iniciado sesión (Seguridad Básica)
if (!isset($_SESSION['user_id'])) {
    $_SESSION['flash_message_error'] = "Debes iniciar sesión para ver tus órdenes.";
    header("Location: {$base_path}login.php");
    exit();
}

$id_order = (int)($_GET['id'] ?? 0);
$page_title = "Detalle de Mi Orden #{$id_order}";
$error_message = '';
$order_data = null;
$order_details = [];

// Obtener el ID del cliente logueado
try {
    $sql_client_id = "SELECT id_cliente FROM clientes WHERE id_usuario = :id_usuario";
    $stmt_client_id = $pdo->prepare($sql_client_id);
    $stmt_client_id->execute([':id_usuario' => $_SESSION['user_id']]);
    $cliente_info = $stmt_client_id->fetch();
    $cliente_id = $cliente_info['id_cliente'] ?? 0;

    if ($id_order <= 0 || $cliente_id === 0) {
        $error_message = "ID de orden o cliente no válido.";
    } else {
        // 2. Obtener datos de la ORDEN, verificando que pertenezca al cliente logueado
        $sql_order = "SELECT * FROM ordenes WHERE id_order = :id AND id_cliente = :cliente_id";
        $stmt_order = $pdo->prepare($sql_order);
        $stmt_order->execute([':id' => $id_order, ':cliente_id' => $cliente_id]);
        $order_data = $stmt_order->fetch(PDO::FETCH_ASSOC);

        if (!$order_data) {
            $error_message = "Orden no encontrada o no te pertenece.";
        } else {
            // 3. Obtener DETALLES de la ORDEN (Productos)
            $sql_details = "SELECT d.*, p.nombre AS producto_nombre, p.descripcion
                            FROM detalle_orden d
                            JOIN productos p ON d.id_producto = p.id_producto
                            WHERE d.id_order = :id";
            $stmt_details = $pdo->prepare($sql_details);
            $stmt_details->execute([':id' => $id_order]);
            $order_details = $stmt_details->fetchAll(PDO::FETCH_ASSOC);
        }
    }

} catch (\PDOException $e) {
    $error_message = "Error al cargar el detalle de la orden. " . $e->getMessage();
}

require_once './includes/header.php'; 
?>

<div class="container" style="padding: 20px 0;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h1 style="font-size: 1.8em;">🧾 <?php echo $page_title; ?></h1>
        <a href="mis_ordenes.php" class="btn btn-secondary">← Volver a Mis Compras</a>
    </div>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <?php if ($order_data): ?>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
            
            <div class="card" style="padding: 20px; background-color: white; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <h3>Resumen y Estado</h3>
                <p><strong>Fecha de Compra:</strong> <?php echo date('Y-m-d H:i', strtotime($order_data['fecha_orden'])); ?></p>
                <p><strong>Estado Actual:</strong> 
                    <span style="font-weight: bold; color: 
                        <?php 
                            if ($order_data['estado'] == 'Completado' || $order_data['estado'] == 'Entregado') echo 'green'; 
                            elseif ($order_data['estado'] == 'Cancelado') echo 'red'; 
                            else echo '#ffc107'; 
                        ?>;">
                        <?php echo htmlspecialchars($order_data['estado']); ?>
                    </span>
                </p>
                <p><strong>Monto Total:</strong> <span style="font-size: 1.2em; color: green; font-weight: bold;">$<?php echo number_format($order_data['total'], 2); ?></span></p>
            </div>
            
            <div class="card" style="padding: 20px; background-color: white; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <h3>Información de Envío</h3>
                <p><strong>Enviado a:</strong> <?php echo htmlspecialchars($cliente_info['nombre'] ?? $_SESSION['user_name']); ?></p>
                <p><strong>Dirección:</strong> <?php echo nl2br(htmlspecialchars($cliente_info['direccion'] ?? "No disponible")); ?></p>
                <p><strong>Contacto:</strong> <?php echo htmlspecialchars($cliente_info['telefono'] ?? "No disponible"); ?></p>
            </div>
        </div>

        <h3>Productos Comprados (<?php echo count($order_details); ?>)</h3>
        <?php if (!empty($order_details)): ?>
            <table class="data-table" style="width: 100%; margin-top: 15px;">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Precio Unitario</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($order_details as $item): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($item['producto_nombre']); ?></strong><br>
                                <small><?php echo htmlspecialchars(substr($item['descripcion'], 0, 80)); ?>...</small>
                            </td>
                            <td><?php echo $item['cantidad']; ?></td>
                            <td>$<?php echo number_format($item['precio_unitario'], 2); ?></td>
                            <td>$<?php echo number_format($item['cantidad'] * $item['precio_unitario'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

    <?php endif; ?>
</div>

<?php require_once './includes/footer.php'; ?>