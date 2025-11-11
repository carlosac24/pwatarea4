<?php
// Generar hash correcto para la contraseña admin123
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "Contraseña: $password<br>";
echo "Hash generado: $hash<br>";

// Conectar a la base de datos y actualizar
try {
    $conn = new PDO("mysql:host=localhost;dbname=papeleria_carpio;charset=utf8mb4", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Actualizar la contraseña del admin
    $stmt = $conn->prepare("UPDATE usuarios SET password = ? WHERE username = 'admin'");
    $result = $stmt->execute([$hash]);
    
    if ($result) {
        echo "<br><strong style='color: green;'>✅ Contraseña actualizada exitosamente en la base de datos</strong><br>";
    } else {
        echo "<br><strong style='color: red;'>❌ Error actualizando la contraseña</strong><br>";
    }
    
    // Verificar que el usuario existe
    $stmt = $conn->prepare("SELECT username, nombre, apellido FROM usuarios WHERE username = 'admin'");
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo "<br><strong>Usuario encontrado:</strong><br>";
        echo "Username: " . $user['username'] . "<br>";
        echo "Nombre: " . $user['nombre'] . " " . $user['apellido'] . "<br>";
    } else {
        echo "<br><strong style='color: red;'>❌ Usuario admin no encontrado en la base de datos</strong><br>";
    }
    
} catch (Exception $e) {
    echo "<br><strong style='color: red;'>Error de conexión: " . $e->getMessage() . "</strong><br>";
}
?>

<hr>
<h3>Instrucciones:</h3>
<ol>
    <li>Si ves "✅ Contraseña actualizada exitosamente", ahora puedes usar:</li>
    <ul>
        <li><strong>Usuario:</strong> admin</li>
        <li><strong>Contraseña:</strong> admin123</li>
    </ul>
    <li>Ve a <a href="login.php">login.php</a> e inicia sesión</li>
    <li>Si el problema persiste, verifica que XAMPP esté ejecutando MySQL correctamente</li>
</ol>