<?php
// checkout.php

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once './includes/db_config.php';
$base_path = '/MundoMoto_Sistema/';
$page_title = "Proceso de Pago (Checkout)";

// 1. Verificar sesión y carrito
if (!isset($_SESSION['user_id'])) {
    $_SESSION['flash_message_error'] = "Debes iniciar sesión para finalizar la compra.";
    header("Location: {$base_path}login.php");
    exit();
}
$carrito = $_SESSION['carrito'] ?? [];
if (empty($carrito)) {
    $_SESSION['flash_message_error'] = "Tu carrito está vacío. Agrega productos para pagar.";
    header("Location: {$base_path}index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$subtotal = 0;
$client_data = [];

// 2. Obtener datos del cliente para la dirección de envío
try {
    $sql_client = "SELECT id_cliente, nombre, telefono, direccion, email FROM clientes WHERE id_usuario = :id_usuario";
    $stmt_client = $pdo->prepare($sql_client);
    $stmt_client->execute([':id_usuario' => $user_id]);
    $client_data = $stmt_client->fetch(PDO::FETCH_ASSOC);

    if (!$client_data) {
        throw new \Exception("Error: Datos del cliente no encontrados. Por favor, actualiza tu perfil.");
    }

} catch (\Exception $e) {
    $_SESSION['flash_message_error'] = $e->getMessage();
    header("Location: {$base_path}mis_ordenes.php"); // Redirigir a una zona segura
    exit();
}

// 3. Calcular subtotal
foreach ($carrito as $item) {
    $subtotal += $item['precio_venta'] * $item['cantidad'];
}

require_once './includes/header.php'; 
?>

<div class="container" style="padding: 20px 0;">
    <h1 style="border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 20px;">
        💳 <?php echo $page_title; ?>
    </h1>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
        
        <div>
            <div class="card" style="padding: 20px; background-color: white; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 20px;">
                <h3>Dirección de Envío</h3>
                <p><strong>Recibe:</strong> <?php echo htmlspecialchars($client_data['nombre']); ?></p>
                <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($client_data['telefono']); ?></p>
                <p><strong>Dirección:</strong> <?php echo nl2br(htmlspecialchars($client_data['direccion'])); ?></p>
                <small>¿Necesitas cambiar la dirección? Actualiza en tu <a href="#">Perfil de Usuario</a>.</small>
            </div>

            <h3>Productos en el Pedido</h3>
            <table class="data-table" style="width: 100%; margin-top: 15px;">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($carrito as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['nombre']); ?></td>
                            <td><?php echo $item['cantidad']; ?></td>
                            <td>$<?php echo number_format($item['precio_venta'] * $item['cantidad'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div style="position: sticky; top: 20px; height: fit-content;">
            <div class="card" style="padding: 20px; background-color: #f8f8f8; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <h3>Total a Pagar</h3>
                <div style="display: flex; justify-content: space-between;">
                    <span>Subtotal:</span>
                    <span style="font-weight: bold;">$<?php echo number_format($subtotal, 2); ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; border-top: 1px solid #ccc; padding-top: 10px; margin-top: 10px;">
                    <span style="font-size: 1.5em; font-weight: bold;">TOTAL:</span>
                    <span style="font-size: 1.5em; color: green; font-weight: bold;">$<?php echo number_format($subtotal, 2); ?></span>
                </div>
                
                <form action="<?php echo $base_path; ?>checkout_process.php" method="POST" style="margin-top: 20px;">
                    <input type="hidden" name="total_pago" value="<?php echo number_format($subtotal, 2, '.', ''); ?>">
                    
                    <small style="display: block; margin-bottom: 10px;">
                        Al hacer clic en "Confirmar Pago", se generará la orden y se descontará el stock.
                    </small>
                    
                    <button type="submit" class="btn btn-success" style="width: 100%;">
                        Confirmar Pago
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once './includes/footer.php'; ?>