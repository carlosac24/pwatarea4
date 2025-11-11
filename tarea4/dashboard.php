<?php
require_once 'includes/config.php';

// Cerrar sesión
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php?success=logout');
    exit();
}

requireAuth();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">
            <h2>Papelería Carpio</h2>
        </div>
        <div class="nav-user">
            <span>Bienvenido, <?php echo $_SESSION['nombre_completo']; ?></span>
            <span class="role-badge role-<?php echo $_SESSION['role']; ?>"><?php echo ucfirst($_SESSION['role']); ?></span>
            <a href="?logout=1" class="btn btn-outline">Cerrar Sesión</a>
        </div>
    </nav>

    <div class="container">
        <div class="dashboard-grid">
            <?php if (hasRole('administrador')): ?>
                <!-- Panel de Administrador -->
                <div class="card">
                    <div class="card-header">
                        <h3>Gestión de Usuarios</h3>
                    </div>
                    <div class="card-body">
                        <p>Administrar cuentas de empleados y permisos</p>
                        <a href="modules/users.php" class="btn btn-primary">Gestionar Usuarios</a>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3>Inventario de Productos</h3>
                    </div>
                    <div class="card-body">
                        <p>Administrar productos, precios y stock</p>
                        <a href="modules/inventory.php" class="btn btn-primary">Gestionar Inventario</a>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3>Reportes Avanzados</h3>
                    </div>
                    <div class="card-body">
                        <p>Reportes detallados de ventas y empleados</p>
                        <a href="reports/admin_reports.php" class="btn btn-primary">Ver Reportes</a>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3>Configuración</h3>
                    </div>
                    <div class="card-body">
                        <p>Configurar parámetros del sistema</p>
                        <a href="modules/settings.php" class="btn btn-primary">Configurar</a>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (hasRole('cajero') || hasRole('administrador')): ?>
                <!-- Panel de Cajero -->
                <div class="card card-highlight">
                    <div class="card-header">
                        <h3>Punto de Venta (POS)</h3>
                    </div>
                    <div class="card-body">
                        <p>Procesar ventas y generar facturas</p>
                        <a href="modules/pos.php" class="btn btn-success btn-large">Abrir POS</a>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3>Gestión de Clientes</h3>
                    </div>
                    <div class="card-body">
                        <p>Registrar y buscar clientes</p>
                        <a href="modules/clients.php" class="btn btn-primary">Gestionar Clientes</a>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3>Mis Reportes</h3>
                    </div>
                    <div class="card-body">
                        <p>Reportes de mis ventas y cuadre de caja</p>
                        <a href="reports/cashier_reports.php" class="btn btn-primary">Ver Reportes</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Resumen del día -->
        <div class="card mt-4">
            <div class="card-header">
                <h3>Resumen del Día - <?php echo date('d/m/Y'); ?></h3>
            </div>
            <div class="card-body">
                <?php
                try {
                    $db = new Database();
                    $conn = $db->getConnection();
                    
                    // Ventas del día
                    $today = date('Y-m-d');
                    
                    if (hasRole('administrador')) {
                        // Administrador ve todas las ventas
                        $stmt = $conn->prepare("SELECT COUNT(*) as total_ventas, COALESCE(SUM(total), 0) as total_ingresos FROM ventas WHERE DATE(fecha_venta) = ? AND estado = 'completada'");
                        $stmt->execute([$today]);
                    } else {
                        // Cajero ve solo sus ventas
                        $stmt = $conn->prepare("SELECT COUNT(*) as total_ventas, COALESCE(SUM(total), 0) as total_ingresos FROM ventas WHERE DATE(fecha_venta) = ? AND usuario_id = ? AND estado = 'completada'");
                        $stmt->execute([$today, $_SESSION['user_id']]);
                    }
                    
                    $stats = $stmt->fetch();
                    ?>
                    <div class="stats-grid">
                        <div class="stat-item">
                            <h4><?php echo $stats['total_ventas']; ?></h4>
                            <p>Ventas realizadas</p>
                        </div>
                        <div class="stat-item">
                            <h4><?php echo formatCurrency($stats['total_ingresos']); ?></h4>
                            <p>Ingresos del día</p>
                        </div>
                        <?php if (hasRole('administrador')): ?>
                            <?php
                            // Productos con stock bajo
                            $stmt = $conn->prepare("SELECT COUNT(*) as productos_stock_bajo FROM productos WHERE stock_actual <= stock_minimo AND activo = 1");
                            $stmt->execute();
                            $stockBajo = $stmt->fetchColumn();
                            ?>
                            <div class="stat-item">
                                <h4 class="<?php echo $stockBajo > 0 ? 'text-warning' : ''; ?>"><?php echo $stockBajo; ?></h4>
                                <p>Productos con stock bajo</p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php
                } catch (Exception $e) {
                    echo '<p class="text-error">Error al cargar estadísticas</p>';
                }
                ?>
            </div>
        </div>
    </div>

    <script src="js/dashboard.js"></script>
</body>
</html>