<?php
// login.php (Contiene el formulario y la lógica de autenticación)

// 1. Inicia la sesión de PHP (¡DEBE IR AL PRINCIPIO!)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 2. Incluye configuración y define la ruta base
require_once './includes/db_config.php';
$base_path = '/MundoMoto_Sistema/'; 

// 3. Redireccionar si el usuario ya está logueado
if (isset($_SESSION['user_id'])) {
    header("Location: {$base_path}index.php");
    exit();
}

$error_message = '';
$old_cedula = '';

// 4. Lógica de procesamiento del formulario (Autenticación)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $cedula = $_POST['cedula'] ?? '';
    $password = $_POST['password'] ?? '';
    $old_cedula = $cedula; // Guarda el valor para rellenar si falla

    if (empty($cedula) || empty($password)) {
        $error_message = "Por favor, ingresa tu cédula y contraseña.";
    } else {
        try {
            // A. Buscar el usuario por cédula
            $sql = "SELECT id_usuario, nombre, contrasena_hash, rol FROM usuarios WHERE cedula_identidad = :cedula";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':cedula' => $cedula]);
            $user = $stmt->fetch();

            if ($user) {
                // B. Verificar la contraseña
                if (password_verify($password, $user['contrasena_hash'])) {
                    
                    // ¡Inicio de sesión exitoso!
                    
                    // C. Establecer variables de sesión
                    $_SESSION['user_id'] = $user['id_usuario'];
                    $_SESSION['user_name'] = $user['nombre'];
                    $_SESSION['user_rol'] = $user['rol'];
                    
                    // D. Redirigir al inicio y salir
                    header("Location: {$base_path}index.php");
                    exit();

                } else {
                    $error_message = "Cédula o contraseña incorrecta.";
                }
            } else {
                $error_message = "Cédula o contraseña incorrecta.";
            }

        } catch (\PDOException $e) {
            $error_message = "Error en la base de datos. Inténtalo de nuevo.";
            // Puedes loguear $e->getMessage() para debug
        }
    }
}

// 5. Incluir el header (debe ir después de la lógica de redirección)
require_once './includes/header.php'; 
?>

<div class="auth-container">
    <h2>Ingresa a Mundo Moto Store</h2>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>
    
    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
        
        <div class="form-group">
            <label for="cedula">Cédula de Identidad</label>
            <input type="text" id="cedula" name="cedula" 
                   value="<?php echo htmlspecialchars($old_cedula); ?>"
                   required>
        </div>
        
        <div class="form-group">
            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" required>
        </div>
        
        <button type="submit" class="btn btn-primary" style="width: 100%;">Ingresar</button>
        
    </form>
    
    <p style="text-align: center; margin-top: 20px;">
        ¿No tienes cuenta? <a href="<?php echo $base_path; ?>registro.php">Regístrate</a>
    </p>
</div>

<?php require_once './includes/footer.php'; ?>