<?php
require_once '../includes/config.php';

// Verificar que el usuario tenga permisos (cajero o administrador)
if (!hasRole('cajero') && !hasRole('administrador')) {
    header('Location: ../dashboard.php?error=no_permission');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Obtener configuración
$ivaPercentage = (float)getConfig('iva_porcentaje') ?: 12;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Punto de Venta - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/pos.css">
</head>
<body class="pos-body">
    <nav class="navbar pos-navbar">
        <div class="nav-brand">
            <a href="../dashboard.php">← Dashboard</a>
            <h2>Punto de Venta</h2>
        </div>
        <div class="nav-user">
            <span><?php echo $_SESSION['nombre_completo']; ?></span>
            <a href="../dashboard.php?logout=1" class="btn btn-outline">Cerrar Sesión</a>
        </div>
    </nav>

    <div class="pos-main-container">
        <!-- Panel izquierdo - Productos y búsqueda -->
        <div class="pos-left-panel">
            <!-- Búsqueda de productos -->
            <div class="search-section">
                <div class="form-group">
                    <input type="text" id="productSearch" placeholder="Buscar producto por nombre o SKU..." class="form-control search-input">
                </div>
                
                <div class="form-group">
                    <select id="categoryFilter" class="form-control">
                        <option value="">Todas las categorías</option>
                    </select>
                </div>
            </div>

            <!-- Lista de productos -->
            <div class="products-grid" id="productsGrid">
                <!-- Los productos se cargarán dinámicamente -->
            </div>
        </div>

        <!-- Panel derecho - Carrito y cliente -->
        <div class="pos-right-panel">
            <!-- Información del cliente -->
            <div class="client-section">
                <h3>Cliente</h3>
                <div class="client-search">
                    <input type="text" id="clientSearch" placeholder="Buscar por cédula/RUC..." class="form-control">
                    <button type="button" id="searchClientBtn" class="btn btn-primary">Buscar</button>
                    <button type="button" id="newClientBtn" class="btn btn-success">Nuevo</button>
                </div>
                
                <div id="clientInfo" class="client-info" style="display: none;">
                    <input type="hidden" id="selectedClientId">
                    <p><strong>Nombre:</strong> <span id="clientName"></span></p>
                    <p><strong>Identificación:</strong> <span id="clientId"></span></p>
                    <p><strong>Email:</strong> <span id="clientEmail"></span></p>
                    <button type="button" id="clearClientBtn" class="btn btn-outline btn-sm">Cambiar Cliente</button>
                </div>
            </div>

            <!-- Carrito de compras -->
            <div class="cart-section">
                <h3>Carrito de Compras</h3>
                <div id="cartItems" class="cart-items">
                    <!-- Los items del carrito se cargarán dinámicamente -->
                </div>
            </div>

            <!-- Totales -->
            <div class="totals-section">
                <div class="total-line">
                    <span>Subtotal:</span>
                    <span id="subtotal">$0.00</span>
                </div>
                <div class="total-line">
                    <span>IVA (<?php echo $ivaPercentage; ?>%):</span>
                    <span id="iva">$0.00</span>
                </div>
                <div class="total-line total-final">
                    <span>TOTAL:</span>
                    <span id="total">$0.00</span>
                </div>
            </div>

            <!-- Método de pago -->
            <div class="payment-section">
                <h4>Método de Pago</h4>
                <select id="paymentMethod" class="form-control">
                    <option value="efectivo">Efectivo</option>
                    <option value="tarjeta_credito">Tarjeta de Crédito</option>
                    <option value="tarjeta_debito">Tarjeta de Débito</option>
                    <option value="transferencia">Transferencia</option>
                </select>
                
                <div id="cashPayment" class="cash-payment">
                    <div class="form-group">
                        <label for="amountPaid">Monto recibido:</label>
                        <input type="number" id="amountPaid" class="form-control" step="0.01" min="0">
                    </div>
                    <div class="change-display">
                        <span>Cambio: </span>
                        <span id="change">$0.00</span>
                    </div>
                </div>
            </div>

            <!-- Botones de acción -->
            <div class="action-buttons">
                <button type="button" id="clearCartBtn" class="btn btn-warning">Limpiar Carrito</button>
                <button type="button" id="processPaymentBtn" class="btn btn-success btn-large" disabled>Procesar Venta</button>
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
                <div class="modal-body">
                    <div class="form-group">
                        <label for="clientType">Tipo de Identificación *</label>
                        <select id="clientType" name="tipo_identificacion" required>
                            <option value="cedula">Cédula</option>
                            <option value="ruc">RUC</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="clientIdentification">Identificación *</label>
                        <input type="text" id="clientIdentification" name="identificacion" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="clientNameModal">Nombre *</label>
                        <input type="text" id="clientNameModal" name="nombre" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="clientEmailModal">Email *</label>
                        <input type="email" id="clientEmailModal" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="clientPhone">Teléfono</label>
                        <input type="text" id="clientPhone" name="telefono">
                    </div>
                    
                    <div class="form-group">
                        <label for="clientAddress">Dirección</label>
                        <textarea id="clientAddress" name="direccion" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeModal('newClientModal')" class="btn btn-outline">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Crear Cliente</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal confirmación de venta -->
    <div id="confirmSaleModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Confirmar Venta</h3>
            </div>
            <div class="modal-body">
                <div id="saleConfirmation">
                    <!-- Los detalles de la venta se mostrarán aquí -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="closeModal('confirmSaleModal')" class="btn btn-outline">Cancelar</button>
                <button type="button" id="confirmSaleBtn" class="btn btn-success">Confirmar Venta</button>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        // Configuración global
        window.POS_CONFIG = {
            ivaPercentage: <?php echo $ivaPercentage; ?>,
            userId: <?php echo $_SESSION['user_id']; ?>,
            csrfToken: '<?php echo generateCSRFToken(); ?>'
        };
    </script>
    <script src="../js/pos.js"></script>
</body>
</html>