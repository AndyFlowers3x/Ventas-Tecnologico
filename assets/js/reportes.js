// Reportes JavaScript
let ventasChart = null;

document.addEventListener('DOMContentLoaded', function() {
    initializeReportes();
});

function initializeReportes() {
    // Inicializar gráfico de ventas si hay datos
    if (typeof ventasData !== 'undefined') {
        initializeVentasChart();
    }
}

function initializeVentasChart() {
    const ctx = document.getElementById('ventas-chart');
    if (!ctx) return;
    
    // Preparar datos para el gráfico
    const labels = ventasData.map(item => {
        const fecha = new Date(item.fecha);
        return fecha.toLocaleDateString('es-ES', { month: 'short', day: 'numeric' });
    }).reverse();
    
    const data = ventasData.map(item => parseFloat(item.total_dia)).reverse();
    
    ventasChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Ventas Diarias',
                data: data,
                borderColor: '#42a5f5',
                backgroundColor: 'rgba(66, 165, 245, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#42a5f5',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 6,
                pointHoverRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(0,0,0,0.8)',
                    titleColor: '#ffffff',
                    bodyColor: '#ffffff',
                    borderColor: '#42a5f5',
                    borderWidth: 1,
                    callbacks: {
                        label: function(context) {
                            return 'Ventas: $' + context.parsed.y.toLocaleString('es-ES', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            });
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    },
                    ticks: {
                        callback: function(value) {
                            return '$' + value.toLocaleString('es-ES');
                        }
                    }
                },
                x: {
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            }
        }
    });
}

