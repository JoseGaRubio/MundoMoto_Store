<?php
// admin/user_form.php

// **Paso Crítico:** Incluir el chequeo de seguridad
require_once 'security_check.php';
require_once '../includes/db_config.php';

$id_usuario = (int)($_GET['id'] ?? 0);
$is_edit = $id_usuario > 0;
$page_title = $is_edit ? "Editar Usuario #{$id_usuario}" : "Crear Nuevo Usuario";

$user = [];
$client = [];
$error_message = '';

if ($is_edit) {
    try {
        // 1. Cargar datos de la tabla 'usuarios'
        $sql_user = "SELECT id_usuario, nombre, cedula_identidad, rol FROM usuarios WHERE id_usuario = :id";
        $stmt_user = $pdo->prepare($sql_user);
        $stmt_user->execute([':id' => $id_usuario]);
        $user = $stmt_user->fetch();

        // 2. Cargar datos de la tabla 'clientes' (puede que no exista si es un admin puro)
        $sql_client = "SELECT telefono, direccion, email FROM clientes WHERE id_usuario = :id";
        $stmt_client = $pdo->prepare($sql_client);
        $stmt_client->execute([':id' => $id_usuario]);
        $client_data = $stmt_client->fetch();
        
        // Unir datos
        if ($client_data) {
            $client = $client_data;
        }

        if (!$user) {
            $error_message = "Usuario no encontrado.";
            $is_edit = false; // Cambiar a modo creación si no se encuentra
        }

    } catch (\PDOException $e) {
        $error_message = "Error al cargar los datos: " . $e->getMessage();
    }
}

// Datos a usar en el formulario (siempre inicializados)
$data = array_merge([
    'nombre' => '',
    'cedula_identidad' => '',
    'rol' => 'cliente',
    'telefono' => '',
    'direccion' => '',
    'email' => '',
], $user, $client);


// Incluir el header específico del administrador
require_once '../includes/admin_header.php'; 
?>

<div class="container admin-main-content">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h1 class="page-header"><?php echo $page_title; ?></h1>
        <a href="user_list.php" class="btn btn-secondary">← Volver al Listado</a>
    </div>

    <?php if (isset($error_message) && !empty($error_message)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>
    
    <form action="user_logic.php" method="POST" class="admin-form">
        
        <input type="hidden" name="action" value="<?php echo $is_edit ? 'edit' : 'create'; ?>">
        <?php if ($is_edit): ?>
            <input type="hidden" name="id_usuario" value="<?php echo $id_usuario; ?>">
        <?php endif; ?>

        <fieldset class="form-section">
            <legend>Datos de Usuario y Rol</legend>
            
            <div class="form-group">
                <label for="nombre">Nombre Completo (*)</label>
                <input type="text" id="nombre" name="nombre" required 
                       value="<?php echo htmlspecialchars($data['nombre']); ?>">
            </div>

            <div class="form-group">
                <label for="cedula_identidad">Cédula de Identidad (*)</label>
                <input type="text" id="cedula_identidad" name="cedula_identidad" required 
                       value="<?php echo htmlspecialchars($data['cedula_identidad']); ?>"
                       <?php echo $is_edit ? 'readonly title="La cédula no se puede editar."' : ''; ?>>
            </div>

            <div class="form-group">
                <label for="rol">Rol de Acceso (*)</label>
                <select id="rol" name="rol" required>
                    <option value="cliente" <?php echo $data['rol'] == 'cliente' ? 'selected' : ''; ?>>Cliente</option>
                    <option value="admin" <?php echo $data['rol'] == 'admin' ? 'selected' : ''; ?>>Administrador</option>
                </select>
            </div>
        </fieldset>
        
        <fieldset class="form-section">
            <legend>Contraseña <?php echo $is_edit ? '(Dejar vacío para no cambiar)' : '(*)'; ?></legend>
            
            <div class="form-group">
                <label for="password">Nueva Contraseña</label>
                <input type="password" id="password" name="password" 
                       <?php echo $is_edit ? '' : 'required'; ?>>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirmar Contraseña</label>
                <input type="password" id="confirm_password" name="confirm_password"
                       <?php echo $is_edit ? '' : 'required'; ?>>
            </div>
        </fieldset>

        <fieldset class="form-section">
            <legend>Datos de Contacto (Clientes)</legend>

            <div class="form-group">
                <label for="email">Correo Electrónico</label>
                <input type="email" id="email" name="email" 
                       value="<?php echo htmlspecialchars($data['email']); ?>">
            </div>
            
            <div class="form-group">
                <label for="telefono">Teléfono</label>
                <input type="text" id="telefono" name="telefono" 
                       value="<?php echo htmlspecialchars($data['telefono']); ?>">
            </div>

            <div class="form-group">
                <label for="direccion">Dirección de Envío</label>
                <textarea id="direccion" name="direccion"><?php echo htmlspecialchars($data['direccion']); ?></textarea>
            </div>
        </fieldset>

        <button type="submit" class="btn btn-success" style="width: 100%; margin-top: 20px;">
            <?php echo $is_edit ? 'Guardar Cambios' : 'Crear Usuario'; ?>
        </button>
        
    </form>
</div>

<?php 
// Usar el footer principal
require_once '../includes/footer.php'; 
?>