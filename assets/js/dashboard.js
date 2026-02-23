// Dashboard JavaScript
document.addEventListener('DOMContentLoaded', function() {
    loadDashboardData();
    initializeCharts();
    
    // Actualizar datos cada 30 segundos
    setInterval(loadDashboardData, 30000);
});

async function loadDashboardData() {
    try {
        const response = await fetch('api/dashboard.php');
        const data = await response.json();
        
        if (data.success) {
            updateMetrics(data.data);
            updateCharts(data.data);
        }
    } catch (error) {
        console.error('Error cargando datos del dashboard:', error);
    }
}

function updateMetrics(data) {
    // Actualizar métricas con animación
    animateValue('ventas-hoy', 0, data.ventas_hoy || 0, 1000, true);
    animateValue('productos-stock', 0, data.productos_stock || 0, 1000);
    animateValue('reparaciones-pendientes', 0, data.reparaciones_pendientes || 0, 1000);
    animateValue('stock-bajo', 0, data.stock_bajo || 0, 1000);
    
    // Actualizar indicadores adicionales si existen
    if (data.transacciones_hoy !== undefined) {
        const ventasHoyElement = document.getElementById('ventas-hoy');
        if (ventasHoyElement && ventasHoyElement.parentElement) {
            const smallElement = ventasHoyElement.parentElement.querySelector('small');
            if (smallElement) {
                smallElement.textContent = `${data.transacciones_hoy} transacciones`;
            }
        }
    }
}

function animateValue(elementId, start, end, duration, isCurrency = false) {
    const element = document.getElementById(elementId);
    if (!element) return;
    
    const range = end - start;
    const increment = range / (duration / 16);
    let current = start;
    
    const timer = setInterval(() => {
        current += increment;
        if ((increment > 0 && current >= end) || (increment < 0 && current <= end)) {
            current = end;
            clearInterval(timer);
        }
        
        if (isCurrency) {
            element.textContent = formatCurrency(Math.floor(current));
        } else {
            element.textContent = Math.floor(current).toLocaleString();
        }
    }, 16);
}

function initializeCharts() {
    // Inicializar gráficos si hay elementos canvas
    const ventasChart = document.getElementById('ventas-chart-mini');
    if (ventasChart) {
        createMiniVentasChart();
    }
}

function createMiniVentasChart() {
    // Crear un mini gráfico de ventas para el dashboard
    fetch('api/dashboard.php?chart=ventas_semana')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.chart_data) {
                renderMiniChart('ventas-chart-mini', data.chart_data);
            }
        })
        .catch(error => console.error('Error cargando datos del gráfico:', error));
}

function renderMiniChart(canvasId, data) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: [{
                data: data.values,
                borderColor: '#00d4aa',
                backgroundColor: 'rgba(0, 212, 170, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4,
                pointRadius: 0,
                pointHoverRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { enabled: false }
            },
            scales: {
                x: { display: false },
                y: { display: false }
            },
            interaction: { intersect: false }
        }
    });
}

function updateCharts(data) {
    // Actualizar gráficos existentes si es necesario
    if (window.miniVentasChart && data.ventas_semana) {
        window.miniVentasChart.data.datasets[0].data = data.ventas_semana;
        window.miniVentasChart.update('none');
    }
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN'
    }).format(amount);
}

// Función para mostrar notificaciones mejoradas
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
    
    // Estilos para la notificación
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
    
    // Auto-remover después del tiempo especificado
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

// Función para confirmar acciones
function confirmAction(message, callback) {
    const modal = document.createElement('div');
    modal.className = 'confirm-modal';
    modal.innerHTML = `
        <div class="confirm-content">
            <div class="confirm-header">
                <i class="fas fa-question-circle"></i>
                <h3>Confirmar Acción</h3>
            </div>
            <div class="confirm-body">
                <p>${message}</p>
            </div>
            <div class="confirm-footer">
                <button class="btn btn-secondary" onclick="this.closest('.confirm-modal').remove()">
                    Cancelar
                </button>
                <button class="btn btn-primary" onclick="confirmCallback(); this.closest('.confirm-modal').remove()">
                    Confirmar
                </button>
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
    
    // Agregar callback global temporal
    window.confirmCallback = callback;
    
    document.body.appendChild(modal);
}

// Funciones de utilidad para acciones rápidas
function nuevaVentaRapida() {
    window.location.href = 'nueva_venta.php';
}

function agregarProductoRapido() {
    window.location.href = 'agregar_producto.php';
}

function nuevaReparacionRapida() {
    window.location.href = 'nueva_reparacion.php';
}

function verReportesRapido() {
    window.location.href = 'reportes.php';
}

// Atajos de teclado para acciones rápidas
document.addEventListener('keydown', function(e) {
    // Ctrl + N para nueva venta
    if (e.ctrlKey && e.key === 'n') {
        e.preventDefault();
        nuevaVentaRapida();
    }
    
    // Ctrl + P para agregar producto
    if (e.ctrlKey && e.key === 'p') {
        e.preventDefault();
        agregarProductoRapido();
    }
    
    // Ctrl + R para reportes
    if (e.ctrlKey && e.key === 'r') {
        e.preventDefault();
        verReportesRapido();
    }
});

// Agregar estilos CSS para notificaciones y modales
const style = document.createElement('style');
style.textContent = `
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
    
    .confirm-modal {
        animation: fadeIn 0.3s ease-out;
    }
    
    .confirm-content {
        background: white;
        border-radius: 12px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        max-width: 400px;
        width: 90%;
        animation: slideInUp 0.3s ease-out;
    }
    
    .confirm-header {
        padding: 1.5rem 2rem;
        background: linear-gradient(135deg, #1a1a2e, #16213e);
        color: white;
        border-radius: 12px 12px 0 0;
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    
    .confirm-header h3 {
        margin: 0;
        font-size: 1.1rem;
    }
    
    .confirm-body {
        padding: 2rem;
        text-align: center;
    }
    
    .confirm-footer {
        padding: 1.5rem 2rem;
        border-top: 1px solid #e9ecef;
        display: flex;
        gap: 1rem;
        justify-content: flex-end;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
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