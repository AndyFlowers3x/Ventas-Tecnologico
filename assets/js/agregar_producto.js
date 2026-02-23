// Agregar Producto JavaScript
document.addEventListener('DOMContentLoaded', function() {
    initializeProductForm();
});

function initializeProductForm() {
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
        
        // Actualizar nombre sugerido
        actualizarNombreSugerido();
    });
    
    // Actualizar nombre cuando cambie la capacidad
    document.addEventListener('change', function(e) {
        if (e.target.name === 'capacidad') {
            actualizarNombreSugerido();
        }
    });
    
    // Inicializar con el tipo actual si existe
    if (tipoSelect.value) {
        tipoSelect.dispatchEvent(new Event('change'));
    }
}

function actualizarNombreSugerido() {
    const tipo = document.getElementById('tipo').value;
    const nombreInput = document.getElementById('nombre');
    
    // Solo sugerir si el campo está vacío
    if (nombreInput.value.trim() !== '') {
        return;
    }
    
    let nombreSugerido = '';
    let capacidad = '';
    
    switch(tipo) {
        case 'ram':
            capacidad = document.getElementById('capacidad-ram')?.value || '';
            if (capacidad) {
                nombreSugerido = `Memoria RAM DDR4 ${capacidad}`;
            }
            break;
        case 'ssd_sata':
            capacidad = document.getElementById('capacidad-ssd')?.value || '';
            if (capacidad) {
                nombreSugerido = `SSD SATA ${capacidad}`;
            }
            break;
        case 'nvme_m2':
            capacidad = document.getElementById('capacidad-nvme')?.value || '';
            if (capacidad) {
                nombreSugerido = `NVMe M.2 ${capacidad}`;
            }
            break;
        case 'hdd':
            capacidad = document.getElementById('capacidad-hdd')?.value || '';
            if (capacidad) {
                nombreSugerido = `HDD ${capacidad}`;
            }
            break;
    }
    
    if (nombreSugerido) {
        nombreInput.value = nombreSugerido;
    }
}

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
        alert('Por favor corrija los siguientes errores:\n\n' + errores.join('\n'));
    }
});

// Auto-formatear precio
document.getElementById('precio').addEventListener('blur', function() {
    const valor = parseFloat(this.value);
    if (!isNaN(valor)) {
        this.value = valor.toFixed(2);
    }
});