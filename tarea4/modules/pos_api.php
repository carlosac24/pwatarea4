<?php
require_once '../includes/config.php';

// Verificar que el usuario esté logueado
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesión no válida', 'redirect' => 'login']);
    exit();
}

// Verificar que el usuario tenga permisos
if (!hasRole('cajero') && !hasRole('administrador')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Sin permisos para acceder al POS']);
    exit();
}

header('Content-Type: application/json');

$db = new Database();
$conn = $db->getConnection();

// Verificar que se recibió una acción
if (!isset($_GET['action'])) {
    echo json_encode(['success' => false, 'message' => 'No se especificó una acción']);
    exit();
}

// Obtener productos para el POS
if ($_GET['action'] === 'get_products') {
    try {
        $search = isset($_GET['search']) ? cleanInput($_GET['search']) : '';
        $category = isset($_GET['category']) ? cleanInput($_GET['category']) : '';
        
        $sql = "SELECT id, sku, nombre, precio_venta, stock_actual as stock, categoria FROM productos WHERE activo = 1";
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
        
        echo json_encode(['success' => true, 'products' => $products]);
        exit();
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit();
    }
}

// Obtener categorías
if ($_GET['action'] === 'get_categories') {
    $stmt = $conn->prepare("SELECT DISTINCT categoria FROM productos WHERE categoria IS NOT NULL AND categoria != '' AND activo = 1 ORDER BY categoria");
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo json_encode($categories);
    exit();
}

// Buscar cliente
if ($_GET['action'] === 'search_client') {
    try {
        $term = cleanInput($_GET['term']);
        
        $stmt = $conn->prepare("SELECT * FROM clientes WHERE (identificacion LIKE ? OR nombre LIKE ?) AND activo = 1 LIMIT 10");
        $searchTerm = "%$term%";
        $stmt->execute([$searchTerm, $searchTerm]);
        $clients = $stmt->fetchAll();
        
        if ($clients) {
            echo json_encode(['success' => true, 'clients' => $clients]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No se encontraron clientes']);
        }
        exit();
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit();
    }
}

// Crear nuevo cliente desde POS
if ($_POST && $_POST['action'] === 'create_client') {
    if (!verifyCSRFToken($_POST['csrf_token'])) {
        echo json_encode(['success' => false, 'message' => 'Token inválido']);
        exit();
    }
    
    try {
        $tipo = cleanInput($_POST['tipo_identificacion']);
        $identificacion = cleanInput($_POST['identificacion']);
        $nombre = cleanInput($_POST['nombre']);
        $email = cleanInput($_POST['email']);
        $telefono = cleanInput($_POST['telefono']) ?: null;
        $direccion = cleanInput($_POST['direccion']) ?: null;
        
        // Verificar que la identificación no exista
        $stmt = $conn->prepare("SELECT id FROM clientes WHERE identificacion = ?");
        $stmt->execute([$identificacion]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'La identificación ya está registrada']);
            exit();
        }
        
        $stmt = $conn->prepare("INSERT INTO clientes (tipo_identificacion, identificacion, nombre, email, telefono, direccion) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$tipo, $identificacion, $nombre, $email, $telefono, $direccion]);
        
        $clientId = $conn->lastInsertId();
        
        // Obtener el cliente creado
        $stmt = $conn->prepare("SELECT * FROM clientes WHERE id = ?");
        $stmt->execute([$clientId]);
        $client = $stmt->fetch();
        
        echo json_encode(['success' => true, 'client' => $client]);
        
    } catch (Exception $e) {
        error_log("Error creando cliente: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error de base de datos']);
    }
    exit();
}

// Procesar venta
if ($_POST && $_POST['action'] === 'process_sale') {
    if (!verifyCSRFToken($_POST['csrf_token'])) {
        echo json_encode(['success' => false, 'message' => 'Token inválido']);
        exit();
    }
    
    try {
        $conn->beginTransaction();
        
        // Obtener datos de la venta
        $clientId = (int)$_POST['client_id'];
        $items = json_decode($_POST['items'], true);
        $subtotal = (float)$_POST['subtotal'];
        $iva = (float)$_POST['iva'];
        $total = (float)$_POST['total'];
        $paymentMethod = cleanInput($_POST['payment_method']);
        $amountPaid = (float)$_POST['amount_paid'];
        $change = (float)$_POST['change'];
        
        // Generar número de factura
        $invoiceNumber = generateInvoiceNumber();
        
        // Crear la venta
        $stmt = $conn->prepare("
            INSERT INTO ventas (numero_factura, cliente_id, usuario_id, subtotal, iva, total, metodo_pago, monto_pagado, cambio) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$invoiceNumber, $clientId, $_SESSION['user_id'], $subtotal, $iva, $total, $paymentMethod, $amountPaid, $change]);
        
        $saleId = $conn->lastInsertId();
        
        // Procesar items del carrito
        foreach ($items as $item) {
            $productId = (int)$item['id'];
            $quantity = (int)$item['quantity'];
            $unitPrice = (float)$item['price'];
            $itemSubtotal = $quantity * $unitPrice;
            
            // Verificar stock disponible
            $stmt = $conn->prepare("SELECT stock_actual FROM productos WHERE id = ?");
            $stmt->execute([$productId]);
            $currentStock = (int)$stmt->fetchColumn();
            
            if ($currentStock < $quantity) {
                throw new Exception("Stock insuficiente para el producto ID: $productId");
            }
            
            // Insertar detalle de venta
            $stmt = $conn->prepare("INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$saleId, $productId, $quantity, $unitPrice, $itemSubtotal]);
            
            // Actualizar stock
            $newStock = $currentStock - $quantity;
            $stmt = $conn->prepare("UPDATE productos SET stock_actual = ? WHERE id = ?");
            $stmt->execute([$newStock, $productId]);
            
            // Registrar movimiento de stock
            registerStockMovement($productId, 'salida', $quantity, $currentStock, $newStock, "Venta #$invoiceNumber", $_SESSION['user_id'], $saleId);
        }
        
        $conn->commit();
        
        // Obtener información completa de la venta para la respuesta
        $stmt = $conn->prepare("
            SELECT v.*, c.nombre as cliente_nombre, c.email as cliente_email, c.identificacion as cliente_identificacion
            FROM ventas v 
            INNER JOIN clientes c ON v.cliente_id = c.id 
            WHERE v.id = ?
        ");
        $stmt->execute([$saleId]);
        $sale = $stmt->fetch();
        
        echo json_encode([
            'success' => true, 
            'sale_id' => $saleId,
            'invoice_number' => $invoiceNumber,
            'sale' => $sale
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Error procesando venta: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit();
}

// Si no se especifica una acción válida
http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Acción no válida']);
?>