<?php
// ... código PHP anterior (index.php) ...
require_once './includes/db_config.php';

// Lógica de Búsqueda
$search_term = $_GET['search'] ?? '';
$search_param = '%' . $search_term . '%';

// 1. Consulta SQL para productos (CORREGIDA PARA PLACEHOLDERS)
$sql = "SELECT id_producto, nombre, descripcion, precio_venta, stock, imagen_url 
        FROM productos 
        WHERE nombre LIKE :search_nombre OR descripcion LIKE :search_descripcion
        ORDER BY nombre ASC"; 

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':search_nombre' => $search_param,
    ':search_descripcion' => $search_param
]);
$productos = $stmt->fetchAll();

// Incluir el header (contiene la lógica del buscador)
require_once './includes/header.php';
?>

<h2>
    <?php 
    if (!empty($search_term)) {
        echo 'Resultados para: "' . htmlspecialchars($search_term) . '"';
    } else {
        echo '🚀 Catálogo de Productos para Motos';
    }
    ?>
</h2>

<?php if (empty($productos)): ?>
    <div class="alert alert-danger">No se encontraron productos que coincidan con tu búsqueda.</div>
<?php else: ?>
    <div class="product-grid">
        <?php foreach ($productos as $producto): ?>
            <div class="product-card">
                
                
                <div class="product-card-img">
                    <?php 
                    $image_path_db = htmlspecialchars($producto['imagen_url']);
                    $img_src = !empty($image_path_db) 
                                ? $base_path . $image_path_db
                                : "{$base_path}assets/img/logo.png"; // Usar el logo como fallback
                    ?>
                    <img src="<?php echo $img_src; ?>" alt="<?php echo htmlspecialchars($producto['nombre']); ?>">
                </div>

                <h3><?php echo htmlspecialchars($producto['nombre']); ?></h3>

                <?php
                // Se asume que el precio es un float
                $precio_int = floor($producto['precio_venta']);
                $precio_dec = round(($producto['precio_venta'] - $precio_int) * 100);
                ?>
                <div class="price">
                    $ <?php echo number_format($precio_int, 0, '', '.'); ?>
                    <span class="price-fraction"><?php echo str_pad($precio_dec, 2, '0', STR_PAD_LEFT); ?></span>
                </div>

                <?php if ($producto['stock'] > 0): ?>
                    <form action="<?php echo $base_path; ?>carrito_logic.php" method="POST">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="id_producto" value="<?php echo $producto['id_producto']; ?>">
                        <input type="hidden" name="name" value="<?php echo htmlspecialchars($producto['nombre']); ?>">
                        <input type="hidden" name="price" value="<?php echo $producto['precio_venta']; ?>">
                        <input type="hidden" name="max_stock" value="<?php echo $producto['stock']; ?>">
                        <input type="hidden" name="qty" value="1">
                        <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">
                            Agregar al Carrito
                        </button>
                    </form>
                <?php else: ?>
                    <button class="btn btn-secondary" disabled style="width: 100%; margin-top: 10px;">
                        ¡Agotado!
                    </button>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once './includes/footer.php'; ?>