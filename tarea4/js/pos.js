// Sistema POS - JavaScript renovado
class ModernPOSSystem {
    constructor() {
        this.cart = [];
        this.selectedClient = { id: null, name: 'Cliente General', identification: 'Consumidor Final' };
        this.products = [];
        this.selectedPaymentMethod = null;
        this.ivaPercentage = window.POS_CONFIG?.ivaPercentage || 12;
        
        this.init();
    }
    
    init() {
        this.setupEventListeners();
        this.loadProducts();
        this.updateDisplay();
        
        // Cargar cliente por defecto
        this.updateClientDisplay();
    }
    
    setupEventListeners() {
        // Búsqueda de productos
        const productSearch = document.getElementById('productSearch');
        if (productSearch) {
            productSearch.addEventListener('input', this.debounce(() => {
                this.searchProducts();
            }, 300));
        }
        
        // Filtro de categorías
        const categoryFilter = document.getElementById('categoryFilter');
        if (categoryFilter) {
            categoryFilter.addEventListener('change', () => {
                this.searchProducts();
            });
        }
        
        // Formulario de nuevo cliente
        const newClientForm = document.getElementById('newClientForm');
        if (newClientForm) {
            newClientForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.createNewClient();
            });
        }
        
        // Campo de monto pagado para efectivo
        const amountPaid = document.getElementById('amountPaid');
        if (amountPaid) {
            amountPaid.addEventListener('input', () => {
                this.calculateChange();
            });
        }
        
        // Scroll detection para la sección de búsqueda
        this.setupScrollDetection();
    }
    
    setupScrollDetection() {
        const productsSection = document.querySelector('.products-section');
        const searchSection = document.querySelector('.search-section');
        
        if (productsSection && searchSection) {
            productsSection.addEventListener('scroll', () => {
                if (productsSection.scrollTop > 50) {
                    searchSection.classList.add('scrolled');
                } else {
                    searchSection.classList.remove('scrolled');
                }
            });
        }
    }
    
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    async loadProducts() {
        try {
            const response = await fetch('../modules/pos_api.php?action=get_products');
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const data = await response.json();
            
            if (data.success) {
                this.products = data.products;
                this.displayProducts(this.products);
                this.updateProductCount(this.products.length);
            } else {
                console.error('API Error:', data);
                this.showAlert('Error cargando productos: ' + (data.message || 'Error desconocido'), 'error');
                
                // Si es error de sesión o permisos, redirigir
                if (data.redirect === 'login' || (data.message && (data.message.includes('Sesión') || data.message.includes('permisos')))) {
                    setTimeout(() => {
                        window.location.href = '../login.php';
                    }, 2000);
                }
            }
        } catch (error) {
            console.error('Network/Parse Error:', error);
            this.showAlert('Error de conexión al cargar productos: ' + error.message, 'error');
            
            // Mostrar productos por defecto o mensaje
            const grid = document.getElementById('productsGrid');
            if (grid) {
                grid.innerHTML = `
                    <div class="error-products">
                        <p>⚠️ Error de conexión</p>
                        <small>No se pudieron cargar los productos. Verifica tu conexión e intenta recargar la página.</small>
                        <button onclick="pos.loadProducts()" class="btn btn-primary" style="margin-top: 1rem;">Reintentar</button>
                    </div>
                `;
            }
        }
    }
    
    async searchProducts() {
        try {
            const searchTerm = document.getElementById('productSearch').value;
            const category = document.getElementById('categoryFilter').value;
            
            let url = '../modules/pos_api.php?action=get_products';
            if (searchTerm) url += `&search=${encodeURIComponent(searchTerm)}`;
            if (category) url += `&category=${encodeURIComponent(category)}`;
            
            const response = await fetch(url);
            const data = await response.json();
            
            if (data.success) {
                this.products = data.products;
                this.displayProducts(this.products);
                this.updateProductCount(this.products.length);
            } else {
                this.showAlert('Error buscando productos: ' + data.message, 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            this.showAlert('Error de conexión en la búsqueda', 'error');
        }
    }
    
    displayProducts(products) {
        const grid = document.getElementById('productsGrid');
        if (!grid) return;
        
        if (products.length === 0) {
            grid.innerHTML = `
                <div class="no-products">
                    <p>No se encontraron productos</p>
                    <small>Intenta con otros términos de búsqueda</small>
                </div>
            `;
            return;
        }
        
        grid.innerHTML = products.map(product => this.createProductCard(product)).join('');
    }
    
    createProductCard(product) {
        const stock = parseInt(product.stock) || 0;
        const stockClass = stock <= 0 ? 'out' : (stock <= 5 ? 'low' : '');
        const stockText = stock <= 0 ? 'Agotado' : `Stock: ${stock}`;
        const isOutOfStock = stock <= 0;
        
        return `
            <div class="product-card ${isOutOfStock ? 'out-of-stock' : ''}" data-product-id="${product.id}">
                <div class="product-header">
                    <h4 class="product-name">${product.nombre}</h4>
                    <span class="product-stock ${stockClass}">${stockText}</span>
                </div>
                <div class="product-sku">SKU: ${product.sku}</div>
                <div class="product-price">$${parseFloat(product.precio_venta).toFixed(2)}</div>
                <div class="product-actions">
                    <button 
                        class="btn-add-cart" 
                        onclick="pos.addToCart(${product.id})"
                        ${isOutOfStock ? 'disabled' : ''}
                    >
                        ${isOutOfStock ? 'Agotado' : '+ Agregar'}
                    </button>
                </div>
            </div>
        `;
    }
    
    updateProductCount(count) {
        const countElement = document.getElementById('productCount');
        if (countElement) {
            countElement.textContent = `${count} productos`;
        }
    }
    
    addToCart(productId) {
        const product = this.products.find(p => p.id == productId);
        if (!product) return;
        
        const stock = parseInt(product.stock) || 0;
        if (stock <= 0) {
            this.showAlert('Producto sin stock disponible', 'warning');
            return;
        }
        
        // Verificar si ya existe en el carrito
        const existingItem = this.cart.find(item => item.id == productId);
        
        if (existingItem) {
            if (existingItem.quantity >= stock) {
                this.showAlert('No hay suficiente stock disponible', 'warning');
                return;
            }
            existingItem.quantity += 1;
        } else {
            this.cart.push({
                id: product.id,
                name: product.nombre,
                price: parseFloat(product.precio_venta),
                quantity: 1,
                stock: stock,
                sku: product.sku
            });
        }
        
        this.updateDisplay();
        this.showAlert('Producto agregado al carrito', 'success');
    }
    
    removeFromCart(productId) {
        this.cart = this.cart.filter(item => item.id != productId);
        this.updateDisplay();
    }
    
    updateQuantity(productId, newQuantity) {
        const item = this.cart.find(item => item.id == productId);
        if (!item) return;
        
        newQuantity = parseInt(newQuantity);
        if (newQuantity <= 0) {
            this.removeFromCart(productId);
            return;
        }
        
        if (newQuantity > item.stock) {
            this.showAlert('Cantidad mayor al stock disponible', 'warning');
            return;
        }
        
        item.quantity = newQuantity;
        this.updateDisplay();
    }
    
    updateDisplay() {
        this.updateCartDisplay();
        this.updateTotals();
        this.toggleCheckoutButton();
    }
    
    updateCartDisplay() {
        const cartItems = document.getElementById('cartItems');
        const clearBtn = document.getElementById('clearCartBtn');
        
        if (!cartItems) return;
        
        if (this.cart.length === 0) {
            cartItems.innerHTML = `
                <div class="cart-empty">
                    <div class="empty-cart-icon">🛒</div>
                    <p>El carrito está vacío</p>
                    <small>Busca y agrega productos desde el panel izquierdo</small>
                </div>
            `;
            if (clearBtn) clearBtn.style.display = 'none';
            return;
        }
        
        if (clearBtn) clearBtn.style.display = 'block';
        
        cartItems.innerHTML = this.cart.map(item => `
            <div class="cart-item">
                <div class="cart-item-header">
                    <span class="cart-item-name">${item.name}</span>
                    <button class="cart-item-remove" onclick="pos.removeFromCart(${item.id})" title="Eliminar">×</button>
                </div>
                <div class="cart-item-price">
                    <small>Precio unitario: $${item.price.toFixed(2)}</small>
                </div>
                <div class="cart-item-details">
                    <div class="cart-item-controls">
                        <label class="qty-label">Cantidad:</label>
                        <input type="number" class="qty-input" value="${item.quantity}" 
                               min="1" max="${item.stock}"
                               onchange="pos.updateQuantity(${item.id}, this.value)"
                               placeholder="Cant." title="Máximo ${item.stock} disponibles">
                    </div>
                    <div class="cart-item-subtotal">
                        <strong>$${(item.price * item.quantity).toFixed(2)}</strong>
                    </div>
                </div>
            </div>
        `).join('');
    }
    
    updateTotals() {
        const subtotal = this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        const iva = subtotal * (this.ivaPercentage / 100);
        const total = subtotal + iva;
        
        // Actualizar elementos del DOM
        const subtotalEl = document.getElementById('subtotal');
        const ivaEl = document.getElementById('iva');
        const totalEl = document.getElementById('total');
        const checkoutAmount = document.getElementById('checkoutAmount');
        
        if (subtotalEl) subtotalEl.textContent = `$${subtotal.toFixed(2)}`;
        if (ivaEl) ivaEl.textContent = `$${iva.toFixed(2)}`;
        if (totalEl) totalEl.textContent = `$${total.toFixed(2)}`;
        if (checkoutAmount) checkoutAmount.textContent = `$${total.toFixed(2)}`;
        
        // Actualizar cambio si es pago en efectivo
        if (this.selectedPaymentMethod === 'efectivo') {
            this.calculateChange();
        }
    }
    
    toggleCheckoutButton() {
        const checkoutBtn = document.getElementById('checkoutBtn');
        if (!checkoutBtn) return;
        
        const hasItems = this.cart.length > 0;
        const hasPaymentMethod = this.selectedPaymentMethod !== null;
        
        checkoutBtn.disabled = !hasItems || !hasPaymentMethod;
    }
    
    selectPaymentMethod(method) {
        // Remover selección anterior
        document.querySelectorAll('.payment-btn').forEach(btn => {
            btn.classList.remove('selected');
        });
        
        // Seleccionar nuevo método
        const selectedBtn = document.querySelector(`[data-method="${method}"]`);
        if (selectedBtn) {
            selectedBtn.classList.add('selected');
        }
        
        this.selectedPaymentMethod = method;
        
        // Mostrar/ocultar campos de efectivo
        const cashFields = document.getElementById('cashPaymentFields');
        if (cashFields) {
            cashFields.style.display = method === 'efectivo' ? 'block' : 'none';
        }
        
        this.toggleCheckoutButton();
    }
    
    calculateChange() {
        if (this.selectedPaymentMethod !== 'efectivo') return;
        
        const total = this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0) * (1 + this.ivaPercentage / 100);
        const amountPaid = parseFloat(document.getElementById('amountPaid')?.value || 0);
        const change = amountPaid - total;
        
        const changeEl = document.getElementById('change');
        if (changeEl) {
            changeEl.textContent = `$${Math.max(0, change).toFixed(2)}`;
            changeEl.style.color = change >= 0 ? '#28a745' : '#dc3545';
        }
    }
    
    clearCart() {
        if (this.cart.length === 0) return;
        
        if (confirm('¿Estás seguro de que quieres limpiar el carrito?')) {
            this.cart = [];
            this.updateDisplay();
            this.showAlert('Carrito limpiado', 'success');
        }
    }
    
    updateClientDisplay() {
        const clientDisplay = document.querySelector('.client-name');
        const clientId = document.querySelector('.client-id');
        
        if (clientDisplay) clientDisplay.textContent = this.selectedClient.name;
        if (clientId) clientId.textContent = this.selectedClient.identification;
    }
    
    async processPayment() {
        if (this.cart.length === 0) {
            this.showAlert('El carrito está vacío', 'warning');
            return;
        }
        
        if (!this.selectedPaymentMethod) {
            this.showAlert('Selecciona un método de pago', 'warning');
            return;
        }
        
        // Validar pago en efectivo
        if (this.selectedPaymentMethod === 'efectivo') {
            const total = this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0) * (1 + this.ivaPercentage / 100);
            const amountPaid = parseFloat(document.getElementById('amountPaid')?.value || 0);
            
            if (amountPaid < total) {
                this.showAlert('El monto recibido es menor al total', 'warning');
                return;
            }
        }
        
        this.openPaymentModal();
    }
    
    openPaymentModal() {
        const modal = document.getElementById('paymentModal');
        const summary = document.getElementById('paymentSummary');
        
        if (!modal || !summary) return;
        
        const subtotal = this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        const iva = subtotal * (this.ivaPercentage / 100);
        const total = subtotal + iva;
        
        const paymentMethodNames = {
            'efectivo': 'Efectivo',
            'tarjeta_credito': 'Tarjeta de Crédito',
            'tarjeta_debito': 'Tarjeta de Débito',
            'transferencia': 'Transferencia'
        };
        
        summary.innerHTML = `
            <div class="payment-summary">
                <h4>Resumen de la Venta</h4>
                <div class="summary-client">
                    <strong>Cliente:</strong> ${this.selectedClient.name}<br>
                    <strong>Identificación:</strong> ${this.selectedClient.identification}
                </div>
                <div class="summary-items">
                    <h5>Productos:</h5>
                    ${this.cart.map(item => `
                        <div class="summary-item">
                            <span>${item.name}</span>
                            <span>${item.quantity} x $${item.price.toFixed(2)} = $${(item.quantity * item.price).toFixed(2)}</span>
                        </div>
                    `).join('')}
                </div>
                <div class="summary-totals">
                    <div class="summary-line">Subtotal: $${subtotal.toFixed(2)}</div>
                    <div class="summary-line">IVA (${this.ivaPercentage}%): $${iva.toFixed(2)}</div>
                    <div class="summary-line total-line"><strong>Total: $${total.toFixed(2)}</strong></div>
                </div>
                <div class="summary-payment">
                    <strong>Método de pago:</strong> ${paymentMethodNames[this.selectedPaymentMethod]}
                </div>
            </div>
        `;
        
        modal.style.display = 'block';
    }
    
    async confirmPayment() {
        try {
            const subtotal = this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const iva = subtotal * (this.ivaPercentage / 100);
            const total = subtotal + iva;
            
            const saleData = {
                client_id: this.selectedClient.id,
                items: this.cart,
                payment_method: this.selectedPaymentMethod,
                subtotal: subtotal,
                iva: iva,
                total: total,
                csrf_token: window.POS_CONFIG.csrfToken
            };
            
            if (this.selectedPaymentMethod === 'efectivo') {
                saleData.amount_paid = parseFloat(document.getElementById('amountPaid').value);
                saleData.change = saleData.amount_paid - total;
            }
            
            const response = await fetch('../modules/pos_api.php?action=process_sale', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(saleData)
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.showAlert('Venta procesada exitosamente', 'success');
                this.closeModal('paymentModal');
                
                // Limpiar carrito y reiniciar
                this.cart = [];
                this.selectedPaymentMethod = null;
                this.selectedClient = { id: null, name: 'Cliente General', identification: 'Consumidor Final' };
                
                // Resetear interface
                document.querySelectorAll('.payment-btn').forEach(btn => btn.classList.remove('selected'));
                document.getElementById('cashPaymentFields').style.display = 'none';
                document.getElementById('amountPaid').value = '';
                
                this.updateDisplay();
                this.updateClientDisplay();
                this.loadProducts(); // Recargar para actualizar stock
                
                // Mostrar opción de imprimir factura
                if (confirm('¿Deseas imprimir la factura?')) {
                    window.open(`../modules/invoice.php?id=${result.sale_id}`, '_blank');
                }
                
            } else {
                this.showAlert('Error procesando la venta: ' + result.message, 'error');
            }
            
        } catch (error) {
            console.error('Error:', error);
            this.showAlert('Error de conexión al procesar la venta', 'error');
        }
    }
    
    showAlert(message, type = 'info') {
        const alertsContainer = document.getElementById('alerts');
        if (!alertsContainer) return;
        
        const alert = document.createElement('div');
        alert.className = `alert ${type}`;
        alert.textContent = message;
        
        alertsContainer.appendChild(alert);
        
        setTimeout(() => {
            alert.remove();
        }, 5000);
    }
}

