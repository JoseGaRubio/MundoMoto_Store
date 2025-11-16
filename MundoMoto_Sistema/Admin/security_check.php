<?php
// admin/security_check.php

// Iniciar sesión si aún no está iniciada
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$base_path = '/MundoMoto_Sistema/'; 

// 1. Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['user_id'])) {
    // Si no está logueado, redirigir a la página de login
    $_SESSION['flash_message'] = "Debes iniciar sesión para acceder a esta página.";
    header("Location: {$base_path}login.php");
    exit();
}

// 2. Verificar el rol del usuario
if ($_SESSION['user_rol'] !== 'admin') {
    // Si no es administrador, redirigir al index y mostrar un error
    $_SESSION['flash_message'] = "Acceso denegado. No tienes permisos de administrador.";
    // Redirigir a una página segura (ej. el index principal)
    header("Location: {$base_path}index.php");
    exit();
}

// Si llega hasta aquí, el usuario es un administrador y puede continuar.
?>