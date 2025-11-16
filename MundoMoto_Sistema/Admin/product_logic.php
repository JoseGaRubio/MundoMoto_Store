<?php
// admin/product_logic.php

require_once 'security_check.php';
require_once '../includes/db_config.php';

$base_path_admin = 'product_list.php'; // Redirección por defecto

// ** CONFIGURACIÓN DE SUBIDA **
$upload_dir = '../assets/img/products/'; // Carpeta de destino (debe existir!)
$db_path_prefix = 'assets/img/products/'; // Ruta que se guardará en la DB
// ** IMPORTANTE: ASEGÚRATE DE CREAR LA CARPETA `assets/img/products` EN LA RAÍZ DEL PROYECTO **

$action = $_REQUEST['action'] ?? '';
$id_producto = (int)($_REQUEST['id_producto'] ?? $_REQUEST['id'] ?? 0);
$success_message = '';
$error_message = '';
$imagen_url = '';
$file_error = '';

// --- Lógica de Manejo de Imagen ---

// 1. Manejar la subida de un nuevo archivo
if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
    $file_tmp_name = $_FILES['imagen']['tmp_name'];
    $file_name = basename($_FILES['imagen']['name']);
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    $allowed_ext = ['jpg', 'jpeg', 'png'];

    // Validación de tipo de archivo y tamaño
    if (!in_array($file_ext, $allowed_ext)) {
        $file_error = "Error: Solo se permiten archivos JPG y PNG.";
    } elseif ($_FILES['imagen']['size'] > 5000000) { // 5MB
        $file_error = "Error: El archivo es demasiado grande (máx 5MB).";
    } else {
        // Crear un nombre único para evitar colisiones
        $unique_name = uniqid('prod_', true) . '.' . $file_ext;
        $target_file = $upload_dir . $unique_name;
        
        if (move_uploaded_file($file_tmp_name, $target_file)) {
            // Ruta a guardar en la base de datos (relativa a la raíz del proyecto)
            $imagen_url = $db_path_prefix . $unique_name;
        } else {
            $file_error = "Error al mover el archivo subido.";
        }
    }
} 
// 2. Si no se sube un nuevo archivo en modo edición, mantener la URL existente
elseif ($action == 'edit' && $id_producto > 0) {
    try {
        $sql_current = "SELECT imagen_url FROM productos WHERE id_producto = :id";
        $stmt_current = $pdo->prepare($sql_current);
        $stmt_current->execute([':id' => $id_producto]);
        $current_url = $stmt_current->fetchColumn();
        $imagen_url = $current_url ?: ''; // Mantiene la ruta existente
    } catch (\PDOException $e) {
        $file_error = "Advertencia: No se pudo obtener la imagen actual.";
    }
}
// 3. Si es creación y no hay imagen, debe haber un error (ya que el campo es requerido en el form)
elseif ($action == 'create' && empty($imagen_url) && !isset($_FILES['imagen'])) {
    $file_error = "Debe seleccionar una imagen para el nuevo producto.";
}

// --- Fin Lógica de Manejo de Imagen ---