// Funciones globales para el HTML
function openClientModal() {
    const modal = document.getElementById('clientModal');
    if (modal) modal.style.display = 'block';
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) modal.style.display = 'none';
}

function openNewClientModal() {
    closeModal('clientModal');
    const modal = document.getElementById('newClientModal');
    if (modal) modal.style.display = 'block';
}

function selectDefaultClient() {
    pos.selectedClient = { id: null, name: 'Cliente General', identification: 'Consumidor Final' };
    pos.updateClientDisplay();
    closeModal('clientModal');
    pos.showAlert('Cliente general seleccionado', 'success');
}

async function searchClient() {
    const searchTerm = document.getElementById('clientSearch').value.trim();
    if (!searchTerm) {
        pos.showAlert('Ingresa un término de búsqueda', 'warning');
        return;
    }
    
    try {
        const response = await fetch(`../modules/pos_api.php?action=search_client&term=${encodeURIComponent(searchTerm)}`);
        const result = await response.json();
        
        const resultsContainer = document.getElementById('clientSearchResults');
        if (!resultsContainer) return;
        
        if (result.success && result.clients.length > 0) {
            resultsContainer.innerHTML = result.clients.map(client => `
                <div class="client-result-item" onclick="selectClient(${client.id}, '${client.nombre}', '${client.identificacion}')">
                    <strong>${client.nombre}</strong><br>
                    <small>${client.identificacion} - ${client.email}</small>
                </div>
            `).join('');
        } else {
            resultsContainer.innerHTML = '<p>No se encontraron clientes con ese término</p>';
        }
    } catch (error) {
        pos.showAlert('Error buscando cliente', 'error');
    }
}

