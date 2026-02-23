// Nueva Venta JavaScript
let carrito = [];
let productos = [];

document.addEventListener('DOMContentLoaded', function() {
    initializeVenta();
    cargarProductos();
});

function initializeVenta() {
    // Búsqueda de productos
    const buscarInput = document.getElementById('buscar-producto');
    buscarInput.addEventListener('input', filtrarProductos);
    
    // Eventos del cliente
    document.getElementById('cliente-nombre').addEventListener('input', actualizarResumen);
    document.getElementById('cliente-telefono').addEventListener('input', actualizarResumen);
}

function cargarProductos() {
    // Los productos ya están cargados desde PHP
    productos = Array.from(document.querySelectorAll('.producto-card')).map(card => ({
        id: parseInt(card.dataset.id),
        nombre: card.dataset.nombre,
        precio: parseFloat(card.dataset.precio),
        stock: parseInt(card.dataset.stock)
    }));
}

function filtrarProductos() {
    const busqueda = document.getElementById('buscar-producto').value.toLowerCase();
    const productosCards = document.querySelectorAll('.producto-card');
    
    productosCards.forEach(card => {
        const nombre = card.dataset.nombre.toLowerCase();
        const visible = nombre.includes(busqueda);
        card.style.display = visible ? 'block' : 'none';
    });
}

function agregarProducto(id) {
    const producto = productos.find(p => p.id === id);
    if (!producto) return;
    
    // Verificar si ya está en el carrito
    const itemExistente = carrito.find(item => item.id === id);
    
    if (itemExistente) {
        if (itemExistente.cantidad < producto.stock) {
            itemExistente.cantidad++;
            actualizarItemCarrito(id);
        } else {
            showNotification('No hay suficiente stock disponible', 'warning');
        }
    } else {
        carrito.push({
            id: producto.id,
            nombre: producto.nombre,
            precio: producto.precio,
            cantidad: 1,
            stock: producto.stock
        });
        renderizarCarrito();
    }
    
    actualizarTotales();
    actualizarBotones();
}

function renderizarCarrito() {
    const carritoContainer = document.getElementById('carrito-items');
    
    if (carrito.length === 0) {
        carritoContainer.innerHTML = `
            <div class="carrito-vacio">
                <i class="fas fa-shopping-cart"></i>
                <p>No hay productos en el carrito</p>
                <small>Selecciona productos del panel izquierdo</small>
            </div>
        `;
        return;
    }
    
    carritoContainer.innerHTML = carrito.map(item => `
        <div class="carrito-item" data-id="${item.id}">
            <div class="item-info">
                <h5>${item.nombre}</h5>
                <small>$${item.precio.toFixed(2)} c/u - Stock: ${item.stock}</small>
            </div>
            <div class="item-controls">
                <div class="cantidad-control">
                    <button onclick="cambiarCantidad(${item.id}, -1)">
                        <i class="fas fa-minus"></i>
                    </button>
                    <input type="number" value="${item.cantidad}" min="1" max="${item.stock}" 
                           onchange="setCantidad(${item.id}, this.value)">
                    <button onclick="cambiarCantidad(${item.id}, 1)">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
                <div class="item-precio">
                    $${(item.precio * item.cantidad).toFixed(2)}
                </div>
                <button class="btn-eliminar" onclick="eliminarItem(${item.id})">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>
    `).join('');
}

function actualizarItemCarrito(id) {
    const item = carrito.find(item => item.id === id);
    if (!item) return;
    
    const itemElement = document.querySelector(`[data-id="${id}"]`);
    if (itemElement) {
        const cantidadInput = itemElement.querySelector('input[type="number"]');
        const precioElement = itemElement.querySelector('.item-precio');
        
        cantidadInput.value = item.cantidad;
        precioElement.textContent = `$${(item.precio * item.cantidad).toFixed(2)}`;
    }
}

function cambiarCantidad(id, cambio) {
    const item = carrito.find(item => item.id === id);
    if (!item) return;
    
    const nuevaCantidad = item.cantidad + cambio;
    
    if (nuevaCantidad <= 0) {
        eliminarItem(id);
        return;
    }
    
    if (nuevaCantidad > item.stock) {
        showNotification('No hay suficiente stock disponible', 'warning');
        return;
    }
    
    item.cantidad = nuevaCantidad;
    actualizarItemCarrito(id);
    actualizarTotales();
}

function setCantidad(id, cantidad) {
    const item = carrito.find(item => item.id === id);
    if (!item) return;
    
    cantidad = parseInt(cantidad);
    
    if (cantidad <= 0) {
        eliminarItem(id);
        return;
    }
    
    if (cantidad > item.stock) {
        showNotification('No hay suficiente stock disponible', 'warning');
        // Restaurar valor anterior
        actualizarItemCarrito(id);
        return;
    }
    
    item.cantidad = cantidad;
    actualizarItemCarrito(id);
    actualizarTotales();
}

function eliminarItem(id) {
    carrito = carrito.filter(item => item.id !== id);
    renderizarCarrito();
    actualizarTotales();
    actualizarBotones();
}

function limpiarCarrito() {
    if (carrito.length === 0) return;
    
    if (confirm('¿Está seguro de limpiar el carrito?')) {
        carrito = [];
        renderizarCarrito();
        actualizarTotales();
        actualizarBotones();
        showNotification('Carrito limpiado', 'info');
    }
}

function actualizarTotales() {
    const subtotal = carrito.reduce((total, item) => total + (item.precio * item.cantidad), 0);
    const total = subtotal; // Aquí se pueden agregar impuestos o descuentos
    
    document.getElementById('subtotal').textContent = `$${subtotal.toFixed(2)}`;
    document.getElementById('total').textContent = `$${total.toFixed(2)}`;
}

