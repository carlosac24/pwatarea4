<?php
require_once '../includes/config.php';
requireRole('administrador');

// Procesar acciones
if ($_POST) {
    if (!verifyCSRFToken($_POST['csrf_token'])) {
        header('Location: inventory.php?error=invalid_request');
        exit();
    }
    
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        if (isset($_POST['create_product'])) {
            $sku = cleanInput($_POST['sku']);
            $nombre = cleanInput($_POST['nombre']);
            $descripcion = cleanInput($_POST['descripcion']);
            $precio_compra = (float)$_POST['precio_compra'];
            $precio_venta = (float)$_POST['precio_venta'];
            $stock_inicial = (int)$_POST['stock_inicial'];
            $stock_minimo = (int)$_POST['stock_minimo'];
            $categoria = cleanInput($_POST['categoria']);
            
            // Verificar que el SKU no exista
            $stmt = $conn->prepare("SELECT id FROM productos WHERE sku = ?");
            $stmt->execute([$sku]);
            if ($stmt->fetch()) {
                header('Location: inventory.php?error=sku_exists');
                exit();
            }
            
            // Crear producto
            $stmt = $conn->prepare("INSERT INTO productos (sku, nombre, descripcion, precio_compra, precio_venta, stock_actual, stock_minimo, categoria) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$sku, $nombre, $descripcion, $precio_compra, $precio_venta, $stock_inicial, $stock_minimo, $categoria]);
            
            $productId = $conn->lastInsertId();
            
            // Registrar movimiento de stock inicial
            if ($stock_inicial > 0) {
                registerStockMovement($productId, 'entrada', $stock_inicial, 0, $stock_inicial, 'Stock inicial', $_SESSION['user_id']);
            }
            
            header('Location: inventory.php?success=product_created');
            exit();
        }
        
        if (isset($_POST['update_product'])) {
            $productId = (int)$_POST['product_id'];
            $nombre = cleanInput($_POST['nombre']);
            $descripcion = cleanInput($_POST['descripcion']);
            $precio_compra = (float)$_POST['precio_compra'];
            $precio_venta = (float)$_POST['precio_venta'];
            $stock_minimo = (int)$_POST['stock_minimo'];
            $categoria = cleanInput($_POST['categoria']);
            
            $stmt = $conn->prepare("UPDATE productos SET nombre = ?, descripcion = ?, precio_compra = ?, precio_venta = ?, stock_minimo = ?, categoria = ? WHERE id = ?");
            $stmt->execute([$nombre, $descripcion, $precio_compra, $precio_venta, $stock_minimo, $categoria, $productId]);
            
            header('Location: inventory.php?success=product_updated');
            exit();
        }
        
        if (isset($_POST['adjust_stock'])) {
            $productId = (int)$_POST['product_id'];
            $newStock = (int)$_POST['new_stock'];
            $reason = cleanInput($_POST['reason']);
            
            // Obtener stock actual
            $stmt = $conn->prepare("SELECT stock_actual FROM productos WHERE id = ?");
            $stmt->execute([$productId]);
            $currentStock = (int)$stmt->fetchColumn();
            
            // Actualizar stock
            $stmt = $conn->prepare("UPDATE productos SET stock_actual = ? WHERE id = ?");
            $stmt->execute([$newStock, $productId]);
            
            // Registrar movimiento
            $difference = $newStock - $currentStock;
            $movementType = $difference > 0 ? 'entrada' : 'salida';
            registerStockMovement($productId, 'ajuste', abs($difference), $currentStock, $newStock, $reason, $_SESSION['user_id']);
            
            header('Location: inventory.php?success=stock_adjusted');
            exit();
        }
        
    } catch (Exception $e) {
        error_log("Error en inventario: " . $e->getMessage());
        header('Location: inventory.php?error=database_error');
        exit();
    }
}

// Obtener productos
$db = new Database();
$conn = $db->getConnection();

