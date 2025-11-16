<?php
// order_details.php (Incluido dentro de dashboard.php)

$id_order = (int)($_GET['id'] ?? 0);
$order = null;
$details = [];
$client = null;

if ($id_order > 0) {
    try {
        // 1. Obtener datos de la Orden y del Cliente (usando JOIN)
        $sql_order = "SELECT 
                        o.id_order, o.fecha_orden, o.total, o.estado, 
                        c.nombre AS cliente_nombre, c.telefono, c.direccion, c.email
                      FROM ordenes o
                      JOIN clientes c ON o.id_cliente = c.id_cliente
                      WHERE o.id_order = :id";
        $stmt_order = $pdo->prepare($sql_order);
        $stmt_order->execute([':id' => $id_order]);
        $order = $stmt_order->fetch();

        if ($order) {
            // 2. Obtener los detalles de los productos de la orden
            $sql_details = "SELECT 
                                d.cantidad, d.precio_unitario,
                                p.nombre AS producto_nombre
                            FROM detalle_orden d
                            JOIN productos p ON d.id_producto = p.id_producto
                            WHERE d.id_order = :id";
            $stmt_details = $pdo->prepare($sql_details);
            $stmt_details->execute([':id' => $id_order]);
            $details = $stmt_details->fetchAll();
        }

    } catch (\PDOException $e) {
        $_SESSION['flash_message'] = "Error al cargar la orden: " . $e->getMessage();
        $order = null;
    }
}

if (!$order):
    if ($id_order > 0) {
        echo '<div class="alert alert-danger">La orden solicitada no fue encontrada.</div>';
    } else {
        echo '<div class="alert alert-danger">ID de orden inválido.</div>';
    }
    echo '<a href="dashboard.php?page=order_list" class="btn btn-secondary">Volver al Listado</a>';
    return; // Detener la ejecución si no hay orden
endif;
?>

<div style="display: flex; justify-content: space-between; align-items: flex-start;">
    <h2>Detalle de Orden #<?php echo $order['id_order']; ?></h2>
    <a href="dashboard.php?page=order_list" class="btn btn-secondary">← Volver</a>
</div>

<div style="display: flex; gap: 30px; margin-bottom: 30px;">
    <div style="flex: 1; border: 1px solid #ddd; padding: 15px; border-radius: 4px; background-color: white;">
        <h3>Información General</h3>
        <p><strong>Fecha:</strong> <?php echo date('Y-m-d H:i', strtotime($order['fecha_orden'])); ?></p>
        <p><strong>Total:</strong> <span style="font-size: 1.2em; color: var(--ml-dark-blue); font-weight: bold;">$<?php echo number_format($order['total'], 2); ?></span></p>
        
        <p><strong>Estado Actual:</strong> 
            <span style="padding: 5px 10px; border-radius: 4px; background-color: 
                <?php 
                if ($order['estado'] == 'Completado') echo '#28a745'; 
                elseif ($order['estado'] == 'Cancelado') echo '#dc3545'; 
                else echo '#ffc107'; 
                ?>; color: white; font-size: 14px; font-weight: bold;">
                <?php echo $order['estado']; ?>
            </span>
        </p>
        
        <?php 
        // Mostrar selector de estado solo si no está Completado o Cancelado
        if ($order['estado'] !== 'Completado' && $order['estado'] !== 'Cancelado'): 
        ?>
            <h4 style="margin-top: 20px;">Actualizar Estado</h4>
            <form action="dashboard.php?page=order_logic" method="POST" style="display: flex; gap: 10px;">
                <input type="hidden" name="id_order" value="<?php echo $id_order; ?>">
                <select name="new_status" required style="padding: 8px;">
                    <option value="">Selecciona nuevo estado</option>
                    <option value="Procesando" <?php echo ($order['estado'] == 'Procesando') ? 'disabled' : ''; ?>>Procesando</option>
                    <option value="Enviado">Enviado</option>
                    <option value="Completado">Completado</option>
                    <option value="Cancelado" style="color: red;">Cancelar (Reintegra Stock)</option>
                </select>
                <button type="submit" class="btn btn-primary" style="padding: 8px 15px; font-size: 14px;">Actualizar</button>
            </form>
        <?php endif; ?>
    </div>

    <div style="flex: 1; border: 1px solid #ddd; padding: 15px; border-radius: 4px; background-color: white;">
        <h3>Datos del Cliente</h3>
        <p><strong>Nombre:</strong> <?php echo htmlspecialchars($order['cliente_nombre']); ?></p>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
        <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($order['telefono']); ?></p>
        <p><strong>Dirección de Envío:</strong> <?php echo nl2br(htmlspecialchars($order['direccion'])); ?></p>
    </div>
</div>

<h3>Productos Comprados</h3>
<table style="width: 100%; border-collapse: collapse; background-color: white; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
    <thead>
        <tr style="background-color: var(--ml-dark-blue); color: white;">
            <th style="padding: 10px; text-align: left;">Producto</th>
            <th style="padding: 10px; text-align: center;">Cantidad</th>
            <th style="padding: 10px; text-align: right;">Precio Unitario</th>
            <th style="padding: 10px; text-align: right;">Subtotal</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($details as $item): ?>
            <tr style="border-bottom: 1px solid #eee;">
                <td style="padding: 10px;"><?php echo htmlspecialchars($item['producto_nombre']); ?></td>
                <td style="padding: 10px; text-align: center;"><?php echo $item['cantidad']; ?></td>
                <td style="padding: 10px; text-align: right;">$<?php echo number_format($item['precio_unitario'], 2); ?></td>
                <td style="padding: 10px; text-align: right; font-weight: bold;">$<?php echo number_format($item['cantidad'] * $item['precio_unitario'], 2); ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr>
            <td colspan="3" style="text-align: right; padding: 15px; font-size: 1.2em;"><strong>TOTAL DE LA ORDEN:</strong></td>
            <td style="padding: 15px; text-align: right; font-size: 1.2em; font-weight: bold; color: var(--ml-dark-blue);">
                $<?php echo number_format($order['total'], 2); ?>
            </td>
        </tr>
    </tfoot>
</table>

<?php
// Fin de order_details.php