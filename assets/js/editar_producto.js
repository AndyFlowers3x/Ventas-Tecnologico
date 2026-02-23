// Editar Producto JavaScript
document.addEventListener('DOMContentLoaded', function() {
    initializeEditForm();
});

function initializeEditForm() {
    const tipoSelect = document.getElementById('tipo');
    const camposTipo = document.querySelectorAll('.campos-tipo');
    
    // Mostrar campos específicos según el tipo seleccionado
    tipoSelect.addEventListener('change', function() {
        // Ocultar todos los campos específicos
        camposTipo.forEach(campo => {
            campo.style.display = 'none';
            // Limpiar los selects de capacidad
            const selects = campo.querySelectorAll('select[name="capacidad"]');
            selects.forEach(select => select.value = '');
        });
        
        // Mostrar campos específicos del tipo seleccionado
        const tipoSeleccionado = this.value;
        let camposMostrar = null;
        
        switch(tipoSeleccionado) {
            case 'ram':
                camposMostrar = document.getElementById('campos-ram');
                break;
            case 'ssd_sata':
                camposMostrar = document.getElementById('campos-ssd');
                break;
            case 'nvme_m2':
                camposMostrar = document.getElementById('campos-nvme');
                break;
            case 'hdd':
                camposMostrar = document.getElementById('campos-hdd');
                break;
            case 'dispositivo':
                camposMostrar = document.getElementById('campos-dispositivo');
                break;
        }
        
        if (camposMostrar) {
            camposMostrar.style.display = 'block';
        }
    });
    
    // Validación del formulario
    document.getElementById('producto-form').addEventListener('submit', function(e) {
        const tipo = document.getElementById('tipo').value;
        const nombre = document.getElementById('nombre').value.trim();
        const cantidad = document.getElementById('cantidad').value;
        const precio = document.getElementById('precio').value;
        
        let errores = [];
        
        if (!tipo) {
            errores.push('Debe seleccionar un tipo de producto');
        }
        
        if (!nombre) {
            errores.push('El nombre del producto es requerido');
        }
        
        if (!cantidad || cantidad < 0) {
            errores.push('La cantidad debe ser mayor o igual a 0');
        }
        
        if (!precio || precio <= 0) {
            errores.push('El precio debe ser mayor a 0');
        }
        
        // Validación específica para HDD
        if (tipo === 'hdd') {
            const vidaUtil = document.getElementById('vida_util').value;
            if (vidaUtil && (vidaUtil < 0 || vidaUtil > 100)) {
                errores.push('La vida útil debe estar entre 0 y 100%');
            }
        }
        
        if (errores.length > 0) {
            e.preventDefault();
            showNotification('Por favor corrija los siguientes errores:\n\n' + errores.join('\n'), 'warning');
        }
    });
    
    // Auto-formatear precio
    document.getElementById('precio').addEventListener('blur', function() {
        const valor = parseFloat(this.value);
        if (!isNaN(valor)) {
            this.value = valor.toFixed(2);
        }
    });
    
    // Resaltar cambios en cantidad
    const cantidadInput = document.getElementById('cantidad');
    const cantidadOriginal = cantidadInput.value;
    
    cantidadInput.addEventListener('input', function() {
        if (this.value != cantidadOriginal) {
            this.style.borderColor = '#ffa726';
            this.style.backgroundColor = '#fff3cd';
        } else {
            this.style.borderColor = '';
            this.style.backgroundColor = '';
        }
    });
}

async function confirmarEliminacion() {
    const confirmacion = confirm(
        '¿Está seguro de que desea eliminar este producto?\n\n' +
        'Esta acción no se puede deshacer y el producto será marcado como inactivo.'
    );
    
    if (!confirmacion) return;
    
    try {
        const response = await fetch('api/productos.php', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: productoId })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Producto eliminado correctamente', 'success');
            setTimeout(() => {
                window.location.href = 'inventario.php';
            }, 2000);
        } else {
            showNotification(result.message || 'Error al eliminar el producto', 'danger');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error de conexión', 'danger');
    }
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type}`;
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
        animation: slideInRight 0.3s ease-out;
        white-space: pre-line;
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

// Agregar estilos CSS para las animaciones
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
`;
document.head.appendChild(style);