<?php
// admin/includes/admin_header.php

// Asegurarse de que session_start() ya se ejecutó en security_check.php
$base_path = '/MundoMoto_Sistema/'; // Ruta base para enlaces públicos
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? "Panel Admin"; ?> | Mundo Moto</title>
    <link rel="stylesheet" href="<?php echo $base_path; ?>assets/css/style.css">
    <link rel="stylesheet" href="<?php echo $base_path; ?>assets/css/admin.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body>

<header class="admin-header">
    <div class="container admin-nav-flex">
        <div class="admin-logo">
            <a href="<?php echo $base_path; ?>admin/dashboard.php">
                Panel Admin
            </a>
        </div>
        
        <nav class="admin-nav">
            <a href="user_list.php">Usuarios</a>
            <a href="product_list.php">Productos</a>
            <a href="order_list.php">Pedidos</a>
            <a href="category_list.php">Categorías</a>
        </nav>
        
        <div class="admin-user-info">
            <span>¡Hola, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</span>
            <a href="<?php echo $base_path; ?>index.php" class="btn btn-link">Ver Tienda</a>
            <a href="<?php echo $base_path; ?>logout.php" class="btn btn-danger">Salir</a>
        </div>
    </div>
</header>