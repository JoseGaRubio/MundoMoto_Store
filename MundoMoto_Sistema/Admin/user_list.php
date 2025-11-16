<?php
// admin/user_list.php

// **Paso Crítico:** Incluir el chequeo de seguridad
require_once 'security_check.php';

// Incluir configuración de la base de datos
require_once '../includes/db_config.php';
$page_title = "Gestión de Usuarios";

try {
    // Consulta para obtener todos los usuarios
    $sql = "SELECT id_usuario, nombre, cedula_identidad, rol FROM usuarios ORDER BY rol DESC, nombre ASC";
    $stmt = $pdo->query($sql);
    $usuarios = $stmt->fetchAll();

} catch (\PDOException $e) {
    $usuarios = [];
    $error_message = "Error al cargar el listado de usuarios: " . $e->getMessage();
}

// Incluir el header específico del administrador
require_once '../includes/admin_header.php'; 
?>

<div class="container admin-main-content">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h1 class="page-header"><?php echo $page_title; ?></h1>
        <a href="user_form.php" class="btn btn-primary">➕ Agregar Nuevo Usuario</a>
    </div>

    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <?php if (empty($usuarios)): ?>
        <div class="alert alert-info">No hay usuarios registrados en el sistema.</div>
    <?php else: ?>

        <table class="data-table" style="width: 100%; border-collapse: collapse; background-color: white; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <thead>
                <tr style="background-color: #eee;">
                    <th style="padding: 12px; text-align: left;">ID</th>
                    <th style="padding: 12px; text-align: left;">Nombre</th>
                    <th style="padding: 12px; text-align: left;">Cédula</th>
                    <th style="padding: 12px; text-align: center;">Rol</th>
                    <th style="padding: 12px; text-align: center;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $usuario): ?>
                    <tr style="border-bottom: 1px solid #ddd;">
                        <td style="padding: 12px;"><?php echo $usuario['id_usuario']; ?></td>
                        <td style="padding: 12px; font-weight: bold;"><?php echo htmlspecialchars($usuario['nombre']); ?></td>
                        <td style="padding: 12px;"><?php echo htmlspecialchars($usuario['cedula_identidad']); ?></td>
                        <td style="padding: 12px; text-align: center;">
                            <?php 
                            $role_color = ($usuario['rol'] == 'admin') ? 'red' : 'green';
                            echo "<span style='color: {$role_color}; font-weight: 500;'>". ucfirst($usuario['rol']) . "</span>";
                            ?>
                        </td>
                        <td style="padding: 12px; text-align: center;">
                            <a href="user_form.php?id=<?php echo $usuario['id_usuario']; ?>" 
                               class="btn btn-secondary" style="padding: 5px 10px; font-size: 12px; margin-right: 5px;">Editar</a>
                            
                            <a href="user_logic.php?action=delete&id=<?php echo $usuario['id_usuario']; ?>" 
                               class="btn" onclick="return confirm('ADVERTENCIA: ¿Estás seguro de ELIMINAR al usuario <?php echo htmlspecialchars($usuario['nombre']); ?>?');"
                               style="background-color: #dc3545; color: white; padding: 5px 10px; font-size: 12px;">Eliminar</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php endif; ?>
</div>

<?php 
// Usar el footer principal
require_once '../includes/footer.php'; 
?>