function selectClient(id, name, identification) {
    pos.selectedClient = { id, name, identification };
    pos.updateClientDisplay();
    closeModal('clientModal');
    pos.showAlert(`Cliente seleccionado: ${name}`, 'success');
}

function selectPaymentMethod(method) {
    pos.selectPaymentMethod(method);
}

function processPayment() {
    pos.processPayment();
}

function confirmPayment() {
    pos.confirmPayment();
}

function clearCart() {
    pos.clearCart();
}

// Inicializar el sistema cuando se carga la página
let pos;
document.addEventListener('DOMContentLoaded', function() {
    pos = new ModernPOSSystem();
    
    // Cerrar modales al hacer clic fuera de ellos
    window.addEventListener('click', function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    });
});

// Manejar nuevo cliente
async function createNewClient() {
    const form = document.getElementById('newClientForm');
    const formData = new FormData(form);
    formData.append('create_client', '1');
    
    try {
        const response = await fetch('../modules/clients.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            const client = result.client;
            pos.selectedClient = {
                id: client.id,
                name: client.nombre,
                identification: client.identificacion
            };
            pos.updateClientDisplay();
            closeModal('newClientModal');
            form.reset();
            pos.showAlert('Cliente creado y seleccionado', 'success');
        } else {
            pos.showAlert(result.message || 'Error creando cliente', 'error');
        }
    } catch (error) {
        pos.showAlert('Error de conexión', 'error');
    }
}