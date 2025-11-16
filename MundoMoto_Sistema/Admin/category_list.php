<?php
// admin/category_list.php

require_once 'security_check.php';
require_once '../includes/db_config.php';
$page_title = "Gestión de Categorías";

$error_message = '';
$success_message = '';
$new_category_name = '';

// --- Lógica de Creación/Eliminación de Categorías ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $new_category_name = trim($_POST['nombre'] ?? '');
        if (empty($new_category_name)) {
            $error_message = "El nombre de la categoría no puede estar vacío.";
        } else {
            try {
                // Insertar nueva categoría
                $sql = "INSERT INTO categorias (nombre) VALUES (:nombre)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':nombre' => $new_category_name]);
                $success_message = "Categoría '{$new_category_name}' creada exitosamente.";
                $new_category_name = ''; // Limpiar campo
            } catch (\PDOException $e) {
                // Manejar error de categoría duplicada (si tienes un UNIQUE constraint)
                $error_message = "Error al crear la categoría. Podría ya existir.";
            }
        }
    }
} elseif (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id_categoria = (int)$_GET['id'];
    try {
        // **IMPORTANTE:** Verificar si hay productos asociados antes de eliminar
        $sql_check = "SELECT COUNT(*) FROM productos WHERE id_categoria = :id";
        $stmt_check = $pdo->prepare($sql_check);
        $stmt_check->execute([':id' => $id_categoria]);
        
        if ($stmt_check->fetchColumn() > 0) {
            $error_message = "No se puede eliminar la categoría porque tiene productos asociados.";
        } else {
            $sql = "DELETE FROM categorias WHERE id_categoria = :id";
            $pdo->prepare($sql)->execute([':id' => $id_categoria]);
            $success_message = "Categoría eliminada exitosamente.";
        }
    } catch (\PDOException $e) {
        $error_message = "Error al eliminar la categoría.";
    }
    // Redirigir para limpiar la URL de GET parameters
    header("Location: category_list.php");
    exit();
}
// --- Fin Lógica ---

// Consulta de todas las categorías para listarlas
try {
    $sql_list = "SELECT id_categoria, nombre FROM categorias ORDER BY nombre ASC";
    $stmt_list = $pdo->query($sql_list);
    $categorias = $stmt_list->fetchAll();
} catch (\PDOException $e) {
    $categorias = [];
    $error_message = "Error al cargar categorías.";
}

require_once '../includes/admin_header.php'; 
?>

<div class="container admin-main-content">
    <h1 class="page-header">🏷️ <?php echo $page_title; ?></h1>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>
    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>
    
    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 30px;">
        
        <div class="card" style="padding: 20px; background-color: white; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <h3>Crear Nueva Categoría</h3>
            <form action="category_list.php" method="POST">
                <input type="hidden" name="action" value="create">
                <div class="form-group">
                    <label for="nombre">Nombre de la Categoría</label>
                    <input type="text" id="nombre" name="nombre" required 
                           value="<?php echo htmlspecialchars($new_category_name); ?>"
                           placeholder="Ej: Cascos, Llantas, Accesorios">
                </div>
                <button type="submit" class="btn btn-success">Guardar Categoría</button>
            </form>
        </div>

        <div>
            <h3>Categorías Existentes (<?php echo count($categorias); ?>)</h3>
            <?php if (empty($categorias)): ?>
                <div class="alert alert-info">Aún no hay categorías registradas.</div>
            <?php else: ?>
                <table class="data-table" style="background-color: white;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th style="text-align: center;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categorias as $cat): ?>
                            <tr>
                                <td><?php echo $cat['id_categoria']; ?></td>
                                <td><?php echo htmlspecialchars($cat['nombre']); ?></td>
                                <td style="text-align: center;">
                                    <a href="category_list.php?action=delete&id=<?php echo $cat['id_categoria']; ?>" 
                                       class="btn btn-danger" 
                                       onclick="return confirm('¿Estás seguro de ELIMINAR la categoría <?php echo htmlspecialchars($cat['nombre']); ?>?');"
                                       style="padding: 5px 10px; font-size: 13px;">Eliminar</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>