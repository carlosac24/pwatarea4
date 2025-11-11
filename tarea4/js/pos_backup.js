// JavaScript para el sistema POS
class POSSystem {
    constructor() {
        this.cart = [];
        this.selectedClient = null;
        this.products = [];
        this.categories = [];
        
        this.initializeEventListeners();
        this.loadProducts();
        this.loadCategories();
        this.updateCartDisplay();
    }
    
    initializeEventListeners() {
        // Búsqueda de productos
        const productSearch = document.getElementById('productSearch');
        if (productSearch) {
            productSearch.addEventListener('input', this.debounce(() => {
                this.loadProducts();
            }, 300));
        }
        
        // Filtro de categorías
        const categoryFilter = document.getElementById('categoryFilter');
        if (categoryFilter) {
            categoryFilter.addEventListener('change', () => {
                this.loadProducts();
            });
        }
        
        // Búsqueda de cliente
        const searchClientBtn = document.getElementById('searchClientBtn');
        if (searchClientBtn) {
            searchClientBtn.addEventListener('click', () => {
                this.searchClient();
            });
        }
        
        // Enter en búsqueda de cliente
        const clientSearch = document.getElementById('clientSearch');
        if (clientSearch) {
            clientSearch.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    this.searchClient();
                }
            });
        }
        
        // Nuevo cliente
        const newClientBtn = document.getElementById('newClientBtn');
        if (newClientBtn) {
            newClientBtn.addEventListener('click', () => {
                this.openNewClientModal();
            });
        }
        
        // Limpiar cliente
        const clearClientBtn = document.getElementById('clearClientBtn');
        if (clearClientBtn) {
            clearClientBtn.addEventListener('click', () => {
                this.clearClient();
            });
        }
        
        // Método de pago
        const paymentMethod = document.getElementById('paymentMethod');
        if (paymentMethod) {
            paymentMethod.addEventListener('change', () => {
                this.updatePaymentSection();
            });
        }
        
        // Monto pagado
        const amountPaid = document.getElementById('amountPaid');
        if (amountPaid) {
            amountPaid.addEventListener('input', () => {
                this.calculateChange();
            });
        }
        
        // Limpiar carrito
        const clearCartBtn = document.getElementById('clearCartBtn');
        if (clearCartBtn) {
            clearCartBtn.addEventListener('click', () => {
                this.clearCart();
            });
        }
        
        // Procesar pago
        const processPaymentBtn = document.getElementById('processPaymentBtn');
        if (processPaymentBtn) {
            processPaymentBtn.addEventListener('click', () => {
                this.showConfirmationModal();
            });
        }
        
        // Confirmar venta
        const confirmSaleBtn = document.getElementById('confirmSaleBtn');
        if (confirmSaleBtn) {
            confirmSaleBtn.addEventListener('click', () => {
                this.processSale();
            });
        }
        
        // Formulario nuevo cliente
        const newClientForm = document.getElementById('newClientForm');
        if (newClientForm) {
            newClientForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.createClient();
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
            const search = document.getElementById('productSearch').value;
            const category = document.getElementById('categoryFilter').value;
            
            const params = new URLSearchParams({
                action: 'get_products',
                search: search,
                category: category
            });
            
            const response = await fetch(`pos_api.php?${params}`);
            const products = await response.json();
            
            this.products = products;
            this.displayProducts(products);
        } catch (error) {
            console.error('Error loading products:', error);
            this.showAlert('Error cargando productos', 'error');
        }
    }
    
    async loadCategories() {
        try {
            const response = await fetch('pos_api.php?action=get_categories');
            const categories = await response.json();
            
            this.categories = categories;
            this.displayCategories(categories);
        } catch (error) {
            console.error('Error loading categories:', error);
        }
    }
    
    displayProducts(products) {
        const grid = document.getElementById('productsGrid');
        if (!grid) return;
        
        if (products.length === 0) {
            grid.innerHTML = '<div class="text-center">No se encontraron productos</div>';
            return;
        }
        
        grid.innerHTML = products.map(product => `
            <div class="product-card" onclick="pos.addToCart(${product.id})">
                <h4>${this.escapeHtml(product.nombre)}</h4>
                <div class="product-sku">${this.escapeHtml(product.sku)}</div>
                <div class="product-price">$${parseFloat(product.precio_venta).toFixed(2)}</div>
                <div class="product-stock ${product.stock_actual <= 5 ? 'low-stock' : ''}">
                    Stock: ${product.stock_actual}
                </div>
            </div>
        `).join('');
    }
    
    displayCategories(categories) {
        const select = document.getElementById('categoryFilter');
        if (!select) return;
        
        // Mantener la opción "Todas las categorías"
        const currentValue = select.value;
        select.innerHTML = '<option value="">Todas las categorías</option>';
        
        categories.forEach(category => {
            select.innerHTML += `<option value="${this.escapeHtml(category)}">${this.escapeHtml(category)}</option>`;
        });
        
        select.value = currentValue;
    }
    
    addToCart(productId) {
        const product = this.products.find(p => p.id == productId);
        if (!product) return;
        
        const existingItem = this.cart.find(item => item.id == productId);
        
        if (existingItem) {
            if (existingItem.quantity < product.stock_actual) {
                existingItem.quantity++;
                existingItem.total = existingItem.quantity * existingItem.price;
            } else {
                this.showAlert('Stock insuficiente', 'error');
                return;
            }
        } else {
            this.cart.push({
                id: product.id,
                name: product.nombre,
                sku: product.sku,
                price: parseFloat(product.precio_venta),
                quantity: 1,
                total: parseFloat(product.precio_venta),
                maxStock: product.stock_actual
            });
        }
        
        this.updateCartDisplay();
        this.updateTotals();
        this.updateProcessButton();
    }
    
    removeFromCart(productId) {
        this.cart = this.cart.filter(item => item.id != productId);
        this.updateCartDisplay();
        this.updateTotals();
        this.updateProcessButton();
    }
    
    updateQuantity(productId, newQuantity) {
        const item = this.cart.find(item => item.id == productId);
        if (!item) return;
        
        newQuantity = parseInt(newQuantity);
        
        if (newQuantity <= 0) {
            this.removeFromCart(productId);
            return;
        }
        
        if (newQuantity > item.maxStock) {
            this.showAlert('Cantidad excede el stock disponible', 'error');
            return;
        }
        
        item.quantity = newQuantity;
        item.total = item.quantity * item.price;
        
        this.updateCartDisplay();
        this.updateTotals();
    }
    
    updateCartDisplay() {
        const cartItems = document.getElementById('cartItems');
        if (!cartItems) return;
        
        if (this.cart.length === 0) {
            cartItems.innerHTML = '<div class="cart-empty">El carrito está vacío</div>';
            return;
        }
        
        cartItems.innerHTML = this.cart.map(item => `
            <div class="cart-item">
                <div class="cart-item-header">
                    <div class="cart-item-name">${this.escapeHtml(item.name)}</div>
                    <button class="cart-item-remove" onclick="pos.removeFromCart(${item.id})" title="Eliminar">×</button>
                </div>
                <div class="cart-item-controls">
                    <div class="quantity-controls">
                        <button class="quantity-btn" onclick="pos.updateQuantity(${item.id}, ${item.quantity - 1})">-</button>
                        <input type="number" class="quantity-input" value="${item.quantity}" 
                               onchange="pos.updateQuantity(${item.id}, this.value)" min="1" max="${item.maxStock}">
                        <button class="quantity-btn" onclick="pos.updateQuantity(${item.id}, ${item.quantity + 1})">+</button>
                    </div>
                    <div class="cart-item-total">$${item.total.toFixed(2)}</div>
                </div>
            </div>
        `).join('');
    }
    
    updateTotals() {
        const subtotal = this.cart.reduce((sum, item) => sum + item.total, 0);
        const iva = subtotal * (window.POS_CONFIG.ivaPercentage / 100);
        const total = subtotal + iva;
        
        document.getElementById('subtotal').textContent = `$${subtotal.toFixed(2)}`;
        document.getElementById('iva').textContent = `$${iva.toFixed(2)}`;
        document.getElementById('total').textContent = `$${total.toFixed(2)}`;
        
        this.calculateChange();
    }
    
    updatePaymentSection() {
        const paymentMethod = document.getElementById('paymentMethod').value;
        const cashPayment = document.getElementById('cashPayment');
        
        if (paymentMethod === 'efectivo') {
            cashPayment.style.display = 'block';
        } else {
            cashPayment.style.display = 'none';
            document.getElementById('amountPaid').value = '';
            document.getElementById('change').textContent = '$0.00';
        }
    }
    
    calculateChange() {
        const paymentMethod = document.getElementById('paymentMethod').value;
        if (paymentMethod !== 'efectivo') return;
        
        const total = this.cart.reduce((sum, item) => sum + item.total, 0) * (1 + window.POS_CONFIG.ivaPercentage / 100);
        const amountPaid = parseFloat(document.getElementById('amountPaid').value) || 0;
        const change = Math.max(0, amountPaid - total);
        
        document.getElementById('change').textContent = `$${change.toFixed(2)}`;
    }
    
    updateProcessButton() {
        const btn = document.getElementById('processPaymentBtn');
        if (!btn) return;
        
        const hasItems = this.cart.length > 0;
        const hasClient = this.selectedClient !== null;
        
        btn.disabled = !hasItems || !hasClient;
    }
    
    async searchClient() {
        const identification = document.getElementById('clientSearch').value.trim();
        if (!identification) {
            this.showAlert('Ingrese una identificación', 'error');
            return;
        }
        
        try {
            const response = await fetch(`pos_api.php?action=search_client&identification=${encodeURIComponent(identification)}`);
            const result = await response.json();
            
            if (result.success) {
                this.selectClient(result.client);
                this.showAlert('Cliente encontrado', 'success');
            } else {
                this.showAlert('Cliente no encontrado', 'error');
                this.clearClient();
            }
        } catch (error) {
            console.error('Error searching client:', error);
            this.showAlert('Error buscando cliente', 'error');
        }
    }
    
    selectClient(client) {
        this.selectedClient = client;
        
        document.getElementById('selectedClientId').value = client.id;
        document.getElementById('clientName').textContent = client.nombre;
        document.getElementById('clientId').textContent = client.identificacion;
        document.getElementById('clientEmail').textContent = client.email || 'No registrado';
        
        document.getElementById('clientInfo').style.display = 'block';
        document.getElementById('clientSearch').value = '';
        
        this.updateProcessButton();
    }
    
    clearClient() {
        this.selectedClient = null;
        document.getElementById('clientInfo').style.display = 'none';
        document.getElementById('clientSearch').value = '';
        this.updateProcessButton();
    }
    
    clearCart() {
        if (this.cart.length === 0) return;
        
        if (confirm('¿Está seguro de que desea limpiar el carrito?')) {
            this.cart = [];
            this.updateCartDisplay();
            this.updateTotals();
            this.updateProcessButton();
        }
    }
    
    openNewClientModal() {
        document.getElementById('newClientModal').style.display = 'block';
    }
    
    async createClient() {
        const form = document.getElementById('newClientForm');
        const formData = new FormData(form);
        formData.append('action', 'create_client');
        formData.append('csrf_token', window.POS_CONFIG.csrfToken);
        
        try {
            const response = await fetch('pos_api.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.selectClient(result.client);
                this.closeModal('newClientModal');
                this.showAlert('Cliente creado exitosamente', 'success');
                form.reset();
            } else {
                this.showAlert(result.message || 'Error creando cliente', 'error');
            }
        } catch (error) {
            console.error('Error creating client:', error);
            this.showAlert('Error creando cliente', 'error');
        }
    }
    
    showConfirmationModal() {
        if (this.cart.length === 0 || !this.selectedClient) return;
        
        const paymentMethod = document.getElementById('paymentMethod').value;
        const subtotal = this.cart.reduce((sum, item) => sum + item.total, 0);
        const iva = subtotal * (window.POS_CONFIG.ivaPercentage / 100);
        const total = subtotal + iva;
        
        let amountPaid = total;
        let change = 0;
        
        if (paymentMethod === 'efectivo') {
            amountPaid = parseFloat(document.getElementById('amountPaid').value) || 0;
            change = Math.max(0, amountPaid - total);
            
            if (amountPaid < total) {
                this.showAlert('El monto recibido es insuficiente', 'error');
                return;
            }
        }
        
        const confirmation = `
            <div style="text-align: left;">
                <p><strong>Cliente:</strong> ${this.escapeHtml(this.selectedClient.nombre)}</p>
                <p><strong>Items:</strong> ${this.cart.length} productos</p>
                <p><strong>Subtotal:</strong> $${subtotal.toFixed(2)}</p>
                <p><strong>IVA:</strong> $${iva.toFixed(2)}</p>
                <p><strong>Total:</strong> $${total.toFixed(2)}</p>
                <p><strong>Método de pago:</strong> ${paymentMethod.replace('_', ' ')}</p>
                ${paymentMethod === 'efectivo' ? `
                    <p><strong>Recibido:</strong> $${amountPaid.toFixed(2)}</p>
                    <p><strong>Cambio:</strong> $${change.toFixed(2)}</p>
                ` : ''}
            </div>
        `;
        
        document.getElementById('saleConfirmation').innerHTML = confirmation;
        document.getElementById('confirmSaleModal').style.display = 'block';
    }
    
    async processSale() {
        const paymentMethod = document.getElementById('paymentMethod').value;
        const subtotal = this.cart.reduce((sum, item) => sum + item.total, 0);
        const iva = subtotal * (window.POS_CONFIG.ivaPercentage / 100);
        const total = subtotal + iva;
        
        let amountPaid = total;
        let change = 0;
        
        if (paymentMethod === 'efectivo') {
            amountPaid = parseFloat(document.getElementById('amountPaid').value) || 0;
            change = Math.max(0, amountPaid - total);
        }
        
        const saleData = {
            action: 'process_sale',
            csrf_token: window.POS_CONFIG.csrfToken,
            client_id: this.selectedClient.id,
            items: JSON.stringify(this.cart),
            subtotal: subtotal.toFixed(2),
            iva: iva.toFixed(2),
            total: total.toFixed(2),
            payment_method: paymentMethod,
            amount_paid: amountPaid.toFixed(2),
            change: change.toFixed(2)
        };
        
        try {
            document.getElementById('confirmSaleBtn').classList.add('loading');
            
            const response = await fetch('pos_api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams(saleData)
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.showAlert('Venta procesada exitosamente', 'success');
                
                // Abrir ticket para impresión
                window.open(`invoice.php?sale_id=${result.sale_id}&type=ticket`, '_blank');
                
                // Enviar email automáticamente
                this.sendInvoiceEmail(result.sale_id);
                
                // Limpiar formulario
                this.cart = [];
                this.selectedClient = null;
                this.updateCartDisplay();
                this.updateTotals();
                this.clearClient();
                this.updateProcessButton();
                
                // Resetear formulario de pago
                document.getElementById('paymentMethod').value = 'efectivo';
                document.getElementById('amountPaid').value = '';
                this.updatePaymentSection();
                
                this.closeModal('confirmSaleModal');
            } else {
                this.showAlert(result.message || 'Error procesando venta', 'error');
            }
        } catch (error) {
            console.error('Error processing sale:', error);
            this.showAlert('Error procesando venta', 'error');
        } finally {
            document.getElementById('confirmSaleBtn').classList.remove('loading');
        }
    }
    
    async sendInvoiceEmail(saleId) {
        try {
            const formData = new FormData();
            formData.append('sale_id', saleId);
            formData.append('csrf_token', window.POS_CONFIG.csrfToken);
            
            const response = await fetch('send_email.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.showAlert('Factura enviada por email', 'success');
            } else {
                console.warn('No se pudo enviar email:', result.message);
            }
        } catch (error) {
            console.error('Error sending email:', error);
        }
    }
    
    closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }
    
    showAlert(message, type = 'info') {
        // Crear elemento de alerta
        const alert = document.createElement('div');
        alert.className = `alert alert-${type === 'error' ? 'error' : 'success'}`;
        alert.textContent = message;
        alert.style.position = 'fixed';
        alert.style.top = '20px';
        alert.style.right = '20px';
        alert.style.zIndex = '9999';
        alert.style.minWidth = '300px';
        
        document.body.appendChild(alert);
        
        // Remover después de 3 segundos
        setTimeout(() => {
            if (document.body.contains(alert)) {
                document.body.removeChild(alert);
            }
        }, 3000);
    }
    
    escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }
}

// Funciones globales para modal
function openModal(modalId) {
    document.getElementById(modalId).style.display = 'block';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Cerrar modal al hacer clic fuera
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}

// Inicializar POS cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    window.pos = new POSSystem();
});