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
            <a href="../dashboard.php">🏠 Volver al Dashboard</a>
            <h2>🛒 Punto de Venta</h2>
        </div>
        <div class="nav-user">
            <span>👤 <?php echo $_SESSION['nombre_completo']; ?></span>
            <a href="../dashboard.php?logout=1" class="btn btn-outline">🚪 Cerrar Sesión</a>
        </div>
    </nav>

    <div class="pos-main-container">
        <!-- Panel izquierdo - Búsqueda y productos -->
        <div class="pos-left-panel">
            <!-- Sección de búsqueda -->
            <div class="search-section">
                <h3><i class="search-icon">🔍</i> Buscar Producto</h3>
                <div class="search-controls">
                    <input type="text" id="productSearch" placeholder="Buscar por nombre, SKU o código de barras..." class="search-input">
                    <select id="categoryFilter" class="category-filter">
                        <option value="">Todas las categorías</option>
                        <option value="papeleria">Papelería</option>
                        <option value="oficina">Oficina</option>
                        <option value="escolar">Escolar</option>
                        <option value="arte">Arte y Manualidades</option>
                    </select>
                </div>
            </div>

            <!-- Lista de productos disponibles -->
            <div class="products-section">
                <div class="products-header">
                    <h3><i class="inventory-icon">📦</i> Productos en Stock</h3>
                    <span class="product-count" id="productCount">0 productos</span>
                </div>
                <div class="products-grid" id="productsGrid">
                    <div class="loading-products">
                        <p>Cargando productos...</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel derecho - Carrito y pago -->
        <div class="pos-right-panel">
            <!-- Información del cliente -->
            <div class="client-section">
                <h3><i class="client-icon">👤</i> Cliente</h3>
                <div class="client-info" id="selectedClient">
                    <div class="client-display">
                        <div class="client-details">
                            <span class="client-name">Cliente General</span>
                            <span class="client-id">Consumidor Final</span>
                        </div>
                        <button type="button" class="btn btn-outline btn-sm" onclick="openClientModal()">Seleccionar</button>
                    </div>
                </div>
            </div>

            <!-- Carrito de compras -->
            <div class="cart-section">
                <div class="cart-header">
                    <h3><i class="cart-icon">🛒</i> Carrito de Compras</h3>
                    <button type="button" class="btn btn-outline btn-sm" onclick="clearCart()" id="clearCartBtn" style="display: none;">
                        Limpiar
                    </button>
                </div>
                
                <div class="cart-container">
                    <div class="cart-items" id="cartItems">
                        <div class="cart-empty">
                            <div class="empty-cart-icon">🛒</div>
                            <p>El carrito está vacío</p>
                            <small>Busca y agrega productos desde el panel izquierdo</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Totales y opciones de pago -->
            <div class="payment-section">
                <div class="totals-container">
                    <div class="total-line">
                        <span>Subtotal:</span>
                        <span id="subtotal">$0.00</span>
                    </div>
                    <div class="total-line">
                        <span>IVA (<?php echo $ivaPercentage; ?>%):</span>
                        <span id="iva">$0.00</span>
                    </div>
                    <div class="total-line total-final">
                        <span><strong>TOTAL:</strong></span>
                        <span id="total"><strong>$0.00</strong></span>
                    </div>
                </div>

                <!-- Opciones de pago -->
                <div class="payment-methods">
                    <h4>Método de Pago</h4>
                    <div class="payment-buttons">
                        <button type="button" class="payment-btn" data-method="efectivo" onclick="selectPaymentMethod('efectivo')">
                            <span class="payment-icon">💵</span>
                            <span class="payment-text">Efectivo</span>
                        </button>
                        <button type="button" class="payment-btn" data-method="tarjeta_credito" onclick="selectPaymentMethod('tarjeta_credito')">
                            <span class="payment-icon">💳</span>
                            <span class="payment-text">Crédito</span>
                        </button>
                        <button type="button" class="payment-btn" data-method="tarjeta_debito" onclick="selectPaymentMethod('tarjeta_debito')">
                            <span class="payment-icon">💳</span>
                            <span class="payment-text">Débito</span>
                        </button>
                        <button type="button" class="payment-btn" data-method="transferencia" onclick="selectPaymentMethod('transferencia')">
                            <span class="payment-icon">🏦</span>
                            <span class="payment-text">Transferencia</span>
                        </button>
                    </div>
                </div>

                <!-- Campos adicionales para efectivo -->
                <div id="cashPaymentFields" class="cash-payment-fields" style="display: none;">
                    <div class="form-group">
                        <label for="amountPaid">Monto recibido:</label>
                        <input type="number" id="amountPaid" class="form-control" step="0.01" min="0" placeholder="0.00">
                    </div>
                    <div class="change-display">
                        <span>Cambio: </span>
                        <span id="change" class="change-amount">$0.00</span>
                    </div>
                </div>

                <!-- Botón de procesar pago -->
                <div class="checkout-section">
                    <button type="button" class="btn btn-success btn-checkout" onclick="processPayment()" id="checkoutBtn" disabled>
                        <span class="btn-text">PROCESAR PAGO</span>
                        <span class="btn-amount" id="checkoutAmount">$0.00</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para seleccionar cliente -->
    <div id="clientModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Seleccionar Cliente</h3>
                <span class="close" onclick="closeModal('clientModal')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="client-search-form">
                    <input type="text" id="clientSearch" placeholder="Buscar por cédula, RUC o nombre..." class="form-control">
                    <button type="button" onclick="searchClient()" class="btn btn-primary">Buscar</button>
                    <button type="button" onclick="openNewClientModal()" class="btn btn-success">Nuevo Cliente</button>
                </div>
                
                <div id="clientSearchResults" class="client-results">
                    <!-- Los resultados de búsqueda aparecerán aquí -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="selectDefaultClient()" class="btn btn-outline">Cliente General</button>
                <button type="button" onclick="closeModal('clientModal')" class="btn btn-primary">Cerrar</button>
            </div>
        </div>
    </div>

    <!-- Modal para nuevo cliente -->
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

    <!-- Modal de confirmación de pago -->
    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Confirmar Pago</h3>
            </div>
            <div class="modal-body">
                <div id="paymentSummary">
                    <!-- Resumen del pago aparecerá aquí -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="closeModal('paymentModal')" class="btn btn-outline">Cancelar</button>
                <button type="button" onclick="confirmPayment()" class="btn btn-success">Confirmar Pago</button>
            </div>
        </div>
    </div>

    <!-- Alerts container -->
    <div id="alerts" class="alerts-container"></div>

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