<?php
// ¡Paso crucial! Inicia o reanuda la sesión de PHP en la primera línea
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// LÓGICA PARA CONTAR PRODUCTOS EN EL CARRITO
$cart_item_count = 0;
if (isset($_SESSION['carrito']) && is_array($_SESSION['carrito'])) {
    // Itera sobre cada producto en el carrito y suma sus cantidades
    foreach ($_SESSION['carrito'] as $item) {
        $cart_item_count += $item['cantidad'] ?? 0;
    }
}

// Configuración de la ruta base (Asegura que funcione en cualquier lugar)
$base_path = '/MundoMoto_Sistema/'; 
// NOTA: Asegúrate de que esta ruta coincida con la configuración de tu servidor local
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mundo Moto Store</title>
    <link rel="stylesheet" href="<?php echo $base_path; ?>assets/css/style.css">
</head>
<body>

<header class="main-header">
    <div class="container">
        <div class="header-content">
            <div class="logo">
                <a href="<?php echo $base_path; ?>index.php">
                    <img src="<?php echo $base_path; ?>assets/img/logo.png" alt="Mundo Moto Store Logo">
                </a>
            </div>

            <form action="<?php echo $base_path; ?>index.php" method="GET" class="search-form">
                <input type="text" name="search" placeholder="Buscar productos, marcas y más..." 
                       value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                <span class="search-icon">🔍</span> </form>

            <div class="nav-links">
                
                <?php 
                // Lógica de Bienvenida y Cierre de Sesión
                if (isset($_SESSION['user_id'])): 
                ?>
    
                    <p style="color: black;">Bienvenido a Mundo Moto, <?php echo htmlspecialchars($_SESSION['user_name']); ?>.</p>
                    
                    <?php 
                    // Enlace al Panel Admin si es administrador
                    if (isset($_SESSION['user_rol']) && $_SESSION['user_rol'] === 'admin'): 
                    ?>
                        <a href="<?php echo $base_path; ?>admin/dashboard.php">Admin</a>
                    <?php endif; ?>
                    
                    <a href="<?php echo $base_path; ?>mis_ordenes.php">Mis Compras</a>
                    <a href="<?php echo $base_path; ?>logout.php">Cerrar Sesión</a>
                    
                    <a href="<?php echo $base_path; ?>carrito.php" class="nav-link">
                        🛒 Carrito 
                        <span style="background-color: red; color: white; padding: 2px 6px; border-radius: 50%; font-size: 0.8em; margin-left: 5px;">
                            <?php echo $cart_item_count; ?>
                        </span>
                    </a>

                <?php else: ?>
                    <a href="<?php echo $base_path; ?>login.php">Ingresa</a>
                    <a href="<?php echo $base_path; ?>registro.php">Regístrate</a>
                    
                <?php endif; ?>
            </div>
        </div>
        
        </div>
</header>

<div class="container" style="padding-top: 20px;"> 