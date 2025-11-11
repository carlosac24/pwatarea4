<?php
require_once 'includes/config.php';

// Si ya está logueado, redirigir al dashboard
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

// Procesar login
if ($_POST && isset($_POST['login'])) {
    // Verificar token CSRF
    if (!verifyCSRFToken($_POST['csrf_token'])) {
        header('Location: login.php?error=invalid_request');
        exit();
    }
    
    $username = cleanInput($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        header('Location: login.php?error=invalid_credentials');
        exit();
    }
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Buscar usuario
        $stmt = $conn->prepare("
            SELECT u.id, u.username, u.password, u.nombre, u.apellido, u.activo, r.nombre as role 
            FROM usuarios u 
            INNER JOIN roles r ON u.rol_id = r.id 
            WHERE u.username = ? AND u.activo = 1
        ");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Login exitoso
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nombre_completo'] = $user['nombre'] . ' ' . $user['apellido'];
            $_SESSION['role'] = $user['role'];
            
            header('Location: dashboard.php');
            exit();
        } else {
            header('Location: login.php?error=invalid_credentials');
            exit();
        }
    } catch (Exception $e) {
        error_log("Error en login: " . $e->getMessage());
        header('Location: login.php?error=system_error');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-body">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1>Papelería Carpio</h1>
                <p>Sistema de Punto de Venta</p>
            </div>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-error">
                    <?php
                    switch($_GET['error']) {
                        case 'invalid_credentials':
                            echo 'Usuario o contraseña incorrectos';
                            break;
                        case 'session_expired':
                            echo 'Su sesión ha expirado. Por favor, inicie sesión nuevamente';
                            break;
                        case 'no_permission':
                            echo 'No tiene permisos para acceder a esa sección';
                            break;
                        default:
                            echo 'Error desconocido';
                    }
                    ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['success']) && $_GET['success'] === 'logout'): ?>
                <div class="alert alert-success">
                    Sesión cerrada correctamente
                </div>
            <?php endif; ?>
            
            <form method="POST" class="login-form">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="form-group">
                    <label for="username">Usuario:</label>
                    <input type="text" id="username" name="username" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" name="login" class="btn btn-primary btn-full">Iniciar Sesión</button>
            </form>
            
            <div class="login-footer">
                <small>&copy; 2024 Papelería Carpio. Todos los derechos reservados.</small>
            </div>
        </div>
    </div>
</body>
</html>