$search = isset($_GET['search']) ? cleanInput($_GET['search']) : '';
$category = isset($_GET['category']) ? cleanInput($_GET['category']) : '';

$sql = "SELECT * FROM productos WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (nombre LIKE ? OR sku LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category) {
    $sql .= " AND categoria = ?";
    $params[] = $category;
}

$sql .= " ORDER BY nombre";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Obtener categorías
$stmt = $conn->prepare("SELECT DISTINCT categoria FROM productos WHERE categoria IS NOT NULL AND categoria != '' ORDER BY categoria");
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Inventario - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">
            <a href="../dashboard.php">← Dashboard</a>
            <h2>Gestión de Inventario</h2>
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
                    case 'product_created': echo 'Producto creado exitosamente'; break;
                    case 'product_updated': echo 'Producto actualizado exitosamente'; break;
                    case 'stock_adjusted': echo 'Stock ajustado exitosamente'; break;
                }
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <?php
                switch($_GET['error']) {
                    case 'database_error': echo 'Error de base de datos'; break;
                    case 'sku_exists': echo 'El SKU ya existe'; break;
                    case 'invalid_request': echo 'Solicitud inválida'; break;
                }
                ?>
            </div>
        <?php endif; ?>

        <!-- Filtros y nuevo producto -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="grid-2">
                    <!-- Filtros -->
                    <div>
                        <form method="GET" class="form-inline">
                            <input type="text" name="search" placeholder="Buscar por nombre o SKU..." value="<?php echo htmlspecialchars($search); ?>" class="form-control">
                            <select name="category" class="form-control">
                                <option value="">Todas las categorías</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $cat === $category ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-primary">Filtrar</button>
                            <a href="inventory.php" class="btn btn-outline">Limpiar</a>
                        </form>
                    </div>
                    
                    <!-- Botón nuevo producto -->
                    <div class="text-right">
                        <button onclick="openModal('newProductModal')" class="btn btn-success">Nuevo Producto</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lista de productos -->
        <div class="card">
            <div class="card-header">
                <h3>Productos en Inventario</h3>
            </div>
            <div class="card-body">
                <?php if (empty($products)): ?>
                    <p>No se encontraron productos.</p>
                <?php else: ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>SKU</th>
                                    <th>Nombre</th>
                                    <th>Categoría</th>
                                    <th>Precio Venta</th>
                                    <th>Stock</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($product['sku']); ?></td>
                                        <td><?php echo htmlspecialchars($product['nombre']); ?></td>
                                        <td><?php echo htmlspecialchars($product['categoria'] ?: 'Sin categoría'); ?></td>
                                        <td><?php echo formatCurrency($product['precio_venta']); ?></td>
                                        <td>
                                            <span class="<?php echo $product['stock_actual'] <= $product['stock_minimo'] ? 'text-warning' : ''; ?>">
                                                <?php echo $product['stock_actual']; ?>
                                            </span>
                                            <?php if ($product['stock_actual'] <= $product['stock_minimo']): ?>
                                                <small class="text-warning">(Stock bajo)</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $product['activo'] ? 'active' : 'inactive'; ?>">
                                                <?php echo $product['activo'] ? 'Activo' : 'Inactivo'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button onclick="editProduct(<?php echo htmlspecialchars(json_encode($product)); ?>)" class="btn btn-sm btn-primary">Editar</button>
                                            <button onclick="adjustStock(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['nombre']); ?>', <?php echo $product['stock_actual']; ?>)" class="btn btn-sm btn-warning">Ajustar Stock</button>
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

    <!-- Modal nuevo producto -->
    <div id="newProductModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Nuevo Producto</h3>
                <span class="close" onclick="closeModal('newProductModal')">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <div class="modal-body">
                    <div class="grid-2">
                        <div class="form-group">
                            <label for="sku">SKU *</label>
                            <input type="text" id="sku" name="sku" required>
                        </div>
                        <div class="form-group">
                            <label for="nombre">Nombre *</label>
                            <input type="text" id="nombre" name="nombre" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="descripcion">Descripción</label>
                        <textarea id="descripcion" name="descripcion" rows="3"></textarea>
                    </div>
                    
                    <div class="grid-2">
                        <div class="form-group">
                            <label for="precio_compra">Precio Compra</label>
                            <input type="number" id="precio_compra" name="precio_compra" step="0.01" min="0">
                        </div>
                        <div class="form-group">
                            <label for="precio_venta">Precio Venta *</label>
                            <input type="number" id="precio_venta" name="precio_venta" step="0.01" min="0" required>
                        </div>
                    </div>
                    
                    <div class="grid-2">
                        <div class="form-group">
                            <label for="stock_inicial">Stock Inicial</label>
                            <input type="number" id="stock_inicial" name="stock_inicial" min="0" value="0">
                        </div>
                        <div class="form-group">
                            <label for="stock_minimo">Stock Mínimo</label>
                            <input type="number" id="stock_minimo" name="stock_minimo" min="0" value="0">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="categoria">Categoría</label>
                        <input type="text" id="categoria" name="categoria" list="categories">
                        <datalist id="categories">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeModal('newProductModal')" class="btn btn-outline">Cancelar</button>
                    <button type="submit" name="create_product" class="btn btn-primary">Crear Producto</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal editar producto -->
    <div id="editProductModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Editar Producto</h3>
                <span class="close" onclick="closeModal('editProductModal')">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" id="edit_product_id" name="product_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_nombre">Nombre *</label>
                        <input type="text" id="edit_nombre" name="nombre" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_descripcion">Descripción</label>
                        <textarea id="edit_descripcion" name="descripcion" rows="3"></textarea>
                    </div>
                    
                    <div class="grid-2">
                        <div class="form-group">
                            <label for="edit_precio_compra">Precio Compra</label>
                            <input type="number" id="edit_precio_compra" name="precio_compra" step="0.01" min="0">
                        </div>
                        <div class="form-group">
                            <label for="edit_precio_venta">Precio Venta *</label>
                            <input type="number" id="edit_precio_venta" name="precio_venta" step="0.01" min="0" required>
                        </div>
                    </div>
                    
                    <div class="grid-2">
                        <div class="form-group">
                            <label for="edit_stock_minimo">Stock Mínimo</label>
                            <input type="number" id="edit_stock_minimo" name="stock_minimo" min="0">
                        </div>
                        <div class="form-group">
                            <label for="edit_categoria">Categoría</label>
                            <input type="text" id="edit_categoria" name="categoria" list="categories">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeModal('editProductModal')" class="btn btn-outline">Cancelar</button>
                    <button type="submit" name="update_product" class="btn btn-primary">Actualizar Producto</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal ajustar stock -->
    <div id="adjustStockModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Ajustar Stock</h3>
                <span class="close" onclick="closeModal('adjustStockModal')">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" id="adjust_product_id" name="product_id">
                <div class="modal-body">
                    <p><strong>Producto:</strong> <span id="adjust_product_name"></span></p>
                    <p><strong>Stock actual:</strong> <span id="adjust_current_stock"></span></p>
                    
                    <div class="form-group">
                        <label for="new_stock">Nuevo stock *</label>
                        <input type="number" id="new_stock" name="new_stock" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="reason">Motivo del ajuste *</label>
                        <select id="reason" name="reason" required>
                            <option value="">Seleccionar motivo...</option>
                            <option value="Inventario físico">Inventario físico</option>
                            <option value="Producto dañado">Producto dañado</option>
                            <option value="Producto vencido">Producto vencido</option>
                            <option value="Error de registro">Error de registro</option>
                            <option value="Devolución">Devolución</option>
                            <option value="Otro">Otro</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeModal('adjustStockModal')" class="btn btn-outline">Cancelar</button>
                    <button type="submit" name="adjust_stock" class="btn btn-warning">Ajustar Stock</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../js/inventory.js"></script>
</body>
</html>