// Reparaciones JavaScript
document.addEventListener('DOMContentLoaded', function() {
    initializeReparaciones();
});

function initializeReparaciones() {
    // Auto-submit del formulario de filtros
    const filtros = document.querySelectorAll('#estado');
    filtros.forEach(filtro => {
        filtro.addEventListener('change', function() {
            this.form.submit();
        });
    });
    
    // Buscar con Enter
    const buscarInput = document.getElementById('buscar');
    if (buscarInput) {
        buscarInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                this.form.submit();
            }
        });
    }
    
    // Eventos del modal de estado
    const nuevoEstadoSelect = document.getElementById('nuevo-estado');
    if (nuevoEstadoSelect) {
        nuevoEstadoSelect.addEventListener('change', function() {
            mostrarCamposSegunEstado(this.value);
        });
    }
}

function cambiarEstado(id, estadoActual) {
    document.getElementById('reparacion-id').value = id;
    
    // Configurar opciones según estado actual
    const select = document.getElementById('nuevo-estado');
    const opciones = select.querySelectorAll('option');
    
    // Habilitar todas las opciones primero
    opciones.forEach(option => {
        option.disabled = false;
        option.style.display = 'block';
    });
    
    // Lógica de estados permitidos
    switch(estadoActual) {
        case 'pendiente':
            // Puede ir a en_proceso
            break;
        case 'en_proceso':
            // Puede ir a finalizado o volver a pendiente
            break;
        case 'finalizado':
            // Puede ir a entregado o volver a en_proceso
            break;
        case 'entregado':
            // No puede cambiar (este caso no debería llegar aquí)
            break;
    }
    
    // Limpiar formulario
    document.getElementById('form-estado').reset();
    document.getElementById('reparacion-id').value = id;
    
    // Ocultar campos opcionales
    document.getElementById('grupo-diagnostico').style.display = 'none';
    document.getElementById('grupo-costo').style.display = 'none';
    
    // Mostrar modal
    document.getElementById('modal-estado').style.display = 'block';
}

function mostrarCamposSegunEstado(estado) {
    const grupoDiagnostico = document.getElementById('grupo-diagnostico');
    const grupoCosto = document.getElementById('grupo-costo');
    
    // Ocultar todos los campos primero
    grupoDiagnostico.style.display = 'none';
    grupoCosto.style.display = 'none';
    
    // Mostrar campos según el estado
    switch(estado) {
        case 'en_proceso':
            grupoDiagnostico.style.display = 'block';
            break;
        case 'finalizado':
            grupoDiagnostico.style.display = 'block';
            grupoCosto.style.display = 'block';
            break;
        case 'entregado':
            // No necesita campos adicionales
            break;
    }
}

function cerrarModalEstado() {
    document.getElementById('modal-estado').style.display = 'none';
}

async function confirmarCambioEstado() {
    const form = document.getElementById('form-estado');
    const formData = new FormData(form);
    
    const id = document.getElementById('reparacion-id').value;
    const nuevoEstado = document.getElementById('nuevo-estado').value;
    const diagnostico = document.getElementById('diagnostico').value;
    const costo = document.getElementById('costo').value;
    const notas = document.getElementById('notas').value;
    
    if (!nuevoEstado) {
        showNotification('Seleccione un estado', 'warning');
        return;
    }
    
    // Validaciones según el estado
    if (nuevoEstado === 'finalizado' && !diagnostico.trim()) {
        showNotification('El diagnóstico es requerido para finalizar la reparación', 'warning');
        return;
    }
    
    const btnConfirmar = document.querySelector('#modal-estado .btn-success');
    const originalText = btnConfirmar.innerHTML;
    
    btnConfirmar.innerHTML = '<div class="loading"></div> Actualizando...';
    btnConfirmar.disabled = true;
    
    try {
        const response = await fetch('api/reparaciones.php', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                id: parseInt(id),
                action: 'cambiar_estado',
                estado: nuevoEstado,
                diagnostico: diagnostico,
                costo: costo ? parseFloat(costo) : 0,
                notas: notas
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Estado actualizado correctamente', 'success');
            cerrarModalEstado();
            
            // Recargar página después de un momento
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showNotification(result.message || 'Error al actualizar el estado', 'danger');
        }
        
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error de conexión', 'danger');
    } finally {
        btnConfirmar.innerHTML = originalText;
        btnConfirmar.disabled = false;
    }
}

async function exportarReparaciones() {
    showLoading('Generando archivo Excel...');
    
    try {
        const response = await fetch('api/exportar.php?tipo=reparaciones', {
            method: 'GET'
        });
        
        if (response.ok) {
            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `reparaciones_${new Date().toISOString().split('T')[0]}.xlsx`;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
            
            showNotification('Archivo Excel descargado correctamente', 'success');
        } else {
            showNotification('Error al generar el archivo Excel', 'danger');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error de conexión', 'danger');
    } finally {
        hideLoading();
    }
}

function imprimirOrden(id) {
    // Abrir ventana de impresión de orden de reparación
    window.open(`imprimir_orden.php?id=${id}`, '_blank', 'width=800,height=600');
}

async function eliminarReparacion(id) {
    if (!confirm('¿Está seguro de eliminar esta reparación? Esta acción no se puede deshacer.')) {
        return;
    }
    
    try {
        const response = await fetch('api/reparaciones.php', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: id })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Reparación eliminada correctamente', 'success');
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showNotification(result.message || 'Error al eliminar la reparación', 'danger');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error de conexión', 'danger');
    }
}

// Funciones de utilidad
function showLoading(message = 'Cargando...') {
    const overlay = document.createElement('div');
    overlay.id = 'loading-overlay';
    overlay.innerHTML = `
        <div class="loading-content">
            <div class="loading-spinner"></div>
            <p>${message}</p>
        </div>
    `;
    overlay.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.7);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10000;
        backdrop-filter: blur(5px);
    `;
    
    const content = overlay.querySelector('.loading-content');
    content.style.cssText = `
        background: white;
        padding: 2rem;
        border-radius: 12px;
        text-align: center;
        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
    `;
    
    const spinner = overlay.querySelector('.loading-spinner');
    spinner.style.cssText = `
        width: 40px;
        height: 40px;
        border: 4px solid #f3f3f3;
        border-top: 4px solid #42a5f5;
        border-radius: 50%;
        animation: spin 1s linear infinite;
        margin: 0 auto 1rem auto;
    `;
    
    document.body.appendChild(overlay);
}

function hideLoading() {
    const overlay = document.getElementById('loading-overlay');
    if (overlay) {
        overlay.remove();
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

// Cerrar modal al hacer clic fuera
window.onclick = function(event) {
    const modal = document.getElementById('modal-estado');
    if (event.target === modal) {
        cerrarModalEstado();
    }
}

// Atajos de teclado
document.addEventListener('keydown', function(e) {
    // Escape para cerrar modal
    if (e.key === 'Escape') {
        cerrarModalEstado();
    }
});

// Agregar estilos CSS para las animaciones
const style = document.createElement('style');
style.textContent = `
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    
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
    
    .loading {
        display: inline-block;
        width: 16px;
        height: 16px;
        border: 2px solid rgba(255,255,255,.3);
        border-radius: 50%;
        border-top-color: #fff;
        animation: spin 1s ease-in-out infinite;
    }
`;
document.head.appendChild(style);