async function generarReporte() {
    const fechaInicio = document.getElementById('fecha-inicio').value;
    const fechaFin = document.getElementById('fecha-fin').value;
    const tipoReporte = document.getElementById('tipo-reporte').value;
    
    if (!fechaInicio || !fechaFin) {
        showNotification('Seleccione las fechas para el reporte', 'warning');
        return;
    }
    
    if (new Date(fechaInicio) > new Date(fechaFin)) {
        showNotification('La fecha de inicio debe ser menor a la fecha fin', 'warning');
        return;
    }
    
    showLoading('Generando reporte...');
    
    try {
        const response = await fetch(`api/reportes.php?tipo=${tipoReporte}&fecha_inicio=${fechaInicio}&fecha_fin=${fechaFin}`);
        const result = await response.json();
        
        if (result.success) {
            mostrarReporteDinamico(result.data, tipoReporte, fechaInicio, fechaFin);
        } else {
            showNotification(result.message || 'Error al generar el reporte', 'danger');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error de conexión', 'danger');
    } finally {
        hideLoading();
    }
}

function mostrarReporteDinamico(data, tipo, fechaInicio, fechaFin) {
    const reporteCard = document.getElementById('reporte-dinamico');
    const contenido = document.getElementById('contenido-reporte-dinamico');
    
    let html = '';
    
    switch (tipo) {
        case 'ventas':
            html = generarTablaVentas(data);
            break;
        case 'productos':
            html = generarTablaProductos(data);
            break;
        case 'inventario':
            html = generarTablaInventario(data);
            break;
        case 'movimientos':
            html = generarTablaMovimientos(data);
            break;
    }
    
    contenido.innerHTML = `
        <div class="reporte-info">
            <p><strong>Período:</strong> ${formatDate(fechaInicio)} - ${formatDate(fechaFin)}</p>
            <p><strong>Tipo:</strong> ${getTipoReporteNombre(tipo)}</p>
            <p><strong>Registros encontrados:</strong> ${data.length}</p>
        </div>
        ${html}
    `;
    
    reporteCard.style.display = 'block';
    reporteCard.scrollIntoView({ behavior: 'smooth' });
}

function generarTablaVentas(ventas) {
    if (ventas.length === 0) {
        return '<p class="text-muted">No se encontraron ventas en el período seleccionado.</p>';
    }
    
    let total = 0;
    const filas = ventas.map(venta => {
        total += parseFloat(venta.total);
        return `
            <tr>
                <td>${venta.folio}</td>
                <td>${venta.cliente_nombre || 'Cliente General'}</td>
                <td>${venta.cliente_telefono || '-'}</td>
                <td class="text-success">$${parseFloat(venta.total).toFixed(2)}</td>
                <td>${formatDateTime(venta.fecha_venta)}</td>
                <td>${venta.atendido_por}</td>
            </tr>
        `;
    }).join('');
    
    return `
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Folio</th>
                        <th>Cliente</th>
                        <th>Teléfono</th>
                        <th>Total</th>
                        <th>Fecha</th>
                        <th>Atendido Por</th>
                    </tr>
                </thead>
                <tbody>
                    ${filas}
                </tbody>
                <tfoot>
                    <tr style="background: #f8f9fa; font-weight: bold;">
                        <td colspan="3">TOTAL</td>
                        <td class="text-success">$${total.toFixed(2)}</td>
                        <td colspan="2">${ventas.length} ventas</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    `;
}

function generarTablaProductos(productos) {
    if (productos.length === 0) {
        return '<p class="text-muted">No se encontraron productos vendidos en el período seleccionado.</p>';
    }
    
    const filas = productos.map(producto => `
        <tr>
            <td>${producto.producto_nombre}</td>
            <td>${producto.total_vendido}</td>
            <td class="text-success">$${parseFloat(producto.ingresos_generados).toFixed(2)}</td>
            <td>${producto.veces_vendido}</td>
            <td>$${parseFloat(producto.precio_promedio).toFixed(2)}</td>
        </tr>
    `).join('');
    
    return `
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Cantidad Vendida</th>
                        <th>Ingresos Generados</th>
                        <th>Veces Vendido</th>
                        <th>Precio Promedio</th>
                    </tr>
                </thead>
                <tbody>
                    ${filas}
                </tbody>
            </table>
        </div>
    `;
}

function generarTablaInventario(productos) {
    if (productos.length === 0) {
        return '<p class="text-muted">No se encontraron productos en el inventario.</p>';
    }
    
    const filas = productos.map(producto => `
        <tr>
            <td>${producto.nombre}</td>
            <td>${producto.categoria_nombre}</td>
            <td>${producto.capacidad || '-'}</td>
            <td>
                <span class="badge ${producto.cantidad < 5 ? 'badge-warning' : 'badge-success'}">
                    ${producto.cantidad}
                </span>
            </td>
            <td>$${parseFloat(producto.precio).toFixed(2)}</td>
            <td class="text-success">$${(producto.cantidad * producto.precio).toFixed(2)}</td>
            <td>
                <span class="badge badge-${producto.estado === 'nuevo' ? 'success' : 'warning'}">
                    ${producto.estado}
                </span>
            </td>
        </tr>
    `).join('');
    
    return `
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>Capacidad</th>
                        <th>Stock</th>
                        <th>Precio</th>
                        <th>Valor Total</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    ${filas}
                </tbody>
            </table>
        </div>
    `;
}

function generarTablaMovimientos(movimientos) {
    if (movimientos.length === 0) {
        return '<p class="text-muted">No se encontraron movimientos en el período seleccionado.</p>';
    }
    
    const filas = movimientos.map(mov => `
        <tr>
            <td>${formatDateTime(mov.fecha)}</td>
            <td>${mov.producto_nombre}</td>
            <td>
                <span class="badge badge-${mov.tipo === 'entrada' ? 'success' : mov.tipo === 'salida' ? 'danger' : 'info'}">
                    ${mov.tipo.toUpperCase()}
                </span>
            </td>
            <td>${mov.cantidad}</td>
            <td>${mov.cantidad_anterior}</td>
            <td>${mov.cantidad_nueva}</td>
            <td>${mov.motivo}</td>
            <td>${mov.usuario_nombre}</td>
        </tr>
    `).join('');
    
    return `
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Producto</th>
                        <th>Tipo</th>
                        <th>Cantidad</th>
                        <th>Stock Anterior</th>
                        <th>Stock Nuevo</th>
                        <th>Motivo</th>
                        <th>Usuario</th>
                    </tr>
                </thead>
                <tbody>
                    ${filas}
                </tbody>
            </table>
        </div>
    `;
}

function cerrarReporteDinamico() {
    document.getElementById('reporte-dinamico').style.display = 'none';
}

async function exportarExcel(tipo) {
    showLoading('Generando archivo Excel...');
    
    try {
        const response = await fetch(`api/exportar.php?tipo=${tipo}`, {
            method: 'GET'
        });
        
        if (response.ok) {
            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `${tipo}_${new Date().toISOString().split('T')[0]}.xlsx`;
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

async function exportarReporteDinamico() {
    const fechaInicio = document.getElementById('fecha-inicio').value;
    const fechaFin = document.getElementById('fecha-fin').value;
    const tipoReporte = document.getElementById('tipo-reporte').value;
    
    showLoading('Generando archivo Excel...');
    
    try {
        const response = await fetch(`api/exportar.php?tipo=${tipoReporte}&fecha_inicio=${fechaInicio}&fecha_fin=${fechaFin}`, {
            method: 'GET'
        });
        
        if (response.ok) {
            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `reporte_${tipoReporte}_${fechaInicio}_${fechaFin}.xlsx`;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
            
            showNotification('Reporte exportado correctamente', 'success');
        } else {
            showNotification('Error al exportar el reporte', 'danger');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error de conexión', 'danger');
    } finally {
        hideLoading();
    }
}

function exportarTabla(tableId) {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    // Convertir tabla a CSV
    let csv = '';
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        const cols = row.querySelectorAll('th, td');
        const rowData = Array.from(cols).map(col => {
            return '"' + col.textContent.replace(/"/g, '""') + '"';
        });
        csv += rowData.join(',') + '\n';
    });
    
    // Descargar CSV
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `${tableId}_${new Date().toISOString().split('T')[0]}.csv`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
    
    showNotification('Tabla exportada a CSV', 'success');
}

function exportarGrafico(chartId) {
    const canvas = document.getElementById(chartId);
    if (!canvas) return;
    
    // Crear enlace de descarga
    const url = canvas.toDataURL('image/png');
    const a = document.createElement('a');
    a.href = url;
    a.download = `grafico_${chartId}_${new Date().toISOString().split('T')[0]}.png`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    
    showNotification('Gráfico descargado', 'success');
}

function reabastecer(nombreProducto) {
    const cantidad = prompt(`¿Cuántas unidades desea agregar al stock de "${nombreProducto}"?`);
    
    if (cantidad && !isNaN(cantidad) && parseInt(cantidad) > 0) {
        // Aquí se implementaría la lógica para reabastecer
        showNotification(`Se agregarán ${cantidad} unidades de ${nombreProducto}`, 'info');
        // TODO: Implementar llamada a API para ajustar stock
    }
}

// Funciones de utilidad
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('es-ES', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

function formatDateTime(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('es-ES', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function getTipoReporteNombre(tipo) {
    const nombres = {
        'ventas': 'Reporte de Ventas',
        'productos': 'Productos Vendidos',
        'inventario': 'Estado de Inventario',
        'movimientos': 'Movimientos de Stock'
    };
    return nombres[tipo] || tipo;
}

function showLoading(message = 'Cargando...') {
    // Crear overlay de loading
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

// Agregar estilos CSS para animaciones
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
`;
document.head.appendChild(style);