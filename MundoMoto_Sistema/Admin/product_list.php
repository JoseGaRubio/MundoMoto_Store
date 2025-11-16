<?php
// admin/product_list.php

require_once 'security_check.php';
require_once '../includes/db_config.php';
$page_title = "Gestión de Productos";

try {
    // Consulta para obtener todos los productos y su categoría asociada
    $sql = "SELECT p.*, c.nombre AS categoria_nombre 
            FROM productos p
            JOIN categorias c ON p.id_categoria = c.id_categoria
            ORDER BY p.id_producto DESC";
    $stmt = $pdo->query($sql);
    $productos = $stmt->fetchAll();

} catch (\PDOException $e) {
    $productos = [];
    $error_message = "Error al cargar el listado de productos: " . $e->getMessage();
}

require_once '../includes/admin_header.php'; 
?>

<div class="container admin-main-content">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h1 class="page-header">📋 <?php echo $page_title; ?></h1>
        <a href="product_form.php" class="btn btn-success">➕ Agregar Nuevo Producto</a>
    </div>

    <?php 
    // Muestra mensajes flash de éxito/error después de CREATE/EDIT/DELETE
    if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['flash_message']); unset($_SESSION['flash_message']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['flash_message_error'])): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['flash_message_error']); unset($_SESSION['flash_message_error']); ?></div>
    <?php endif; ?>

    <?php if (empty($productos)): ?>
        <div class="alert alert-info">No hay productos registrados en el inventario.</div>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Precio</th>
                    <th>Stock</th>
                    <th>Categoría</th>
                    <th style="text-align: center;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productos as $producto): ?>
                    <tr>
                        <td><?php echo $producto['id_producto']; ?></td>
                        <td><?php echo htmlspecialchars($producto['nombre']); ?></td>
                        <td>$<?php echo number_format($producto['precio_venta'], 2); ?></td>
                        <td>
                            <span style="color: <?php echo ($producto['stock'] < 10) ? 'red' : 'green'; ?>; font-weight: bold;">
                                <?php echo $producto['stock']; ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($producto['categoria_nombre']); ?></td>
                        <td style="text-align: center;">
                            <a href="product_form.php?id=<?php echo $producto['id_producto']; ?>" 
                               class="btn btn-secondary">Editar</a>
                            <a href="product_logic.php?action=delete&id=<?php echo $producto['id_producto']; ?>" 
                               class="btn btn-danger" onclick="return confirm('¿Seguro de eliminar este producto?');">Eliminar</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>