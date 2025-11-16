<?php
// admin/user_logic.php

// **Paso Crítico:** Incluir el chequeo de seguridad
require_once 'security_check.php';
require_once '../includes/db_config.php';

$base_path_admin = 'user_list.php'; // Redirección por defecto

// Verificar qué acción se está solicitando (CREATE, EDIT o DELETE)
$action = $_REQUEST['action'] ?? '';
$id_usuario = (int)($_REQUEST['id_usuario'] ?? $_REQUEST['id'] ?? 0);
$success_message = '';
$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && ($action == 'create' || $action == 'edit')) {
    
    // Obtener y sanear datos POST
    $nombre = trim($_POST['nombre'] ?? '');
    $cedula = trim($_POST['cedula_identidad'] ?? '');
    $rol = $_POST['rol'] ?? 'cliente';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $telefono = trim($_POST['telefono'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');

    // 1. VALIDACIÓN DE DATOS
    if (empty($nombre) || empty($cedula) || empty($rol) || empty($email)) {
        $error_message = "El Nombre, Cédula, Rol y Email son obligatorios.";
    } elseif (!empty($password) && $password !== $confirm_password) {
        $error_message = "Las contraseñas no coinciden.";
    } elseif (!empty($password) && strlen($password) < 6) {
        $error_message = "La contraseña debe tener al menos 6 caracteres.";
    }

    if (empty($error_message)) {
        try {
            $pdo->beginTransaction();

            // 2. LÓGICA DE CREACIÓN (CREATE)
            if ($action == 'create') {
                // Verificar que la cédula sea única
                $sql_check = "SELECT COUNT(*) FROM usuarios WHERE cedula_identidad = :cedula";
                $stmt_check = $pdo->prepare($sql_check);
                $stmt_check->execute([':cedula' => $cedula]);
                
                if ($stmt_check->fetchColumn() > 0) {
                    $error_message = "La cédula de identidad ya está registrada.";
                    $pdo->rollBack();
                } elseif (empty($password)) {
                    $error_message = "La contraseña es obligatoria para nuevos usuarios.";
                    $pdo->rollBack();
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    $sql_user = "INSERT INTO usuarios (nombre, cedula_identidad, contrasena_hash, rol) 
                                 VALUES (:nombre, :cedula, :password_hash, :rol)";
                    $stmt_user = $pdo->prepare($sql_user);
                    $stmt_user->execute([
                        ':nombre' => $nombre,
                        ':cedula' => $cedula,
                        ':password_hash' => $hashed_password,
                        ':rol' => $rol
                    ]);
                    $id_usuario = $pdo->lastInsertId(); // Obtener el ID para la tabla clientes
                    $success_message = "Usuario creado exitosamente.";
                }
            } 
            
            // 3. LÓGICA DE EDICIÓN (UPDATE)
            elseif ($action == 'edit') {
                $password_update = '';
                
                if (!empty($password)) {
                    $password_update = "contrasena_hash = :password_hash,";
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                }

                $sql_user = "UPDATE usuarios SET nombre = :nombre, {$password_update} rol = :rol 
                             WHERE id_usuario = :id_usuario";
                
                $stmt_user = $pdo->prepare($sql_user);
                $params = [
                    ':nombre' => $nombre,
                    ':rol' => $rol,
                    ':id_usuario' => $id_usuario
                ];
                
                if (!empty($password)) {
                    $params[':password_hash'] = $hashed_password;
                }
                
                $stmt_user->execute($params);
                $success_message = "Usuario actualizado exitosamente.";
            }

            // 4. MANTENIMIENTO DE DATOS DE CLIENTE (Si el rol es 'cliente' o lo fue)
            
            // Verificar si la entrada en 'clientes' ya existe para este id_usuario
            $sql_check_client = "SELECT COUNT(*) FROM clientes WHERE id_usuario = :id";
            $stmt_check_client = $pdo->prepare($sql_check_client);
            $stmt_check_client->execute([':id' => $id_usuario]);
            $client_exists = $stmt_check_client->fetchColumn() > 0;

            if ($client_exists) {
                // Actualizar datos de contacto existentes
                $sql_client = "UPDATE clientes SET nombre = :nombre, telefono = :telefono, direccion = :direccion, email = :email WHERE id_usuario = :id_usuario";
                $stmt_client = $pdo->prepare($sql_client);
                $stmt_client->execute([
                    ':nombre' => $nombre, ':telefono' => $telefono, ':direccion' => $direccion, ':email' => $email, ':id_usuario' => $id_usuario
                ]);
            } elseif ($rol == 'cliente' && $action == 'create') {
                // Solo insertar en clientes si se acaba de crear y es cliente
                $sql_client = "INSERT INTO clientes (id_usuario, nombre, telefono, direccion, email) 
                               VALUES (:id_usuario, :nombre, :telefono, :direccion, :email)";
                $stmt_client = $pdo->prepare($sql_client);
                $stmt_client->execute([
                    ':id_usuario' => $id_usuario, ':nombre' => $nombre, ':telefono' => $telefono, ':direccion' => $direccion, ':email' => $email
                ]);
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

// 5. LÓGICA DE ELIMINACIÓN (DELETE)
elseif ($action == 'delete' && $id_usuario > 0) {
    if ($id_usuario == $_SESSION['user_id']) {
        $error_message = "¡No puedes eliminar tu propia cuenta de administrador!";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Eliminar entradas relacionadas primero (Clientes)
            $sql_client = "DELETE FROM clientes WHERE id_usuario = :id";
            $pdo->prepare($sql_client)->execute([':id' => $id_usuario]);

            // Eliminar el usuario de la tabla principal
            $sql_user = "DELETE FROM usuarios WHERE id_usuario = :id";
            $pdo->prepare($sql_user)->execute([':id' => $id_usuario]);
            
            $pdo->commit();
            $success_message = "Usuario y datos asociados eliminados correctamente.";
            
        } catch (\PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error_message = "Error al intentar eliminar el usuario: " . $e->getMessage();
        }
    }
} else {
    // Si no es un POST válido ni una acción DELETE
    $error_message = "Solicitud inválida.";
}

// 6. REDIRECCIÓN FINAL
if (!empty($success_message)) {
    $_SESSION['flash_message'] = $success_message;
} elseif (!empty($error_message)) {
    $_SESSION['flash_message_error'] = $error_message;
}

// Redirigir al listado
header("Location: {$base_path_admin}");
exit();
