<?php
/**
 * db_config.php
 * Archivo de configuración para la conexión a la base de datos (PDO).
 */

// 1. Configuración de la base de datos
define('DB_HOST', 'localhost');  // Generalmente 'localhost'
define('DB_NAME', 'mundomotodb'); // Nombre de la base de datos que creaste
define('DB_USER', 'root'); // Tu usuario de MySQL (p.ej., 'root' en XAMPP/WAMP)
define('DB_PASS', ''); // Tu contraseña de MySQL (p.ej., vacía en XAMPP/WAMP)

try {
    // 2. Crear una nueva instancia de PDO (PHP Data Objects)
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";port=3307;charset=utf8mb4";
    
    // Opciones para PDO (manejo de errores, modo fetch por defecto)
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lanza excepciones en errores
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Devuelve arrays asociativos
        PDO::ATTR_EMULATE_PREPARES   => false,                  // Deshabilita emulación para mayor seguridad
    ];
    
    // Establecer la conexión
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
} catch (\PDOException $e) {
    // 3. En caso de error, muestra un mensaje amigable y registra el error
    // En producción, solo mostrarías un mensaje genérico.
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
    // Puedes usar la siguiente línea para depuración:
    // echo "Error de conexión: " . $e->getMessage(); 
}

// Ahora, la variable $pdo contiene el objeto de conexión
// y puede ser incluida en cualquier archivo que necesite acceder a la DB.

?>