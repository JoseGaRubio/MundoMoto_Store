<?php
// mis_ordenes.php

// 1. Inicia la sesión y chequea si el usuario está logueado
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$base_path = '/MundoMoto_Sistema/'; 
require_once './includes/db_config.php';

// Redireccionar si el usuario NO ha iniciado sesión (Seguridad Básica)
if (!isset($_SESSION['user_id'])) {
    $_SESSION['flash_message_error'] = "Debes iniciar sesión para ver tus compras.";
    header("Location: {$base_path}login.php");
    exit();
}

$page_title = "Mis Compras";

// Obtener el id_cliente asociado al id_usuario logueado
try {
    $sql_client_id = "SELECT id_cliente FROM clientes WHERE id_usuario = :id_usuario";
    $stmt_client_id = $pdo->prepare($sql_client_id);
    $stmt_client_id->execute([':id_usuario' => $_SESSION['user_id']]);
    $cliente_info = $stmt_client_id->fetch();

    if (!$cliente_info) {
        $error_message = "Error: No se encontró la información del cliente. Contacte a soporte.";
        $cliente_id = 0;
    } else {
        $cliente_id = $cliente_info['id_cliente'];
    }

    // 2. Obtener las órdenes del cliente actual
    $ordenes = [];
    if ($cliente_id > 0) {
        $sql_ordenes = "SELECT id_order, fecha_orden, total, estado 
                        FROM ordenes 
                        WHERE id_cliente = :id_cliente 
                        ORDER BY fecha_orden DESC";
        $stmt_ordenes = $pdo->prepare($sql_ordenes);
        $stmt_ordenes->execute([':id_cliente' => $cliente_id]);
        $ordenes = $stmt_ordenes->fetchAll();
    }

} catch (\PDOException $e) {
    $error_message = "Error al cargar tu historial de compras. " . $e->getMessage();
    $ordenes = [];
}

require_once './includes/header.php'; 
?>

<div class="container" style="padding: 20px 0;">
    <h1 style="border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 20px;">
        🛒 <?php echo $page_title; ?>
    </h1>

    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <?php if (empty($ordenes)): ?>
        <div class="alert alert-info" style="text-align: center; padding: 30px;">
            Aún no tienes ninguna compra registrada. ¡Es hora de explorar nuestro <a href="<?php echo $base_path; ?>index.php">Catálogo</a>!
        </div>
    <?php else: ?>

        <table class="data-table" style="width: 100%; border-collapse: separate; border-spacing: 0 10px;">
            <thead>
                <tr>
                    <th style="padding: 12px; text-align: left; background-color: #eee;"># ORDEN</th>
                    <th style="padding: 12px; text-align: left; background-color: #eee;">FECHA</th>
                    <th style="padding: 12px; text-align: right; background-color: #eee;">TOTAL</th>
                    <th style="padding: 12px; text-align: center; background-color: #eee;">ESTADO</th>
                    <th style="padding: 12px; text-align: center; background-color: #eee;">DETALLE</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ordenes as $orden): ?>
                    <tr style="background-color: white; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border-radius: 4px;">
                        <td style="padding: 15px; border-radius: 4px 0 0 4px; font-weight: bold; color: var(--ml-dark-blue);">
                            #<?php echo $orden['id_order']; ?>
                        </td>
                        <td style="padding: 15px;">
                            <?php echo date('d/m/Y', strtotime($orden['fecha_orden'])); ?>
                        </td>
                        <td style="padding: 15px; text-align: right; font-weight: bold;">
                            $<?php echo number_format($orden['total'], 2); ?>
                        </td>
                        <td style="padding: 15px; text-align: center;">
                            <span class="badge" style="
                                padding: 5px 10px; border-radius: 12px; font-size: 13px; font-weight: 600; 
                                background-color: 
                                <?php 
                                    if ($orden['estado'] == 'Completado') echo '#28a745'; 
                                    elseif ($orden['estado'] == 'Cancelado') echo '#dc3545'; 
                                    else echo '#ffc107'; 
                                ?>;
                                color: white;">
                                <?php echo htmlspecialchars($orden['estado']); ?>
                            </span>
                        </td>
                        <td style="padding: 15px; text-align: center; border-radius: 0 4px 4px 0;">
                            <a href="order_detail.php?id=<?php echo $orden['id_order']; ?>" class="btn btn-secondary" style="padding: 5px 10px; font-size: 13px;">Ver Detalle</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php endif; ?>
</div>

<?php require_once './includes/footer.php'; ?>