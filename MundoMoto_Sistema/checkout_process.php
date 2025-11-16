<?php
// checkout_process.php

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once './includes/db_config.php';

$base_path = '/MundoMoto_Sistema/';
$carrito = $_SESSION['carrito'] ?? [];
$user_id = $_SESSION['user_id'] ?? 0;
$total_pago = floatval($_POST['total_pago'] ?? 0.00);

// 1. Validación de Seguridad y Carrito
if ($user_id === 0 || empty($carrito) || $total_pago <= 0) {
    $_SESSION['flash_message_error'] = "Error: La sesión o el carrito no son válidos para procesar el pago.";
    header("Location: {$base_path}index.php");
    exit();
}

$error = false;
$order_id = 0;

try {
    // 2. Obtener id_cliente
    $sql_client = "SELECT id_cliente FROM clientes WHERE id_usuario = :id_usuario";
    $stmt_client = $pdo->prepare($sql_client);
    $stmt_client->execute([':id_usuario' => $user_id]);
    $client_data = $stmt_client->fetch(PDO::FETCH_ASSOC);
    $id_cliente = $client_data['id_cliente'] ?? 0;

    if ($id_cliente === 0) {
        throw new \Exception("Error: No se encontró la información del cliente.");
    }

    // ----------------------------------------------------
    // INICIAR TRANSACCIÓN: Asegurar que todo se complete
    // ----------------------------------------------------
    $pdo->beginTransaction();

    // 3. Insertar en la cabecera de la ORDEN
    $sql_order = "INSERT INTO ordenes (id_cliente, fecha_orden, total, estado) 
                  VALUES (:id_cliente, NOW(), :total, 'Pendiente')";
    $stmt_order = $pdo->prepare($sql_order);
    $stmt_order->execute([
        ':id_cliente' => $id_cliente,
        ':total' => $total_pago
    ]);
    $order_id = $pdo->lastInsertId();

    if (!$order_id) {
        throw new \Exception("Fallo al crear la orden principal.");
    }

    // 4. Iterar sobre el carrito e insertar en DETALLE_ORDEN y actualizar STOCK
    foreach ($carrito as $item) {
        $id_producto = $item['id_producto'];
        $cantidad = $item['cantidad'];
        $precio_unitario = $item['precio_venta'];

        // A. Insertar en Detalle de Orden
        $sql_detail = "INSERT INTO detalle_orden (id_order, id_producto, cantidad, precio_unitario)
                       VALUES (:id_order, :id_producto, :cantidad, :precio_unitario)";
        $stmt_detail = $pdo->prepare($sql_detail);
        $stmt_detail->execute([
            ':id_order' => $order_id,
            ':id_producto' => $id_producto,
            ':cantidad' => $cantidad,
            ':precio_unitario' => $precio_unitario
        ]);

        // B. Actualizar Stock (Restar la cantidad vendida)
        $sql_stock = "UPDATE productos SET stock = stock - :cantidad WHERE id_producto = :id_producto";
        $stmt_stock = $pdo->prepare($sql_stock);
        $stmt_stock->execute([
            ':cantidad' => $cantidad,
            ':id_producto' => $id_producto
        ]);

        // Opcional: Chequeo de Stock Negativo (si el stock era 0 y no se actualizó)
        if ($stmt_stock->rowCount() === 0) {
             throw new \Exception("Error al actualizar el stock para el producto #{$id_producto}.");
        }
    }

    // 5. COMMIT: Si todo fue exitoso, confirmar la transacción
    $pdo->commit();

    // 6. Limpiar el carrito de la sesión
    unset($_SESSION['carrito']);

    $_SESSION['flash_message'] = "¡Tu orden #{$order_id} ha sido procesada con éxito! Revisa el estado en 'Mis Compras'.";
    header("Location: {$base_path}order_detail.php?id={$order_id}");
    exit();

} catch (\Exception $e) {
    // 7. ROLLBACK: Si algo falló, deshacer todos los cambios en la DB
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['flash_message_error'] = "Fallo en el proceso de pago. Inténtalo de nuevo. Error: " . $e->getMessage();
    header("Location: {$base_path}checkout.php");
    exit();
}
?>