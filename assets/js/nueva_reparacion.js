// Nueva Reparación JavaScript
document.addEventListener('DOMContentLoaded', function() {
    initializeReparacionForm();
});

function initializeReparacionForm() {
    // Validación en tiempo real
    const form = document.getElementById('reparacion-form');
    const requiredFields = form.querySelectorAll('[required]');
    
    requiredFields.forEach(field => {
        field.addEventListener('blur', validateField);
        field.addEventListener('input', clearFieldError);
    });
    
    // Formatear teléfono automáticamente
    const telefonoInput = document.getElementById('cliente_telefono');
    telefonoInput.addEventListener('input', formatTelefono);
    
    // Auto-completar equipo basado en dispositivos existentes
    const equipoInput = document.getElementById('equipo');
    equipoInput.addEventListener('input', debounce(autoCompleteEquipo, 300));
    
    // Calcular tiempo estimado basado en problema
    const problemaInput = document.getElementById('problema_reportado');
    problemaInput.addEventListener('blur', sugerirTiempoEstimado);
    
    // Validación del formulario antes de enviar
    form.addEventListener('submit', validateForm);
}

function validateField(event) {
    const field = event.target;
    const value = field.value.trim();
    
    // Limpiar errores previos
    clearFieldError(event);
    
    if (field.hasAttribute('required') && !value) {
        showFieldError(field, 'Este campo es requerido');
        return false;
    }
    
    // Validaciones específicas
    switch(field.type) {
        case 'tel':
            if (value && !isValidPhone(value)) {
                showFieldError(field, 'Formato de teléfono inválido');
                return false;
            }
            break;
        case 'number':
            const min = parseFloat(field.getAttribute('min'));
            const max = parseFloat(field.getAttribute('max'));
            const numValue = parseFloat(value);
            
            if (value && (numValue < min || numValue > max)) {
                showFieldError(field, `Valor debe estar entre ${min} y ${max}`);
                return false;
            }
            break;
    }
    
    return true;
}

function clearFieldError(event) {
    const field = event.target;
    const errorElement = field.parentElement.querySelector('.field-error');
    if (errorElement) {
        errorElement.remove();
    }
    field.classList.remove('error');
}

function showFieldError(field, message) {
    field.classList.add('error');
    
    const errorElement = document.createElement('div');
    errorElement.className = 'field-error';
    errorElement.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
    
    field.parentElement.appendChild(errorElement);
}

function formatTelefono(event) {
    let value = event.target.value.replace(/\D/g, '');
    
    if (value.length >= 10) {
        // Formato: XXX-XXX-XXXX
        value = value.replace(/(\d{3})(\d{3})(\d{4})/, '$1-$2-$3');
    } else if (value.length >= 6) {
        // Formato: XXX-XXX-X...
        value = value.replace(/(\d{3})(\d{3})(\d+)/, '$1-$2-$3');
    } else if (value.length >= 3) {
        // Formato: XXX-X...
        value = value.replace(/(\d{3})(\d+)/, '$1-$2');
    }
    
    event.target.value = value;
}

function isValidPhone(phone) {
    // Acepta formatos: XXX-XXX-XXXX, XXXXXXXXXX, +52XXXXXXXXXX
    const phoneRegex = /^(\+52)?[\s-]?(\d{3})[\s-]?(\d{3})[\s-]?(\d{4})$/;
    return phoneRegex.test(phone.replace(/\s/g, ''));
}

async function autoCompleteEquipo(event) {
    const query = event.target.value.trim();
    
    if (query.length < 3) {
        hideAutoComplete();
        return;
    }
    
    try {
        const response = await fetch(`api/dispositivos.php?search=${encodeURIComponent(query)}`);
        const result = await response.json();
        
        if (result.success && result.data.length > 0) {
            showAutoComplete(event.target, result.data);
        } else {
            hideAutoComplete();
        }
    } catch (error) {
        console.error('Error en autocompletado:', error);
        hideAutoComplete();
    }
}

function showAutoComplete(input, dispositivos) {
    hideAutoComplete(); // Limpiar anterior
    
    const container = document.createElement('div');
    container.className = 'autocomplete-container';
    
    dispositivos.slice(0, 5).forEach(dispositivo => {
        const item = document.createElement('div');
        item.className = 'autocomplete-item';
        item.innerHTML = `
            <strong>${dispositivo.nombre}</strong>
            <small>${dispositivo.marca} ${dispositivo.modelo}</small>
        `;
        
        item.addEventListener('click', () => {
            input.value = dispositivo.nombre;
            hideAutoComplete();
        });
        
        container.appendChild(item);
    });
    
    input.parentElement.appendChild(container);
    input.parentElement.style.position = 'relative';
}

function hideAutoComplete() {
    const existing = document.querySelector('.autocomplete-container');
    if (existing) {
        existing.remove();
    }
}

