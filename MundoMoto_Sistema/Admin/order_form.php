<?php
// admin/order_form.php

require_once 'security_check.php';
require_once '../includes/db_config.php';

$id_order = (int)($_GET['id'] ?? 0);
$page_title = "Detalle de Orden #{$id_order}";
$error_message = '';
$order_data = null;
$order_details = [];
$client_data = null;

$estados_posibles = ['Pendiente', 'En Proceso', 'Enviado', 'Entregado', 'Completado', 'Cancelado'];

if ($id_order <= 0) {
    $error_message = "ID de orden no válido.";
} else {
    try {
        // 1. Obtener datos de la ORDEN y del CLIENTE
        $sql_order = "SELECT o.*, c.nombre AS cliente_nombre, c.email, c.telefono, c.direccion 
                      FROM ordenes o
                      JOIN clientes c ON o.id_cliente = c.id_cliente
                      WHERE o.id_order = :id";
        $stmt_order = $pdo->prepare($sql_order);
        $stmt_order->execute([':id' => $id_order]);
        $order_data = $stmt_order->fetch(PDO::FETCH_ASSOC);

        if (!$order_data) {
            $error_message = "Orden no encontrada.";
        } else {
            // 2. Obtener DETALLES de la ORDEN (Productos)
            $sql_details = "SELECT d.*, p.nombre AS producto_nombre 
                            FROM detalle_orden d
                            JOIN productos p ON d.id_producto = p.id_producto
                            WHERE d.id_order = :id";
            $stmt_details = $pdo->prepare($sql_details);
            $stmt_details->execute([':id' => $id_order]);
            $order_details = $stmt_details->fetchAll(PDO::FETCH_ASSOC);
        }

    } catch (\PDOException $e) {
        $error_message = "Error al cargar los datos de la orden: " . $e->getMessage();
    }
}

// Lógica para actualizar el estado de la orden
if ($_SERVER["REQUEST_METHOD"] == "POST" && $order_data) {
    $nuevo_estado = $_POST['estado'] ?? $order_data['estado'];

    if (!in_array($nuevo_estado, $estados_posibles)) {
        $error_message = "Estado seleccionado no válido.";
    } else {
        try {
            $sql_update = "UPDATE ordenes SET estado = :estado WHERE id_order = :id";
            $stmt_update = $pdo->prepare($sql_update);
            $stmt_update->execute([':estado' => $nuevo_estado, ':id' => $id_order]);
            
            $_SESSION['flash_message'] = "El estado de la Orden #{$id_order} se ha actualizado a '{$nuevo_estado}'.";
            header("Location: order_form.php?id={$id_order}");
            exit();

        } catch (\PDOException $e) {
            $error_message = "Error al actualizar el estado: " . $e->getMessage();
        }
    }
}


require_once '../includes/admin_header.php'; 
?>

<div class="container admin-main-content">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h1 class="page-header">📝 <?php echo $page_title; ?></h1>
        <a href="order_list.php" class="btn btn-secondary">← Volver al Listado de Pedidos</a>
    </div>

    <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['flash_message']); unset($_SESSION['flash_message']); ?></div>
    <?php endif; ?>
    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <?php if ($order_data): ?>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
            
            <div class="card" style="padding: 20px; background-color: white; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <h3>Información del Pedido</h3>
                <p><strong>Fecha:</strong> <?php echo date('Y-m-d H:i', strtotime($order_data['fecha_orden'])); ?></p>
                <p><strong>Total Pagado:</strong> <span style="font-size: 1.2em; color: green; font-weight: bold;">$<?php echo number_format($order_data['total'], 2); ?></span></p>
                
                <hr>

                <h3>Datos del Cliente</h3>
                <p><strong>Nombre:</strong> <?php echo htmlspecialchars($order_data['cliente_nombre']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($order_data['email']); ?></p>
                <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($order_data['telefono']); ?></p>
                <p><strong>Dirección de Envío:</strong> <?php echo nl2br(htmlspecialchars($order_data['direccion'])); ?></p>
            </div>
            
            <div class="card" style="padding: 20px; background-color: white; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <h3>Actualizar Estado</h3>
                <form action="order_form.php?id=<?php echo $id_order; ?>" method="POST">
                    
                    <div class="form-group">
                        <label for="estado">Estado Actual:</label>
                        <select id="estado" name="estado" class="form-control" required>
                            <?php foreach ($estados_posibles as $estado): ?>
                                <option value="<?php echo $estado; ?>"
                                        <?php echo $order_data['estado'] == $estado ? 'selected' : ''; ?>>
                                    <?php echo $estado; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-info" style="width: 100%;">Actualizar Estado</button>
                    <p style="margin-top: 10px; font-size: 0.85em; color: #6c757d;">Último estado: <strong><?php echo htmlspecialchars($order_data['estado']); ?></strong></p>
                </form>
            </div>
        </div>

        <h3>Productos en esta Orden (<?php echo count($order_details); ?>)</h3>
        <?php if (!empty($order_details)): ?>
            <table class="data-table" style="width: 100%; margin-top: 15px;">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Precio Unitario</th>
                        <th>Cantidad</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($order_details as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['producto_nombre']); ?></td>
                            <td>$<?php echo number_format($item['precio_unitario'], 2); ?></td>
                            <td><?php echo $item['cantidad']; ?></td>
                            <td>$<?php echo number_format($item['cantidad'] * $item['precio_unitario'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="alert alert-warning">No se encontraron productos para esta orden.</div>
        <?php endif; ?>

    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>