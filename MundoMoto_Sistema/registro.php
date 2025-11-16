<?php
// registro.php (Contiene el formulario y la lógica de registro)

// 1. Inicia la sesión de PHP (¡DEBE IR AL PRINCIPIO!)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 2. Incluye configuración de la base de datos y define la ruta base
require_once './includes/db_config.php';
$base_path = '/MundoMoto_Sistema/'; 

// 3. Redireccionar si el usuario ya está logueado
if (isset($_SESSION['user_id'])) {
    header("Location: {$base_path}index.php");
    exit();
}

$error_message = '';
$success_message = '';
$old_data = [];

// 4. Lógica de procesamiento del formulario (Registro)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Obtener y sanear datos
    $nombre = trim($_POST['nombre'] ?? '');
    $cedula = trim($_POST['cedula'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $telefono = trim($_POST['telefono'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Guardar datos ingresados para rellenar si hay error
    $old_data = [
        'nombre' => $nombre, 'cedula' => $cedula, 'email' => $email, 
        'telefono' => $telefono, 'direccion' => $direccion
    ];

    // 5. Validación de Datos
    if (empty($nombre) || empty($cedula) || empty($email) || empty($password) || empty($confirm_password)) {
        $error_message = "Todos los campos obligatorios deben ser llenados.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Las contraseñas no coinciden.";
    } elseif (strlen($password) < 6) {
        $error_message = "La contraseña debe tener al menos 6 caracteres.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "El formato del correo electrónico es inválido.";
    }

    // 6. Si no hay errores iniciales, proceder con la base de datos
    if (empty($error_message)) {
        
        try {
            // A. Verificar unicidad de Cédula
            $sql_check = "SELECT COUNT(*) FROM usuarios WHERE cedula_identidad = :cedula";
            $stmt_check = $pdo->prepare($sql_check);
            $stmt_check->execute([':cedula' => $cedula]);
            
            if ($stmt_check->fetchColumn() > 0) {
                $error_message = "La cédula de identidad ya está registrada.";
            } else {
                
                // B. Iniciar Transacción (para asegurar que ambas inserciones se hagan o ninguna)
                $pdo->beginTransaction();
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // C. Insertar en la tabla 'usuarios'
                // Rol por defecto: 'cliente'
                $sql_user = "INSERT INTO usuarios (cedula_identidad, nombre, contrasena_hash, rol) 
                             VALUES (:cedula, :nombre, :password_hash, 'cliente')";
                $stmt_user = $pdo->prepare($sql_user);
                $stmt_user->execute([
                    ':cedula' => $cedula,
                    ':nombre' => $nombre,
                    ':password_hash' => $hashed_password
                ]);

                $id_usuario = $pdo->lastInsertId();

                // D. Insertar en la tabla 'clientes'
                $sql_client = "INSERT INTO clientes (id_usuario, nombre, telefono, direccion, email) 
                               VALUES (:id_usuario, :nombre, :telefono, :direccion, :email)";
                $stmt_client = $pdo->prepare($sql_client);
                $stmt_client->execute([
                    ':id_usuario' => $id_usuario,
                    ':nombre' => $nombre,
                    ':telefono' => $telefono,
                    ':direccion' => $direccion,
                    ':email' => $email
                ]);

                // E. Confirmar la transacción
                $pdo->commit();

                // F. Inicio de Sesión Automático y Redirección
                $_SESSION['user_id'] = $id_usuario;
                $_SESSION['user_name'] = $nombre;
                $_SESSION['user_rol'] = 'cliente';
                
                $_SESSION['flash_message'] = "¡Registro exitoso! Bienvenido/a, {$nombre}.";
                
                header("Location: {$base_path}index.php");
                exit();
            }

        } catch (\PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error_message = "Error al registrar. Inténtalo de nuevo. Contacta soporte si persiste."; 
            // Para debug, podrías usar: $error_message = $e->getMessage();
        }
    }
}

// 7. Incluir el header (después de la lógica)
require_once './includes/header.php'; 

// Carga de datos antiguos si falló el POST
$form_data = ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($error_message)) ? $old_data : [];

// Si se usa un mensaje flash (ej. al redireccionar desde login.php)
if (isset($_SESSION['flash_message'])) {
    $success_message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}
?>

<div class="auth-container">
    <h2>Crear Cuenta en Mundo Moto Store</h2>
    <p style="text-align: center; color: #555;">Completa tus datos para unirte a la comunidad.</p>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>
    
    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
    <?php endif; ?>
    
    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
        
        <div class="form-group">
            <label for="nombre">Nombre Completo (*)</label>
            <input type="text" id="nombre" name="nombre" 
                   value="<?php echo htmlspecialchars($form_data['nombre'] ?? ''); ?>"
                   required>
        </div>

        <div class="form-group">
            <label for="cedula">Cédula de Identidad (*)</label>
            <input type="text" id="cedula" name="cedula" 
                   value="<?php echo htmlspecialchars($form_data['cedula'] ?? ''); ?>"
                   required>
        </div>

        <div class="form-group">
            <label for="email">Correo Electrónico (*)</label>
            <input type="email" id="email" name="email" 
                   value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>"
                   required>
        </div>
        
        <div class="form-group">
            <label for="telefono">Teléfono</label>
            <input type="text" id="telefono" name="telefono" 
                   value="<?php echo htmlspecialchars($form_data['telefono'] ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="direccion">Dirección de Envío</label>
            <textarea id="direccion" name="direccion"><?php echo htmlspecialchars($form_data['direccion'] ?? ''); ?></textarea>
        </div>
        
        <div class="form-group">
            <label for="password">Contraseña (*)</label>
            <input type="password" id="password" name="password" required>
        </div>
        
        <div class="form-group">
            <label for="confirm_password">Confirmar Contraseña (*)</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>
        
        <button type="submit" class="btn btn-primary" style="width: 100%;">Registrarme</button>
        
    </form>
    
    <p style="text-align: center; margin-top: 20px;">
        ¿Ya tienes cuenta? <a href="<?php echo $base_path; ?>login.php">Ingresa aquí</a>
    </p>
</div>

<?php require_once './includes/footer.php'; ?>