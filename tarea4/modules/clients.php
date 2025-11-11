<?php
require_once '../includes/config.php';

// Verificar que el usuario tenga permisos (cajero o administrador)
if (!hasRole('cajero') && !hasRole('administrador')) {
    header('Location: ../dashboard.php?error=no_permission');
    exit();
}

// Procesar acciones
if ($_POST) {
    if (!verifyCSRFToken($_POST['csrf_token'])) {
        echo json_encode(['success' => false, 'message' => 'Token inválido']);
        exit();
    }
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        if (isset($_POST['create_client'])) {
            // Validar campos obligatorios
            if (empty($_POST['tipo_identificacion']) || empty($_POST['identificacion']) || 
                empty($_POST['nombre']) || empty($_POST['email'])) {
                echo json_encode(['success' => false, 'message' => 'Todos los campos marcados con * son obligatorios']);
                exit();
            }
            
            $tipo = cleanInput($_POST['tipo_identificacion']);
            $identificacion = cleanInput($_POST['identificacion']);
            $nombre = cleanInput($_POST['nombre']);
            $email = cleanInput($_POST['email']);
            $telefono = isset($_POST['telefono']) ? cleanInput($_POST['telefono']) : '';
            $direccion = isset($_POST['direccion']) ? cleanInput($_POST['direccion']) : '';
            
            // Validar email
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'message' => 'El email no tiene un formato válido']);
                exit();
            }
            
            // Verificar que la identificación no exista
            $stmt = $conn->prepare("SELECT id FROM clientes WHERE identificacion = ?");
            $stmt->execute([$identificacion]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'La identificación ya está registrada']);
                exit();
            }
            
            // Verificar que el email no exista
            $stmt = $conn->prepare("SELECT id FROM clientes WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'El email ya está registrado']);
                exit();
            }
            
            $stmt = $conn->prepare("INSERT INTO clientes (tipo_identificacion, identificacion, nombre, email, telefono, direccion) VALUES (?, ?, ?, ?, ?, ?)");
            $result = $stmt->execute([$tipo, $identificacion, $nombre, $email, $telefono, $direccion]);
            
            if (!$result) {
                echo json_encode(['success' => false, 'message' => 'Error al insertar en la base de datos']);
                exit();
            }
            
            $clientId = $conn->lastInsertId();
            
            // Obtener el cliente creado
            $stmt = $conn->prepare("SELECT * FROM clientes WHERE id = ?");
            $stmt->execute([$clientId]);
            $client = $stmt->fetch();
            
            echo json_encode(['success' => true, 'client' => $client, 'message' => 'Cliente creado exitosamente']);
            exit();
        }
        
    } catch (PDOException $e) {
        error_log("Error PDO en clientes: " . $e->getMessage());
        // Verificar si es error de clave duplicada
        if ($e->getCode() == 23000) {
            if (strpos($e->getMessage(), 'identificacion') !== false) {
                echo json_encode(['success' => false, 'message' => 'La identificación ya está registrada']);
            } elseif (strpos($e->getMessage(), 'email') !== false) {
                echo json_encode(['success' => false, 'message' => 'El email ya está registrado']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Registro duplicado']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()]);
        }
        exit();
    } catch (Exception $e) {
        error_log("Error general en clientes: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error interno del servidor: ' . $e->getMessage()]);
        exit();
    }
}

// Obtener clientes para búsqueda AJAX
if (isset($_GET['search'])) {
    $search = cleanInput($_GET['search']);
    
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->prepare("
        SELECT * FROM clientes 
        WHERE identificacion LIKE ? OR nombre LIKE ? 
        AND activo = 1 
        ORDER BY nombre 
        LIMIT 10
    ");
    $stmt->execute(["%$search%", "%$search%"]);
    $clients = $stmt->fetchAll();
    
    header('Content-Type: application/json');
    echo json_encode($clients);
    exit();
}

// Obtener todos los clientes
$db = new Database();
$conn = $db->getConnection();

$search = isset($_GET['filter_search']) ? cleanInput($_GET['filter_search']) : '';
$sql = "SELECT * FROM clientes WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (nombre LIKE ? OR identificacion LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY nombre";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$clients = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Clientes - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">
            <a href="../dashboard.php">← Dashboard</a>
            <h2>Gestión de Clientes</h2>
        </div>
        <div class="nav-user">
            <span><?php echo $_SESSION['nombre_completo']; ?></span>
            <a href="../dashboard.php?logout=1" class="btn btn-outline">Cerrar Sesión</a>
        </div>
    </nav>

    <div class="container">
        <div id="alerts"></div>

        <!-- Filtros y nuevo cliente -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="grid-2">
                    <!-- Filtros -->
                    <div>
                        <form method="GET" class="form-inline">
                            <input type="text" name="filter_search" placeholder="Buscar por nombre o identificación..." value="<?php echo htmlspecialchars($search); ?>" class="form-control">
                            <button type="submit" class="btn btn-primary">Filtrar</button>
                            <a href="clients.php" class="btn btn-outline">Limpiar</a>
                        </form>
                    </div>
                    
                    <!-- Botón nuevo cliente -->
                    <div class="text-right">
                        <button onclick="openModal('newClientModal')" class="btn btn-success">Nuevo Cliente</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lista de clientes -->
        <div class="card">
            <div class="card-header">
                <h3>Clientes Registrados</h3>
            </div>
            <div class="card-body">
                <?php if (empty($clients)): ?>
                    <p>No se encontraron clientes.</p>
                <?php else: ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Tipo ID</th>
                                    <th>Identificación</th>
                                    <th>Nombre</th>
                                    <th>Email</th>
                                    <th>Teléfono</th>
                                    <th>Estado</th>
                                    <th>Fecha Registro</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($clients as $client): ?>
                                    <tr>
                                        <td>
                                            <span class="badge badge-<?php echo $client['tipo_identificacion'] === 'ruc' ? 'primary' : 'secondary'; ?>">
                                                <?php echo strtoupper($client['tipo_identificacion']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($client['identificacion']); ?></td>
                                        <td><?php echo htmlspecialchars($client['nombre']); ?></td>
                                        <td><?php echo htmlspecialchars($client['email'] ?: 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($client['telefono'] ?: 'N/A'); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $client['activo'] ? 'active' : 'inactive'; ?>">
                                                <?php echo $client['activo'] ? 'Activo' : 'Inactivo'; ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($client['fecha_creacion'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal nuevo cliente -->
    <div id="newClientModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Nuevo Cliente</h3>
                <span class="close" onclick="closeModal('newClientModal')">&times;</span>
            </div>
            <form id="newClientForm">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="tipo_identificacion">Tipo de Identificación *</label>
                        <select id="tipo_identificacion" name="tipo_identificacion" required>
                            <option value="cedula">Cédula</option>
                            <option value="ruc">RUC</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="identificacion">Identificación *</label>
                        <input type="text" id="identificacion" name="identificacion" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="nombre">Nombre Completo / Razón Social *</label>
                        <input type="text" id="nombre" name="nombre" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required>
                        <small class="form-help">Se usará para enviar las facturas por correo</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="telefono">Teléfono</label>
                        <input type="text" id="telefono" name="telefono">
                    </div>
                    
                    <div class="form-group">
                        <label for="direccion">Dirección</label>
                        <textarea id="direccion" name="direccion" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeModal('newClientModal')" class="btn btn-outline">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Crear Cliente</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../js/clients.js"></script>
</body>
</html>