if ($_SERVER["REQUEST_METHOD"] == "POST" && ($action == 'create' || $action == 'edit')) {
    
    // Obtener y sanear datos POST
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $precio_venta = floatval($_POST['precio_venta'] ?? 0.00);
    $stock = intval($_POST['stock'] ?? 0);
    $id_categoria = intval($_POST['id_categoria'] ?? 0);

    // 1. VALIDACIÓN DE DATOS (incluyendo el error de archivo)
    if (!empty($file_error)) {
        $error_message = $file_error;
    } elseif (empty($nombre) || $precio_venta <= 0 || $stock < 0 || $id_categoria <= 0) {
        $error_message = "El Nombre, Precio, Stock y Categoría son obligatorios y deben ser válidos.";
    }

    if (empty($error_message)) {
        try {
            $pdo->beginTransaction();

            // 2. LÓGICA DE CREACIÓN (CREATE)
            if ($action == 'create') {
                $sql = "INSERT INTO productos (nombre, descripcion, precio_venta, stock, id_categoria, imagen_url) 
                        VALUES (:nombre, :descripcion, :precio_venta, :stock, :id_categoria, :imagen_url)"; // CAMBIO
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nombre' => $nombre,
                    ':descripcion' => $descripcion,
                    ':precio_venta' => $precio_venta,
                    ':stock' => $stock,
                    ':id_categoria' => $id_categoria,
                    ':imagen_url' => $imagen_url // CAMBIO
                ]);
                $success_message = "Producto '{$nombre}' creado exitosamente.";
            } 
            
            // 3. LÓGICA DE EDICIÓN (UPDATE)
            elseif ($action == 'edit' && $id_producto > 0) {
                // La variable $imagen_url ya contiene la nueva ruta O la ruta anterior.
                $sql = "UPDATE productos SET 
                            nombre = :nombre, 
                            descripcion = :descripcion, 
                            precio_venta = :precio_venta, 
                            stock = :stock, 
                            id_categoria = :id_categoria,
                            imagen_url = :imagen_url /* CAMBIO */
                        WHERE id_producto = :id_producto";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nombre' => $nombre,
                    ':descripcion' => $descripcion,
                    ':precio_venta' => $precio_venta,
                    ':stock' => $stock,
                    ':id_categoria' => $id_categoria,
                    ':imagen_url' => $imagen_url, // CAMBIO
                    ':id_producto' => $id_producto
                ]);
                $success_message = "Producto #{$id_producto} actualizado exitosamente.";
            }

            $pdo->commit();
            
        } catch (\PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error_message = "Error en la base de datos durante la operación: " . $e->getMessage();
        }
    }
    
} 

// 4. LÓGICA DE ELIMINACIÓN (DELETE) - Se mantiene igual, pero podrías querer eliminar la imagen física
elseif ($action == 'delete' && $id_producto > 0) {
    try {
        $pdo->beginTransaction();
        
        // 4.1 Obtener la ruta de la imagen antes de eliminar el registro
        $sql_get_img = "SELECT imagen_url FROM productos WHERE id_producto = :id";
        $img_to_delete = $pdo->prepare($sql_get_img);
        $img_to_delete->execute([':id' => $id_producto]);
        $image_path = $img_to_delete->fetchColumn();
        
        // 4.2 Verificar si hay detalles de órdenes asociados
        $sql_check = "SELECT COUNT(*) FROM detalle_orden WHERE id_producto = :id";
        $stmt_check = $pdo->prepare($sql_check);
        $stmt_check->execute([':id' => $id_producto]);

        if ($stmt_check->fetchColumn() > 0) {
            $error_message = "No se puede eliminar el producto porque tiene órdenes de venta históricas asociadas.";
            $pdo->rollBack();
        } else {
            // 4.3 Eliminar el producto de la tabla principal
            $sql = "DELETE FROM productos WHERE id_producto = :id";
            $pdo->prepare($sql)->execute([':id' => $id_producto]);
            
            // 4.4 Eliminar el archivo físico (si existe)
            if ($image_path && file_exists('../' . $image_path)) {
                unlink('../' . $image_path);
            }
            
            $pdo->commit();
            $success_message = "Producto eliminado correctamente.";
        }
        
    } catch (\PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = "Error al intentar eliminar el producto: " . $e->getMessage();
    }
} else {
    // Si no es un POST válido ni una acción DELETE
    $error_message = "Solicitud inválida o acción no reconocida.";
}

// 5. REDIRECCIÓN FINAL (manejo de mensajes)
if (!empty($success_message)) {
    $_SESSION['flash_message'] = $success_message;
} elseif (!empty($error_message)) {
    $_SESSION['flash_message_error'] = $error_message;
}

// Redirigir al listado de productos
header("Location: {$base_path_admin}");
exit();
?>