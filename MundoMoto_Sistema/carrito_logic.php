<?php
// carrito_logic.php

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once './includes/db_config.php';

$base_path = '/MundoMoto_Sistema/';
$action = $_REQUEST['action'] ?? '';
$id_producto = (int)($_REQUEST['id_producto'] ?? 0);
$quantity = (int)($_REQUEST['quantity'] ?? 1);

// Inicializar el carrito si no existe
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

// -----------------------------------------------------------
// 1. Agregar Producto al Carrito
// -----------------------------------------------------------
if ($action == 'add' && $id_producto > 0) {
    try {
        // Obtener la información del producto de la base de datos
        $sql = "SELECT nombre, precio_venta, stock, imagen_url FROM productos WHERE id_producto = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id_producto]);
        $producto = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$producto) {
            $_SESSION['flash_message_error'] = "El producto no existe.";
        } elseif ($producto['stock'] < 1) {
             $_SESSION['flash_message_error'] = "Producto agotado.";
        } else {
            // Chequear si el producto ya está en el carrito
            if (isset($_SESSION['carrito'][$id_producto])) {
                // Si existe, incrementar la cantidad
                $_SESSION['carrito'][$id_producto]['cantidad'] += $quantity;
            } else {
                // Si no existe, añadirlo
                $_SESSION['carrito'][$id_producto] = [
                    'id_producto' => $id_producto,
                    'nombre' => $producto['nombre'],
                    'precio_venta' => (float)$producto['precio_venta'],
                    'cantidad' => $quantity,
                    'imagen_url' => $producto['imagen_url'],
                    'stock_disponible' => (int)$producto['stock']
                ];
            }
            $_SESSION['flash_message'] = "Producto '{$producto['nombre']}' añadido al carrito.";
        }
    } catch (\PDOException $e) {
        $_SESSION['flash_message_error'] = "Error al agregar producto: " . $e->getMessage();
    }
    
    // Redirigir al catálogo o al carrito (según el contexto)
    header("Location: " . $base_path . "index.php"); 
    exit();
}

// -----------------------------------------------------------
// 2. Actualizar Cantidad
// -----------------------------------------------------------
elseif ($action == 'update' && $id_producto > 0) {
    if (isset($_SESSION['carrito'][$id_producto])) {
        $stock = $_SESSION['carrito'][$id_producto]['stock_disponible'];

        if ($quantity > $stock) {
             $_SESSION['flash_message_error'] = "La cantidad solicitada supera el stock disponible ({$stock}).";
        } elseif ($quantity > 0) {
            $_SESSION['carrito'][$id_producto]['cantidad'] = $quantity;
            $_SESSION['flash_message'] = "Cantidad actualizada.";
        } else {
            // Si la cantidad es 0 o menos, eliminarlo
            unset($_SESSION['carrito'][$id_producto]);
            $_SESSION['flash_message'] = "Producto eliminado del carrito.";
        }
    }
    header("Location: " . $base_path . "carrito.php");
    exit();
}

// -----------------------------------------------------------
// 3. Eliminar Producto
// -----------------------------------------------------------
elseif ($action == 'remove' && $id_producto > 0) {
    if (isset($_SESSION['carrito'][$id_producto])) {
        $nombre = $_SESSION['carrito'][$id_producto]['nombre'];
        unset($_SESSION['carrito'][$id_producto]);
        $_SESSION['flash_message'] = "Producto '{$nombre}' eliminado del carrito.";
    }
    header("Location: " . $base_path . "carrito.php");
    exit();
}

// -----------------------------------------------------------
// 4. Vaciar Carrito Completo
// -----------------------------------------------------------
elseif ($action == 'clear') {
    unset($_SESSION['carrito']);
    $_SESSION['flash_message'] = "Tu carrito de compras ha sido vaciado.";
    header("Location: " . $base_path . "index.php");
    exit();
}

// Redirección si la acción no es reconocida
header("Location: " . $base_path . "index.php");
exit();
?>