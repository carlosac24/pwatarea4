<?php
require_once '../includes/config.php';
requireRole('administrador');

// Procesar acciones
if ($_POST) {
    if (!verifyCSRFToken($_POST['csrf_token'])) {
        header('Location: users.php?error=invalid_request');
        exit();
    }
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        if (isset($_POST['create_user'])) {
            $username = cleanInput($_POST['username']);
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $nombre = cleanInput($_POST['nombre']);
            $apellido = cleanInput($_POST['apellido']);
            $email = cleanInput($_POST['email']);
            $telefono = cleanInput($_POST['telefono']);
            
            $stmt = $conn->prepare("INSERT INTO usuarios (username, password, nombre, apellido, email, telefono, rol_id) VALUES (?, ?, ?, ?, ?, ?, 2)");
            $stmt->execute([$username, $password, $nombre, $apellido, $email, $telefono]);
            
            header('Location: users.php?success=user_created');
            exit();
        }
        
        if (isset($_POST['toggle_user'])) {
            $userId = (int)$_POST['user_id'];
            $newStatus = (int)$_POST['new_status'];
            
            $stmt = $conn->prepare("UPDATE usuarios SET activo = ? WHERE id = ? AND rol_id = 2");
            $stmt->execute([$newStatus, $userId]);
            
            header('Location: users.php?success=user_updated');
            exit();
        }
        
    } catch (Exception $e) {
        error_log("Error en gestión de usuarios: " . $e->getMessage());
        header('Location: users.php?error=database_error');
        exit();
    }
}

// Obtener lista de usuarios
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->prepare("
    SELECT u.*, r.nombre as role_name 
    FROM usuarios u 
    INNER JOIN roles r ON u.rol_id = r.id 
    WHERE u.rol_id = 2 
    ORDER BY u.nombre, u.apellido
");
$stmt->execute();
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">
            <a href="../dashboard.php">← Dashboard</a>
            <h2>Gestión de Usuarios</h2>
        </div>
        <div class="nav-user">
            <span><?php echo $_SESSION['nombre_completo']; ?></span>
            <a href="../dashboard.php?logout=1" class="btn btn-outline">Cerrar Sesión</a>
        </div>
    </nav>

    <div class="container">
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <?php
                switch($_GET['success']) {
                    case 'user_created': echo 'Usuario creado exitosamente'; break;
                    case 'user_updated': echo 'Usuario actualizado exitosamente'; break;
                }
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <?php
                switch($_GET['error']) {
                    case 'database_error': echo 'Error de base de datos'; break;
                    case 'invalid_request': echo 'Solicitud inválida'; break;
                }
                ?>
            </div>
        <?php endif; ?>

        <div class="grid-2">
            <!-- Formulario de nuevo usuario -->
            <div class="card">
                <div class="card-header">
                    <h3>Crear Nuevo Usuario (Cajero)</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="form-group">
                            <label for="username">Nombre de usuario *</label>
                            <input type="text" id="username" name="username" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="password">Contraseña *</label>
                            <input type="password" id="password" name="password" required minlength="6">
                        </div>
                        
                        <div class="form-group">
                            <label for="nombre">Nombre *</label>
                            <input type="text" id="nombre" name="nombre" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="apellido">Apellido *</label>
                            <input type="text" id="apellido" name="apellido" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email">
                        </div>
                        
                        <div class="form-group">
                            <label for="telefono">Teléfono</label>
                            <input type="text" id="telefono" name="telefono">
                        </div>
                        
                        <button type="submit" name="create_user" class="btn btn-primary">Crear Usuario</button>
                    </form>
                </div>
            </div>

            <!-- Lista de usuarios -->
            <div class="card">
                <div class="card-header">
                    <h3>Usuarios Existentes</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($users)): ?>
                        <p>No hay usuarios registrados.</p>
                    <?php else: ?>
                        <div class="table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Usuario</th>
                                        <th>Nombre</th>
                                        <th>Email</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                                            <td><?php echo htmlspecialchars($user['nombre'] . ' ' . $user['apellido']); ?></td>
                                            <td><?php echo htmlspecialchars($user['email'] ?: 'N/A'); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $user['activo'] ? 'active' : 'inactive'; ?>">
                                                    <?php echo $user['activo'] ? 'Activo' : 'Inactivo'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <input type="hidden" name="new_status" value="<?php echo $user['activo'] ? 0 : 1; ?>">
                                                    <button type="submit" name="toggle_user" class="btn btn-sm <?php echo $user['activo'] ? 'btn-warning' : 'btn-success'; ?>">
                                                        <?php echo $user['activo'] ? 'Desactivar' : 'Activar'; ?>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/users.js"></script>
</body>
</html>