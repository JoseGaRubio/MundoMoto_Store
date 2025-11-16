<?php
// admin/product_form.php

require_once 'security_check.php';
require_once '../includes/db_config.php';

$id_producto = (int)($_GET['id'] ?? 0);
$is_edit = $id_producto > 0;
$page_title = $is_edit ? "Editar Producto #{$id_producto}" : "Crear Nuevo Producto";

$product_data = [];
$error_message = '';
$categorias = []; // Array para el selector de categorías

try {
    // Cargar Categorías para el selector
    $sql_cat = "SELECT id_categoria, nombre FROM categorias ORDER BY nombre ASC";
    $stmt_cat = $pdo->query($sql_cat);
    $categorias = $stmt_cat->fetchAll(PDO::FETCH_ASSOC);

    // Cargar datos si es modo edición
    if ($is_edit) {
        // Se añade 'imagen_url' a la selección
        $sql_prod = "SELECT id_producto, nombre, descripcion, precio_venta, stock, id_categoria, imagen_url FROM productos WHERE id_producto = :id";
        $stmt_prod = $pdo->prepare($sql_prod);
        $stmt_prod->execute([':id' => $id_producto]);
        $product_data = $stmt_prod->fetch(PDO::FETCH_ASSOC);

        if (!$product_data) {
            $error_message = "Producto no encontrado.";
            $is_edit = false; 
        }
    }
} catch (\PDOException $e) {
    $error_message = "Error al cargar datos necesarios: " . $e->getMessage();
}

// Datos a usar en el formulario (siempre inicializados)
$data = array_merge([
    'nombre' => '',
    'descripcion' => '',
    'precio_venta' => 0.00,
    'stock' => 0,
    'id_categoria' => '',
    'imagen_url' => '', // Nuevo campo
], $product_data);

require_once '../includes/admin_header.php'; 
?>

<div class="container admin-main-content">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h1 class="page-header">🛠️ <?php echo $page_title; ?></h1>
        <a href="product_list.php" class="btn btn-secondary">← Volver al Listado de Productos</a>
    </div>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>
    
    <form action="product_logic.php" method="POST" class="admin-form" enctype="multipart/form-data">
        
        <input type="hidden" name="action" value="<?php echo $is_edit ? 'edit' : 'create'; ?>">
        <?php if ($is_edit): ?>
            <input type="hidden" name="id_producto" value="<?php echo $id_producto; ?>">
        <?php endif; ?>

        <fieldset class="form-section">
            <legend>Información del Producto</legend>

            <div class="form-group">
                <label for="nombre">Nombre (*)</label>
                <input type="text" id="nombre" name="nombre" required 
                       value="<?php echo htmlspecialchars($data['nombre']); ?>">
            </div>

            <div class="form-group">
                <label for="descripcion">Descripción</label>
                <textarea id="descripcion" name="descripcion" rows="4"><?php echo htmlspecialchars($data['descripcion']); ?></textarea>
            </div>

            <div class="form-group">
                <label for="imagen">Imagen del Producto (JPG/PNG)</label>
                <input type="file" id="imagen" name="imagen" accept="image/png, image/jpeg" 
                       <?php echo $is_edit && !empty($data['imagen_url']) ? '' : 'required'; ?>>
                <?php if ($is_edit && !empty($data['imagen_url'])): ?>
                    <small>
                        Imagen actual: <a href="../<?php echo htmlspecialchars($data['imagen_url']); ?>" target="_blank">Ver Imagen</a>
                        <img src="../<?php echo htmlspecialchars($data['imagen_url']); ?>" style="max-width: 100px; display: block; margin-top: 5px; border: 1px solid #ccc;">
                        (Si subes un nuevo archivo, reemplazará el actual.)
                    </small>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="id_categoria">Categoría (*)</label>
                <select id="id_categoria" name="id_categoria" required>
                    <option value="">-- Seleccionar Categoría --</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?php echo $cat['id_categoria']; ?>"
                                <?php echo $data['id_categoria'] == $cat['id_categoria'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['nombre']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small><a href="category_list.php" target="_blank">Administrar Categorías</a></small>
            </div>
        </fieldset>
        
        <fieldset class="form-section">
            <legend>Precios e Inventario</legend>
            
            <div style="display: flex; gap: 20px;">
                <div class="form-group" style="flex: 1;">
                    <label for="precio_venta">Precio de Venta ($) (*)</label>
                    <input type="number" id="precio_venta" name="precio_venta" step="0.01" min="0" required 
                           value="<?php echo htmlspecialchars(number_format($data['precio_venta'], 2, '.', '')); ?>">
                </div>
                
                <div class="form-group" style="flex: 1;">
                    <label for="stock">Stock (Inventario) (*)</label>
                    <input type="number" id="stock" name="stock" min="0" required 
                           value="<?php echo htmlspecialchars($data['stock']); ?>">
                </div>
            </div>
        </fieldset>

        <button type="submit" class="btn btn-success" style="width: 100%; margin-top: 20px;">
            <?php echo $is_edit ? 'Guardar Cambios' : 'Crear Producto'; ?>
        </button>
        
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>