function actualizarBotones() {
    const btnProcesar = document.getElementById('btn-procesar');
    btnProcesar.disabled = carrito.length === 0;
}

function actualizarResumen() {
    // Esta función se puede usar para mostrar un resumen en tiempo real
}

function procesarVenta() {
    if (carrito.length === 0) {
        showNotification('Agregue productos al carrito', 'warning');
        return;
    }
    
    // Mostrar modal de confirmación
    mostrarModalConfirmacion();
}

function mostrarModalConfirmacion() {
    const modal = document.getElementById('modal-confirmacion');
    const resumen = document.getElementById('resumen-venta');
    
    const clienteNombre = document.getElementById('cliente-nombre').value || 'Cliente General';
    const clienteTelefono = document.getElementById('cliente-telefono').value || 'No especificado';
    const total = carrito.reduce((total, item) => total + (item.precio * item.cantidad), 0);
    
    resumen.innerHTML = `
        <div class="resumen-cliente">
            <strong>Cliente:</strong> ${clienteNombre}<br>
            <strong>Teléfono:</strong> ${clienteTelefono}
        </div>
        <div class="resumen-productos">
            <strong>Productos:</strong>
            <ul>
                ${carrito.map(item => `
                    <li>${item.nombre} x${item.cantidad} = $${(item.precio * item.cantidad).toFixed(2)}</li>
                `).join('')}
            </ul>
        </div>
        <div class="resumen-total">
            <strong>Total: $${total.toFixed(2)}</strong>
        </div>
    `;
    
    modal.style.display = 'block';
}

function cerrarModal() {
    document.getElementById('modal-confirmacion').style.display = 'none';
}

async function confirmarVenta() {
    const btnConfirmar = document.querySelector('#modal-confirmacion .btn-success');
    const originalText = btnConfirmar.innerHTML;
    
    btnConfirmar.innerHTML = '<div class="loading"></div> Procesando...';
    btnConfirmar.disabled = true;
    
    try {
        const ventaData = {
            cliente_nombre: document.getElementById('cliente-nombre').value || 'Cliente General',
            cliente_telefono: document.getElementById('cliente-telefono').value || null,
            productos: carrito.map(item => ({
                id: item.id,
                nombre: item.nombre,
                cantidad: item.cantidad,
                precio_unitario: item.precio
            }))
        };
        
        const response = await fetch('api/ventas.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(ventaData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Venta procesada correctamente', 'success');
            cerrarModal();
            
            // Preguntar si desea imprimir factura
            if (confirm('¿Desea imprimir la factura?')) {
                window.open(`imprimir_factura.php?id=${result.venta_id}`, '_blank');
            }
            
            // Limpiar formulario
            setTimeout(() => {
                carrito = [];
                renderizarCarrito();
                actualizarTotales();
                actualizarBotones();
                document.getElementById('cliente-nombre').value = '';
                document.getElementById('cliente-telefono').value = '';
            }, 2000);
            
        } else {
            showNotification(result.message || 'Error al procesar la venta', 'danger');
        }
        
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error de conexión', 'danger');
    } finally {
        btnConfirmar.innerHTML = originalText;
        btnConfirmar.disabled = false;
    }
}

function guardarBorrador() {
    if (carrito.length === 0) {
        showNotification('No hay productos para guardar', 'warning');
        return;
    }
    
    const borrador = {
        cliente_nombre: document.getElementById('cliente-nombre').value,
        cliente_telefono: document.getElementById('cliente-telefono').value,
        productos: carrito,
        fecha: new Date().toISOString()
    };
    
    localStorage.setItem('borrador_venta', JSON.stringify(borrador));
    showNotification('Borrador guardado correctamente', 'success');
}

function cargarBorrador() {
    const borrador = localStorage.getItem('borrador_venta');
    if (!borrador) return;
    
    try {
        const data = JSON.parse(borrador);
        
        document.getElementById('cliente-nombre').value = data.cliente_nombre || '';
        document.getElementById('cliente-telefono').value = data.cliente_telefono || '';
        
        carrito = data.productos || [];
        renderizarCarrito();
        actualizarTotales();
        actualizarBotones();
        
        showNotification('Borrador cargado', 'info');
        
    } catch (error) {
        console.error('Error cargando borrador:', error);
    }
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${getIconForType(type)}"></i>
        ${message}
    `;
    
    // Estilos para la notificación flotante
    notification.style.position = 'fixed';
    notification.style.top = '20px';
    notification.style.right = '20px';
    notification.style.zIndex = '9999';
    notification.style.minWidth = '300px';
    notification.style.animation = 'slideInRight 0.3s ease-out';
    
    document.body.appendChild(notification);
    
    // Remover después de 5 segundos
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
    const modal = document.getElementById('modal-confirmacion');
    if (event.target === modal) {
        cerrarModal();
    }
}

// Atajos de teclado
document.addEventListener('keydown', function(e) {
    // Ctrl + Enter para procesar venta
    if (e.ctrlKey && e.key === 'Enter') {
        e.preventDefault();
        procesarVenta();
    }
    
    // Escape para cerrar modal
    if (e.key === 'Escape') {
        cerrarModal();
    }
    
    // Ctrl + S para guardar borrador
    if (e.ctrlKey && e.key === 's') {
        e.preventDefault();
        guardarBorrador();
    }
});

// Cargar borrador al iniciar si existe
window.addEventListener('load', function() {
    if (localStorage.getItem('borrador_venta')) {
        if (confirm('Se encontró un borrador guardado. ¿Desea cargarlo?')) {
            cargarBorrador();
        }
    }
});

// Agregar estilos CSS para las animaciones
const style = document.createElement('style');
style.textContent = `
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