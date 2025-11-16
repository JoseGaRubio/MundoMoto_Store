<?php
// admin/order_list.php

require_once 'security_check.php';
require_once '../includes/db_config.php';
$page_title = "Gestión de Pedidos (Órdenes)";

try {
    // Consulta para obtener todas las órdenes y el nombre del cliente
    $sql = "SELECT o.*, c.nombre AS cliente_nombre 
            FROM ordenes o
            JOIN clientes c ON o.id_cliente = c.id_cliente
            ORDER BY o.fecha_orden DESC";
    $stmt = $pdo->query($sql);
    $ordenes = $stmt->fetchAll();

} catch (\PDOException $e) {
    $ordenes = [];
    $error_message = "Error al cargar el listado de órdenes: " . $e->getMessage();
}

require_once '../includes/admin_header.php'; 
?>

<div class="container admin-main-content">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h1 class="page-header">📦 <?php echo $page_title; ?></h1>
    </div>

    <?php 
    // Muestra mensajes flash
    if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['flash_message']); unset($_SESSION['flash_message']); ?></div>
    <?php endif; ?>
    
    <?php if (empty($ordenes)): ?>
        <div class="alert alert-info">No hay órdenes de compra registradas.</div>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th># ORDEN</th>
                    <th>CLIENTE</th>
                    <th>FECHA</th>
                    <th>TOTAL</th>
                    <th style="text-align: center;">ESTADO</th>
                    <th style="text-align: center;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ordenes as $orden): ?>
                    <tr>
                        <td>#<?php echo $orden['id_order']; ?></td>
                        <td><?php echo htmlspecialchars($orden['cliente_nombre']); ?></td>
                        <td><?php echo date('Y-m-d H:i', strtotime($orden['fecha_orden'])); ?></td>
                        <td>$<?php echo number_format($orden['total'], 2); ?></td>
                        <td style="text-align: center;">
                            <?php
                            // Mapeo simple de estados a colores
                            $estado_color = match ($orden['estado']) {
                                'Pendiente' => '#ffc107',
                                'En Proceso' => '#17a2b8',
                                'Completado' => '#28a745',
                                'Cancelado' => '#dc3545',
                                default => '#6c757d',
                            };
                            ?>
                            <span style="background-color: <?php echo $estado_color; ?>; color: white; padding: 5px 8px; border-radius: 4px; font-size: 13px;">
                                <?php echo htmlspecialchars($orden['estado']); ?>
                            </span>
                        </td>
                        <td style="text-align: center;">
                            <a href="order_form.php?id=<?php echo $orden['id_order']; ?>" 
                               class="btn btn-secondary">Ver/Editar</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>