function sugerirTiempoEstimado() {
    const problema = document.getElementById('problema_reportado').value.toLowerCase();
    const tiempoInput = document.getElementById('tiempo_estimado_horas');
    
    if (tiempoInput.value) return; // No sobrescribir si ya hay valor
    
    let tiempoSugerido = 2; // Default
    
    // Sugerencias basadas en palabras clave
    if (problema.includes('no enciende') || problema.includes('pantalla negra')) {
        tiempoSugerido = 3;
    } else if (problema.includes('lento') || problema.includes('virus')) {
        tiempoSugerido = 4;
    } else if (problema.includes('pantalla') || problema.includes('display')) {
        tiempoSugerido = 6;
    } else if (problema.includes('teclado') || problema.includes('touchpad')) {
        tiempoSugerido = 2;
    } else if (problema.includes('sobrecalentamiento') || problema.includes('ventilador')) {
        tiempoSugerido = 3;
    } else if (problema.includes('formateo') || problema.includes('reinstalar')) {
        tiempoSugerido = 8;
    }
    
    tiempoInput.value = tiempoSugerido;
    
    // Mostrar sugerencia visual
    showNotification(`Tiempo estimado sugerido: ${tiempoSugerido} horas`, 'info', 3000);
}

function validateForm(event) {
    const form = event.target;
    const requiredFields = form.querySelectorAll('[required]');
    let isValid = true;
    
    // Validar todos los campos requeridos
    requiredFields.forEach(field => {
        if (!validateField({ target: field })) {
            isValid = false;
        }
    });
    
    // Validaciones adicionales
    const clienteNombre = document.getElementById('cliente_nombre').value.trim();
    const clienteTelefono = document.getElementById('cliente_telefono').value.trim();
    const equipo = document.getElementById('equipo').value.trim();
    const problema = document.getElementById('problema_reportado').value.trim();
    
    if (clienteNombre.length < 2) {
        showFieldError(document.getElementById('cliente_nombre'), 'El nombre debe tener al menos 2 caracteres');
        isValid = false;
    }
    
    if (!isValidPhone(clienteTelefono)) {
        showFieldError(document.getElementById('cliente_telefono'), 'Formato de teléfono inválido');
        isValid = false;
    }
    
    if (equipo.length < 5) {
        showFieldError(document.getElementById('equipo'), 'Especifica mejor el equipo (mínimo 5 caracteres)');
        isValid = false;
    }
    
    if (problema.length < 10) {
        showFieldError(document.getElementById('problema_reportado'), 'Describe mejor el problema (mínimo 10 caracteres)');
        isValid = false;
    }
    
    if (!isValid) {
        event.preventDefault();
        showNotification('Por favor corrige los errores en el formulario', 'warning');
        
        // Scroll al primer error
        const firstError = form.querySelector('.error');
        if (firstError) {
            firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }
}

// Función debounce para optimizar las búsquedas
function debounce(func, wait) {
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

function showNotification(message, type = 'info', duration = 5000) {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas fa-${getIconForType(type)}"></i>
            <span>${message}</span>
            <button class="notification-close" onclick="this.parentElement.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        min-width: 320px;
        max-width: 500px;
        animation: slideInRight 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        margin-bottom: 10px;
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        if (notification.parentElement) {
            notification.style.animation = 'slideOutRight 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.remove();
                }
            }, 300);
        }
    }, duration);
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
    .field-error {
        color: var(--danger-color);
        font-size: 0.8rem;
        margin-top: 0.25rem;
        display: flex;
        align-items: center;
        gap: 0.25rem;
    }
    
    .form-control.error {
        border-color: var(--danger-color);
        box-shadow: 0 0 0 2px rgba(239, 83, 80, 0.1);
    }
    
    .autocomplete-container {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: white;
        border: 1px solid var(--border-color);
        border-radius: var(--border-radius-sm);
        box-shadow: var(--shadow);
        z-index: 1000;
        max-height: 200px;
        overflow-y: auto;
    }
    
    .autocomplete-item {
        padding: 1rem;
        cursor: pointer;
        border-bottom: 1px solid #f1f3f4;
        transition: var(--transition);
    }
    
    .autocomplete-item:hover {
        background: #f8f9fa;
    }
    
    .autocomplete-item:last-child {
        border-bottom: none;
    }
    
    .autocomplete-item strong {
        display: block;
        color: var(--primary-color);
        margin-bottom: 0.25rem;
    }
    
    .autocomplete-item small {
        color: var(--text-muted);
    }
    
    .notification {
        background: white;
        border-radius: 12px;
        box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        border-left: 4px solid;
        overflow: hidden;
    }
    
    .notification-success { border-left-color: #00d4aa; }
    .notification-danger { border-left-color: #ef5350; }
    .notification-warning { border-left-color: #ffa726; }
    .notification-info { border-left-color: #42a5f5; }
    
    .notification-content {
        padding: 1rem 1.5rem;
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    
    .notification-content i {
        font-size: 1.2rem;
    }
    
    .notification-success .notification-content i { color: #00d4aa; }
    .notification-danger .notification-content i { color: #ef5350; }
    .notification-warning .notification-content i { color: #ffa726; }
    .notification-info .notification-content i { color: #42a5f5; }
    
    .notification-content span {
        flex: 1;
        font-weight: 500;
    }
    
    .notification-close {
        background: none;
        border: none;
        color: #6c757d;
        cursor: pointer;
        padding: 0.25rem;
        border-radius: 4px;
        transition: all 0.2s ease;
    }
    
    .notification-close:hover {
        background: #f8f9fa;
        color: #495057;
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