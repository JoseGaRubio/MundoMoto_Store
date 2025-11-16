<?php
// logout.php

// 1. Inicia la sesión
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 2. Destruye todas las variables de sesión
$_SESSION = array();

// 3. Si se desea destruir la cookie de sesión, también se debe borrar la cookie.
// Nota: Esto destruirá la sesión, y no sólo los datos de la sesión.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 4. Finalmente, destruye la sesión
session_destroy();

// 5. Redirigir al inicio o a la página de login
$base_path = '/MundoMoto_Sistema/'; // Ajusta si es necesario
header("Location: {$base_path}index.php");
exit();
?>