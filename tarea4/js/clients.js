// JavaScript para gestión de clientes
document.addEventListener('DOMContentLoaded', function() {
    const newClientForm = document.getElementById('newClientForm');
    if (newClientForm) {
        newClientForm.addEventListener('submit', handleCreateClient);
    }
});

async function handleCreateClient(e) {
    e.preventDefault();
    
    // Validar campos requeridos antes de enviar
    const form = e.target;
    const requiredFields = ['tipo_identificacion', 'identificacion', 'nombre', 'email'];
    
    for (let field of requiredFields) {
        const value = form.querySelector(`[name="${field}"]`).value.trim();
        if (!value) {
            showAlert(`El campo ${field.replace('_', ' ')} es obligatorio`, 'error');
            return;
        }
    }
    
    const formData = new FormData(form);
    formData.append('create_client', '1');
    
    try {
        const response = await fetch('clients.php', {
            method: 'POST',
            body: formData
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const text = await response.text();
        console.log('Response text:', text); // Debug
        
        // Si la respuesta es JSON, es una respuesta AJAX
        try {
            const result = JSON.parse(text);
            if (result.success) {
                showAlert(result.message || 'Cliente creado exitosamente', 'success');
                closeModal('newClientModal');
                form.reset(); // Limpiar formulario
                // Recargar la página para mostrar el nuevo cliente
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                showAlert(result.message || 'Error creando cliente', 'error');
            }
        } catch (parseError) {
            console.error('JSON Parse error:', parseError);
            console.error('Response text:', text);
            // Si no es JSON válido, mostrar el texto de respuesta
            showAlert('Error en la respuesta del servidor: ' + text.substring(0, 200), 'error');
        }
    } catch (error) {
        console.error('Network error:', error);
        showAlert('Error de conexión: ' + error.message, 'error');
    }
}

function showAlert(message, type) {
    const alertsContainer = document.getElementById('alerts');
    if (!alertsContainer) return;
    
    const alert = document.createElement('div');
    alert.className = `alert alert-${type === 'error' ? 'error' : 'success'}`;
    alert.textContent = message;
    
    alertsContainer.appendChild(alert);
    
    setTimeout(() => {
        if (alertsContainer.contains(alert)) {
            alertsContainer.removeChild(alert);
        }
    }, 3000);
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