<?php
// carrito.php

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once './includes/db_config.php';
$base_path = '/MundoMoto_Sistema/';
$page_title = "Mi Carrito de Compras";

$carrito = $_SESSION['carrito'] ?? [];
$subtotal = 0;

// Calcular el subtotal total
foreach ($carrito as $item) {
    $subtotal += $item['precio_venta'] * $item['cantidad'];
}

require_once './includes/header.php'; 
?>

<div class="container" style="padding: 20px 0;">
    <h1 style="border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 20px;">
        🛍️ <?php echo $page_title; ?> (<?php echo count($carrito); ?> Productos)
    </h1>

    <?php 
    // Mostrar mensajes flash
    if (isset($_SESSION['flash_message'])): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['flash_message']); unset($_SESSION['flash_message']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['flash_message_error'])): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['flash_message_error']); unset($_SESSION['flash_message_error']); ?></div>
    <?php endif; ?>

    <?php if (empty($carrito)): ?>
        <div class="alert alert-info" style="text-align: center; padding: 30px;">
            Tu carrito está vacío. <a href="<?php echo $base_path; ?>index.php">Comienza a comprar aquí.</a>
        </div>
    <?php else: ?>

    <div style="display: flex; gap: 30px;">
        
        <div style="flex: 3;">
            <?php foreach ($carrito as $item): ?>
                <div class="cart-item" style="display: flex; gap: 20px; border-bottom: 1px solid #eee; padding: 15px 0;">
                    
                    <div style="flex-shrink: 0;">
                        <img src="<?php echo $base_path . htmlspecialchars($item['imagen_url']); ?>" alt="<?php echo htmlspecialchars($item['nombre']); ?>" style="width: 80px; height: 80px; object-fit: cover; border-radius: 4px;">
                    </div>

                    <div style="flex-grow: 1;">
                        <h4 style="margin: 0 0 5px 0; font-size: 1.1em;"><?php echo htmlspecialchars($item['nombre']); ?></h4>
                        <p style="margin: 0; color: #555;">Precio Unitario: $<?php echo number_format($item['precio_venta'], 2); ?></p>
                        <a href="<?php echo $base_path; ?>carrito_logic.php?action=remove&id_producto=<?php echo $item['id_producto']; ?>" 
                           style="color: red; font-size: 0.85em; text-decoration: none;" onclick="return confirm('¿Eliminar este producto?');">
                            Eliminar
                        </a>
                    </div>
                    
                    <div style="flex-shrink: 0; text-align: center; width: 100px;">
                        <form action="<?php echo $base_path; ?>carrito_logic.php" method="POST">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id_producto" value="<?php echo $item['id_producto']; ?>">
                            <label for="qty_<?php echo $item['id_producto']; ?>" style="font-size: 0.9em; display: block; margin-bottom: 5px;">Cantidad:</label>
                            <input type="number" name="quantity" id="qty_<?php echo $item['id_producto']; ?>" 
                                   value="<?php echo $item['cantidad']; ?>" min="1" max="<?php echo $item['stock_disponible']; ?>" 
                                   style="width: 60px; text-align: center; border: 1px solid #ccc; padding: 5px;" 
                                   onchange="this.form.submit()">
                        </form>
                    </div>

                    <div style="flex-shrink: 0; text-align: right; width: 100px;">
                        <p style="font-weight: bold; font-size: 1.1em;">
                            $<?php echo number_format($item['precio_venta'] * $item['cantidad'], 2); ?>
                        </p>
                    </div>

                </div>
            <?php endforeach; ?>
            
            <a href="<?php echo $base_path; ?>carrito_logic.php?action=clear" class="btn btn-danger" style="margin-top: 20px;" onclick="return confirm('¿Seguro de vaciar el carrito?');">Vaciar Carrito</a>
        </div>

        <div style="flex: 1;">
            <div class="card" style="padding: 20px; background-color: #f8f8f8; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <h3>Resumen de la Compra</h3>
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                    <span>Subtotal:</span>
                    <span style="font-weight: bold;">$<?php echo number_format($subtotal, 2); ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; border-top: 1px solid #ccc; padding-top: 10px;">
                    <span style="font-size: 1.2em; font-weight: bold;">Total:</span>
                    <span style="font-size: 1.2em; color: green; font-weight: bold;">$<?php echo number_format($subtotal, 2); ?></span>
                </div>
                
                <a href="<?php echo $base_path; ?>checkout.php" class="btn btn-success" style="width: 100%; margin-top: 20px;">
                    Proceder al Pago
                </a>
            </div>
        </div>
    </div>

    <?php endif; ?>
</div>

<?php require_once './includes/footer.php'; ?>