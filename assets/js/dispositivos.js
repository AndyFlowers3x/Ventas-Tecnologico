// Dispositivos JavaScript
document.addEventListener('DOMContentLoaded', function() {
    initializeDispositivos();
});

function initializeDispositivos() {
    // Auto-submit del formulario de filtros
    const filtros = document.querySelectorAll('#tipo, #disponibilidad');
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
}

async function cambiarDisponibilidad(id) {
    const opciones = [
        { value: 'vendido', label: 'Marcar como Vendido', icon: 'handshake', color: 'success' },
        { value: 'reservado', label: 'Marcar como Reservado', icon: 'bookmark', color: 'warning' },
        { value: 'reparacion', label: 'Enviar a Reparación', icon: 'tools', color: 'info' }
    ];
    
    let html = '<div class="disponibilidad-opciones">';
    opciones.forEach(opcion => {
        html += `
            <button class="btn btn-${opcion.color} opcion-disponibilidad" 
                    onclick="confirmarCambioDisponibilidad(${id}, '${opcion.value}')">
                <i class="fas fa-${opcion.icon}"></i> ${opcion.label}
            </button>
        `;
    });
    html += '</div>';
    
    showModal('Cambiar Disponibilidad', html);
}

async function confirmarCambioDisponibilidad(id, nuevaDisponibilidad) {
    try {
        const response = await fetch('api/dispositivos.php', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                id: id,
                action: 'cambiar_disponibilidad',
                disponibilidad: nuevaDisponibilidad
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Disponibilidad actualizada correctamente', 'success');
            closeModal();
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showNotification(result.message || 'Error al actualizar la disponibilidad', 'danger');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error de conexión', 'danger');
    }
}

async function eliminarDispositivo(id) {
    if (!confirm('¿Está seguro de eliminar este dispositivo? Esta acción no se puede deshacer.')) {
        return;
    }
    
    try {
        const response = await fetch('api/dispositivos.php', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: id })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Dispositivo eliminado correctamente', 'success');
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showNotification(result.message || 'Error al eliminar el dispositivo', 'danger');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error de conexión', 'danger');
    }
}

function verDetalles(id) {
    window.location.href = `ver_dispositivo.php?id=${id}`;
}

function editarDispositivo(id) {
    window.location.href = `editar_dispositivo.php?id=${id}`;
}

// Funciones de utilidad
function showModal(title, content) {
    const modal = document.createElement('div');
    modal.className = 'modal-overlay';
    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h3>${title}</h3>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                ${content}
            </div>
        </div>
    `;
    
    modal.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10000;
        backdrop-filter: blur(5px);
    `;
    
    document.body.appendChild(modal);
    window.currentModal = modal;
}

function closeModal() {
    if (window.currentModal) {
        window.currentModal.remove();
        window.currentModal = null;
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
    if (event.target.classList.contains('modal-overlay')) {
        closeModal();
    }
}

// Agregar estilos CSS
const style = document.createElement('style');
style.textContent = `
    .modal-content {
        background: white;
        border-radius: 12px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        max-width: 500px;
        width: 90%;
        animation: slideInUp 0.3s ease-out;
    }
    
    .modal-header {
        padding: 1.5rem 2rem;
        background: linear-gradient(135deg, #1a1a2e, #16213e);
        color: white;
        border-radius: 12px 12px 0 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .modal-header h3 {
        margin: 0;
        font-size: 1.2rem;
    }
    
    .modal-close {
        background: none;
        border: none;
        color: white;
        font-size: 1.5rem;
        cursor: pointer;
        padding: 0;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        transition: all 0.2s ease;
    }
    
    .modal-close:hover {
        background: rgba(255,255,255,0.1);
    }
    
    .modal-body {
        padding: 2rem;
    }
    
    .disponibilidad-opciones {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
    
    .opcion-disponibilidad {
        padding: 1rem;
        text-align: left;
        border-radius: 8px;
        transition: all 0.2s ease;
    }
    
    .opcion-disponibilidad:hover {
        transform: translateY(-2px);
    }
    
    @keyframes slideInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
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
`;
document.head.appendChild(style);