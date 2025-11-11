// JavaScript para gestión de inventario
document.addEventListener('DOMContentLoaded', function() {
    // Inicializar funcionalidad
});

function editProduct(product) {
    // Llenar el modal con los datos del producto
    document.getElementById('edit_product_id').value = product.id;
    document.getElementById('edit_nombre').value = product.nombre;
    document.getElementById('edit_descripcion').value = product.descripcion || '';
    document.getElementById('edit_precio_compra').value = product.precio_compra || '';
    document.getElementById('edit_precio_venta').value = product.precio_venta;
    document.getElementById('edit_stock_minimo').value = product.stock_minimo;
    document.getElementById('edit_categoria').value = product.categoria || '';
    
    openModal('editProductModal');
}

function adjustStock(productId, productName, currentStock) {
    document.getElementById('adjust_product_id').value = productId;
    document.getElementById('adjust_product_name').textContent = productName;
    document.getElementById('adjust_current_stock').textContent = currentStock;
    document.getElementById('new_stock').value = currentStock;
    
    openModal('adjustStockModal');
}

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