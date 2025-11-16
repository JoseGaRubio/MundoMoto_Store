<?php
// order_logic.php (Incluido dentro de dashboard.php)

// 1. Verificar si es una solicitud válida
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash_message'] = "Acceso no autorizado a la lógica de órdenes.";
    header("Location: dashboard.php?page=order_list");
    exit();
}

$id_order = (int)($_POST['id_order'] ?? 0);
$new_status = trim($_POST['new_status'] ?? '');
$redirect_to = "dashboard.php?page=order_details&id={$id_order}";

if ($id_order <= 0 || empty($new_status)) {
    $_SESSION['flash_message'] = "ID de orden o estado inválido.";
    header("Location: dashboard.php?page=order_list");
    exit();
}

// Estados válidos para el ENUM
$valid_statuses = ['Pendiente', 'Procesando', 'Enviado', 'Completado', 'Cancelado'];

if (!in_array($new_status, $valid_statuses)) {
    $_SESSION['flash_message'] = "El estado seleccionado no es válido.";
    header("Location: " . $redirect_to);
    exit();
}

try {
    $current_status = '';
    
    // 2. Obtener el estado actual
    $sql_get = "SELECT estado FROM ordenes WHERE id_order = :id";
    $stmt_get = $pdo->prepare($sql_get);
    $stmt_get->execute([':id' => $id_order]);
    $current_status = $stmt_get->fetchColumn();

    if (!$current_status) {
        throw new \Exception("Orden no encontrada.");
    }

    // Lógica para Cancelación (reintegro de stock)
    if ($new_status === 'Cancelado' && $current_status !== 'Cancelado' && $current_status !== 'Completado') {
        $pdo->beginTransaction();

        // 3. Reintegrar Stock
        $sql_details = "SELECT id_producto, cantidad FROM detalle_orden WHERE id_order = :id";
        $stmt_details = $pdo->prepare($sql_details);
        $stmt_details->execute([':id' => $id_order]);
        $details = $stmt_details->fetchAll();

        $sql_stock_update = "UPDATE productos SET stock = stock + :cantidad WHERE id_producto = :id_producto";
        $stmt_stock = $pdo->prepare($sql_stock_update);

        foreach ($details as $item) {
            $stmt_stock->execute([
                ':cantidad' => $item['cantidad'],
                ':id_producto' => $item['id_producto']
            ]);
        }
        
        // 4. Actualizar estado de la orden a Cancelado
        $sql_update = "UPDATE ordenes SET estado = :new_status WHERE id_order = :id";
        $stmt_update = $pdo->prepare($sql_update);
        $stmt_update->execute([':new_status' => $new_status, ':id' => $id_order]);

        $pdo->commit();
        $_SESSION['flash_message'] = "Orden #{$id_order} **CANCELADA**. El stock ha sido reintegrado.";

    } elseif ($new_status !== 'Cancelado') {
        // Lógica de cambio de estado normal (Procesando, Enviado, Completado)
        $sql_update = "UPDATE ordenes SET estado = :new_status WHERE id_order = :id";
        $stmt_update = $pdo->prepare($sql_update);
        $stmt_update->execute([':new_status' => $new_status, ':id' => $id_order]);
        
        $_SESSION['flash_message'] = "El estado de la orden #{$id_order} ha cambiado a **{$new_status}**.";

    } else {
        // Caso: Intentar cancelar una orden ya Cancelada o Completada (ignorar)
        $_SESSION['flash_message'] = "Advertencia: La orden ya está en estado {$current_status} y no se puede modificar.";
    }

} catch (\Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['flash_message'] = "Error al actualizar la orden: " . $e->getMessage();
} catch (\PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['flash_message'] = "Error de BD al actualizar: " . $e->getMessage();
}

header("Location: " . $redirect_to);
exit();