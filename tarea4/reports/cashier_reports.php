<?php
require_once '../includes/config.php';

// Verificar que el usuario tenga permisos (cajero o administrador)
if (!hasRole('cajero') && !hasRole('administrador')) {
    header('Location: ../dashboard.php?error=no_permission');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Obtener parámetros de filtro
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d');
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$userId = hasRole('administrador') ? (isset($_GET['user_id']) ? (int)$_GET['user_id'] : null) : $_SESSION['user_id'];

// Obtener ventas
$sql = "
    SELECT v.*, c.nombre as cliente_nombre, c.identificacion as cliente_identificacion,
           u.nombre as cajero_nombre, u.apellido as cajero_apellido
    FROM ventas v 
    INNER JOIN clientes c ON v.cliente_id = c.id 
    INNER JOIN usuarios u ON v.usuario_id = u.id 
    WHERE DATE(v.fecha_venta) BETWEEN ? AND ?
";

$params = [$startDate, $endDate];

if ($userId) {
    $sql .= " AND v.usuario_id = ?";
    $params[] = $userId;
}

$sql .= " ORDER BY v.fecha_venta DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$sales = $stmt->fetchAll();

// Calcular totales
$totalSales = count($sales);
$totalAmount = array_sum(array_column($sales, 'total'));

// Obtener usuarios para filtro (solo si es admin)
$users = [];
if (hasRole('administrador')) {
    $stmt = $conn->prepare("SELECT id, nombre, apellido FROM usuarios WHERE rol_id = 2 AND activo = 1 ORDER BY nombre");
    $stmt->execute();
    $users = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">
            <a href="../dashboard.php">← Dashboard</a>
            <h2>Reportes de Ventas</h2>
        </div>
        <div class="nav-user">
            <span><?php echo $_SESSION['nombre_completo']; ?></span>
            <a href="../dashboard.php?logout=1" class="btn btn-outline">Cerrar Sesión</a>
        </div>
    </nav>

    <div class="container">
        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-header">
                <h3>Filtros de Reporte</h3>
            </div>
            <div class="card-body">
                <form method="GET" class="form-inline">
                    <div class="form-group">
                        <label for="start_date">Fecha Inicio:</label>
                        <input type="date" id="start_date" name="start_date" value="<?php echo $startDate; ?>" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="end_date">Fecha Fin:</label>
                        <input type="date" id="end_date" name="end_date" value="<?php echo $endDate; ?>" class="form-control">
                    </div>
                    
                    <?php if (hasRole('administrador')): ?>
                        <div class="form-group">
                            <label for="user_id">Cajero:</label>
                            <select id="user_id" name="user_id" class="form-control">
                                <option value="">Todos los cajeros</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>" <?php echo $userId == $user['id'] ? 'selected' : ''; ?>>
                                        <?php echo $user['nombre'] . ' ' . $user['apellido']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    
                    <button type="submit" class="btn btn-primary">Generar Reporte</button>
                </form>
            </div>
        </div>

        <!-- Resumen -->
        <div class="card mb-4">
            <div class="card-header">
                <h3>Resumen del Periodo</h3>
            </div>
            <div class="card-body">
                <div class="stats-grid">
                    <div class="stat-item">
                        <h4><?php echo $totalSales; ?></h4>
                        <p>Total de Ventas</p>
                    </div>
                    <div class="stat-item">
                        <h4><?php echo formatCurrency($totalAmount); ?></h4>
                        <p>Ingresos Totales</p>
                    </div>
                    <?php if ($totalSales > 0): ?>
                        <div class="stat-item">
                            <h4><?php echo formatCurrency($totalAmount / $totalSales); ?></h4>
                            <p>Venta Promedio</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Lista de ventas -->
        <div class="card">
            <div class="card-header">
                <h3>Detalle de Ventas</h3>
            </div>
            <div class="card-body">
                <?php if (empty($sales)): ?>
                    <p>No se encontraron ventas en el periodo seleccionado.</p>
                <?php else: ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Factura</th>
                                    <th>Fecha</th>
                                    <th>Cliente</th>
                                    <?php if (hasRole('administrador')): ?>
                                        <th>Cajero</th>
                                    <?php endif; ?>
                                    <th>Método Pago</th>
                                    <th>Total</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($sales as $sale): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($sale['numero_factura']); ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($sale['fecha_venta'])); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($sale['cliente_nombre']); ?>
                                            <br><small><?php echo $sale['cliente_identificacion']; ?></small>
                                        </td>
                                        <?php if (hasRole('administrador')): ?>
                                            <td><?php echo $sale['cajero_nombre'] . ' ' . $sale['cajero_apellido']; ?></td>
                                        <?php endif; ?>
                                        <td><?php echo ucfirst(str_replace('_', ' ', $sale['metodo_pago'])); ?></td>
                                        <td><?php echo formatCurrency($sale['total']); ?></td>
                                        <td>
                                            <a href="../modules/invoice.php?sale_id=<?php echo $sale['id']; ?>&type=ticket" target="_blank" class="btn btn-sm btn-outline">Ticket</a>
                                            <a href="../modules/invoice.php?sale_id=<?php echo $sale['id']; ?>&type=pdf" target="_blank" class="btn btn-sm btn-primary">PDF</a>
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
</body>
</html>