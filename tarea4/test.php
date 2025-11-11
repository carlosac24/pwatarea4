<?php
// Archivo de prueba para verificar que PHP funciona
echo "PHP está funcionando correctamente<br>";
echo "Fecha y hora: " . date('Y-m-d H:i:s') . "<br>";

// Verificar si se puede incluir el archivo de configuración
try {
    require_once 'includes/config.php';
    echo "Archivo config.php cargado correctamente<br>";
    echo "APP_NAME: " . APP_NAME . "<br>";
    echo "Base de datos configurada: " . DB_NAME . "<br>";
} catch (Exception $e) {
    echo "Error cargando config.php: " . $e->getMessage() . "<br>";
}

// Verificar conexión a la base de datos
try {
    $db = new Database();
    $conn = $db->getConnection();
    echo "Conexión a la base de datos exitosa<br>";
    
    // Verificar que existan las tablas
    $stmt = $conn->prepare("SHOW TABLES");
    $stmt->execute();
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Tablas encontradas: " . implode(', ', $tables) . "<br>";
    
} catch (Exception $e) {
    echo "Error de base de datos: " . $e->getMessage() . "<br>";
}

phpinfo();
?>