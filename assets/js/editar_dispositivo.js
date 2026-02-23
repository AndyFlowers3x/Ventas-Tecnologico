// Editar Dispositivo JavaScript
document.addEventListener('DOMContentLoaded', function() {
    initializeEditarDispositivo();
});

function initializeEditarDispositivo() {
    // Validación del formulario
    const form = document.getElementById('dispositivo-form');
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!validarFormulario()) {
                e.preventDefault();
            }
        });
    }
    
    // Auto-calcular precio de remate
    const precioActual = document.getElementById('precio_actual');
    const precioRemate = document.getElementById('precio_remate');
    
    if (precioActual && precioRemate) {
        precioActual.addEventListener('input', function() {
            if (!precioRemate.value) {
                const precio = parseFloat(this.value);
                if (precio > 0) {
                    // Sugerir 15% de descuento
                    precioRemate.value = (precio * 0.85).toFixed(2);
                }
            }
        });
    }
    
    // Mostrar/ocultar campos según el tipo de almacenamiento
    const almacenamientoTipo = document.getElementById('almacenamiento_tipo');
    if (almacenamientoTipo) {
        almacenamientoTipo.addEventListener('change', function() {
            actualizarCamposAlmacenamiento(this.value);
        });
        
        // Ejecutar al cargar
        actualizarCamposAlmacenamiento(almacenamientoTipo.value);
    }
    
    // Formatear números
    const camposNumericos = document.querySelectorAll('input[type="number"]');
    camposNumericos.forEach(campo => {
        campo.addEventListener('blur', function() {
            if (this.value && this.step === '0.01') {
                this.value = parseFloat(this.value).toFixed(2);
            }
        });
    });
}

function validarFormulario() {
    const errores = [];
    
    // Validar campos requeridos
    const camposRequeridos = [
        { id: 'nombre', nombre: 'Nombre del dispositivo' },
        { id: 'tipo', nombre: 'Tipo' },
        { id: 'marca', nombre: 'Marca' },
        { id: 'modelo', nombre: 'Modelo' },
        { id: 'procesador', nombre: 'Procesador' },
        { id: 'memoria_ram', nombre: 'Memoria RAM' },
        { id: 'almacenamiento_tipo', nombre: 'Tipo de almacenamiento' },
        { id: 'precio_actual', nombre: 'Precio actual' }
    ];
    
    camposRequeridos.forEach(campo => {
        const elemento = document.getElementById(campo.id);
        if (!elemento.value.trim()) {
            errores.push(`${campo.nombre} es requerido`);
            elemento.classList.add('error');
        } else {
            elemento.classList.remove('error');
        }
    });
    
    // Validar precios
    const precioActual = parseFloat(document.getElementById('precio_actual').value);
    const precioRemate = parseFloat(document.getElementById('precio_remate').value);
    
    if (precioActual <= 0) {
        errores.push('El precio actual debe ser mayor a 0');
    }
    
    if (precioRemate && precioRemate >= precioActual) {
        errores.push('El precio de remate debe ser menor al precio actual');
    }
    
    // Mostrar errores
    if (errores.length > 0) {
        showNotification(errores.join('<br>'), 'danger');
        return false;
    }
    
    return true;
}

function actualizarCamposAlmacenamiento(tipo) {
    const detalleField = document.getElementById('almacenamiento_detalle');
    const expansionCheckbox = document.querySelector('input[name="expansion_discos"]');
    
    // Actualizar placeholder y sugerencias
    switch(tipo) {
        case 'm2':
            detalleField.placeholder = 'Ej: SSD NVMe 512GB M.2 PCIe 3.0';
            break;
        case 'sata':
            detalleField.placeholder = 'Ej: SSD SATA 480GB + slot M.2 disponible';
            break;
        case 'hibrido':
            detalleField.placeholder = 'Ej: SSD NVMe 256GB M.2 + HDD 1TB SATA';
            expansionCheckbox.checked = true;
            break;
    }
}

async function confirmarEliminacion() {
    if (!confirm('¿Está seguro de eliminar este dispositivo? Esta acción no se puede deshacer.')) {
        return;
    }
    
    const confirmacion = prompt('Para confirmar, escriba "ELIMINAR" en mayúsculas:');
    if (confirmacion !== 'ELIMINAR') {
        showNotification('Eliminación cancelada', 'info');
        return;
    }
    
    try {
        const response = await fetch('api/dispositivos.php', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: dispositivoId })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Dispositivo eliminado correctamente', 'success');
            setTimeout(() => {
                window.location.href = 'dispositivos.php';
            }, 2000);
        } else {
            showNotification(result.message || 'Error al eliminar el dispositivo', 'danger');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error de conexión', 'danger');
    }
}

// Funciones de utilidad
function showNotification(message, type = 'info') {
    // Remover notificación existente
    const existingNotification = document.querySelector('.notification');
    if (existingNotification) {
        existingNotification.remove();
    }
    
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} notification`;
    notification.innerHTML = `
        <i class="fas fa-${getIconForType(type)}"></i>
        ${message}
    `;
    
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        min-width: 300px;
        max-width: 500px;
        animation: slideInRight 0.3s ease-out;
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.3s ease-out';
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 5000);
}

function getIconForType(type) {
    const icons = {
        success: 'check-circle',
        danger: 'exclamation-circle',
        warning: 'exclamation-triangle',
        info: 'info-circle'
    };
    return icons[type] || 'info-circle';
}

// Agregar estilos CSS
const style = document.createElement('style');
style.textContent = `
    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOutRight {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
    
    .form-control.error {
        border-color: var(--danger-color);
        box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
    }
    
    .form-control.error:focus {
        border-color: var(--danger-color);
        box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
    }
`;
document.head.appendChild(style);