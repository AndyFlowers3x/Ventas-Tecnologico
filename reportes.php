<?php
session_start();
require_once 'config/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

// Obtener estadísticas generales
$stmt = $pdo->query("
    SELECT 
        COALESCE(SUM(CASE WHEN DATE(fecha_venta) = CURDATE() THEN total ELSE 0 END), 0) as ventas_hoy,
        COALESCE(SUM(CASE WHEN YEAR(fecha_venta) = YEAR(CURDATE()) AND MONTH(fecha_venta) = MONTH(CURDATE()) THEN total ELSE 0 END), 0) as ventas_mes,
        COUNT(CASE WHEN DATE(fecha_venta) = CURDATE() THEN 1 END) as transacciones_hoy,
        COUNT(*) as total_ventas
    FROM ventas WHERE total > 0
");
$estadisticas = $stmt->fetch(PDO::FETCH_ASSOC);

// Productos más vendidos
$stmt = $pdo->query("
    SELECT 
        dv.producto_nombre,
        SUM(dv.cantidad) as total_vendido,
        SUM(dv.subtotal) as ingresos_generados,
        COUNT(DISTINCT dv.venta_id) as veces_vendido
    FROM detalle_ventas dv
    JOIN ventas v ON dv.venta_id = v.id
    WHERE v.total > 0
    GROUP BY dv.producto_id, dv.producto_nombre
    ORDER BY total_vendido DESC
    LIMIT 10
");
$productos_top = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ventas por día (últimos 30 días)
$stmt = $pdo->query("
    SELECT 
        DATE(fecha_venta) as fecha,
        COUNT(*) as num_ventas,
        SUM(total) as total_dia
    FROM ventas 
    WHERE fecha_venta >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND total > 0
    GROUP BY DATE(fecha_venta)
    ORDER BY fecha DESC
");
$ventas_diarias = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stock bajo
$stmt = $pdo->query("
    SELECT nombre, cantidad, precio
    FROM productos 
    WHERE cantidad < 5 AND cantidad > 0 AND activo = 1
    ORDER BY cantidad ASC
");
$stock_bajo = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - Bazar Andy</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-store"></i> Bazar Andy</h2>
                <p>Administrador: <?php echo $_SESSION['usuario_nombre']; ?></p>
            </div>
            
            <ul class="sidebar-menu">
                <li><a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="inventario.php"><i class="fas fa-boxes"></i> Inventario</a></li>
                <li><a href="dispositivos.php"><i class="fas fa-laptop"></i> Dispositivos</a></li>
                <li><a href="ventas.php"><i class="fas fa-shopping-cart"></i> Ventas</a></li>
                <li><a href="reparaciones.php"><i class="fas fa-tools"></i> Reparaciones</a></li>
                <li><a href="reportes.php" class="active"><i class="fas fa-chart-bar"></i> Reportes</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1><i class="fas fa-chart-line"></i> Reportes y Análisis</h1>
                <div class="header-actions">
                    <button class="btn btn-success" onclick="exportarExcel('ventas')">
                        <i class="fas fa-file-excel"></i> Exportar Ventas
                    </button>
                    <button class="btn btn-primary" onclick="exportarExcel('inventario')">
                        <i class="fas fa-file-excel"></i> Exportar Inventario
                    </button>
                </div>
            </div>

            <!-- Estadísticas principales -->
            <div class="metrics-grid">
                <div class="metric-card">
                    <div class="metric-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="metric-info">
                        <h3>Ventas Hoy</h3>
                        <p class="metric-value">$<?php echo number_format($estadisticas['ventas_hoy'], 2); ?></p>
                        <small><?php echo $estadisticas['transacciones_hoy']; ?> transacciones</small>
                    </div>
                </div>
                
                <div class="metric-card">
                    <div class="metric-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="metric-info">
                        <h3>Ventas del Mes</h3>
                        <p class="metric-value">$<?php echo number_format($estadisticas['ventas_mes'], 2); ?></p>
                        <small><?php echo $estadisticas['total_ventas']; ?> ventas totales</small>
                    </div>
                </div>
                
                <div class="metric-card">
                    <div class="metric-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="metric-info">
                        <h3>Promedio por Venta</h3>
                        <p class="metric-value">
                            $<?php echo $estadisticas['transacciones_hoy'] > 0 ? number_format($estadisticas['ventas_hoy'] / $estadisticas['transacciones_hoy'], 2) : '0.00'; ?>
                        </p>
                        <small>Basado en ventas de hoy</small>
                    </div>
                </div>
                
                <div class="metric-card">
                    <div class="metric-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="metric-info">
                        <h3>Productos Stock Bajo</h3>
                        <p class="metric-value"><?php echo count($stock_bajo); ?></p>
                        <small>Menos de 5 unidades</small>
                    </div>
                </div>
            </div>

            <!-- Filtros de reportes -->
            <div class="form-container">
                <h3><i class="fas fa-filter"></i> Filtros de Reportes</h3>
                <form id="filtros-form" class="form-row">
                    <div class="form-group">
                        <label for="fecha-inicio">Fecha Inicio</label>
                        <input type="date" id="fecha-inicio" class="form-control" value="<?php echo date('Y-m-01'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="fecha-fin">Fecha Fin</label>
                        <input type="date" id="fecha-fin" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="tipo-reporte">Tipo de Reporte</label>
                        <select id="tipo-reporte" class="form-control">
                            <option value="ventas">Ventas</option>
                            <option value="productos">Productos Vendidos</option>
                            <option value="inventario">Estado de Inventario</option>
                            <option value="movimientos">Movimientos de Stock</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button type="button" class="btn btn-primary" onclick="generarReporte()">
                            <i class="fas fa-search"></i> Generar Reporte
                        </button>
                    </div>
                </form>
            </div>

            <!-- Gráficos y reportes -->
            <div class="reportes-grid">
                <!-- Gráfico de ventas -->
                <div class="reporte-card">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-area"></i> Ventas Últimos 30 Días</h3>
                        <button class="btn btn-sm btn-secondary" onclick="exportarGrafico('ventas-chart')">
                            <i class="fas fa-download"></i>
                        </button>
                    </div>
                    <div class="card-body">
                        <canvas id="ventas-chart" width="400" height="200"></canvas>
                    </div>
                </div>

                <!-- Productos más vendidos -->
                <div class="reporte-card">
                    <div class="card-header">
                        <h3><i class="fas fa-trophy"></i> Productos Más Vendidos</h3>
                        <button class="btn btn-sm btn-success" onclick="exportarTabla('productos-top')">
                            <i class="fas fa-file-excel"></i>
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-container" id="productos-top">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Producto</th>
                                        <th>Cantidad Vendida</th>
                                        <th>Ingresos</th>
                                        <th>Veces Vendido</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($productos_top as $producto): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($producto['producto_nombre']); ?></td>
                                            <td><?php echo $producto['total_vendido']; ?></td>
                                            <td class="text-success">$<?php echo number_format($producto['ingresos_generados'], 2); ?></td>
                                            <td><?php echo $producto['veces_vendido']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Stock bajo -->
                <div class="reporte-card">
                    <div class="card-header">
                        <h3><i class="fas fa-exclamation-triangle"></i> Productos con Stock Bajo</h3>
                        <button class="btn btn-sm btn-warning" onclick="exportarTabla('stock-bajo')">
                            <i class="fas fa-file-excel"></i>
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-container" id="stock-bajo">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Producto</th>
                                        <th>Stock Actual</th>
                                        <th>Precio</th>
                                        <th>Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($stock_bajo)): ?>
                                        <tr>
                                            <td colspan="4" style="text-align: center; color: var(--success-color);">
                                                <i class="fas fa-check-circle"></i> Todos los productos tienen stock suficiente
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($stock_bajo as $producto): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($producto['nombre']); ?></td>
                                                <td>
                                                    <span class="badge badge-warning"><?php echo $producto['cantidad']; ?></span>
                                                </td>
                                                <td>$<?php echo number_format($producto['precio'], 2); ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-primary" onclick="reabastecer('<?php echo $producto['nombre']; ?>')">
                                                        <i class="fas fa-plus"></i> Reabastecer
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Reporte dinámico -->
                <div class="reporte-card" id="reporte-dinamico" style="display: none;">
                    <div class="card-header">
                        <h3><i class="fas fa-table"></i> Reporte Personalizado</h3>
                        <div class="card-actions">
                            <button class="btn btn-sm btn-success" onclick="exportarReporteDinamico()">
                                <i class="fas fa-file-excel"></i> Exportar
                            </button>
                            <button class="btn btn-sm btn-secondary" onclick="cerrarReporteDinamico()">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div id="contenido-reporte-dinamico"></div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/reportes.js"></script>
    <script>
        // Datos para el gráfico de ventas
        const ventasData = <?php echo json_encode($ventas_diarias); ?>;
        
        // Inicializar gráfico
        document.addEventListener('DOMContentLoaded', function() {
            initializeVentasChart();
        });
    </script>
</body>
</html>

<style>
.header-actions {
    display: flex;
    gap: 1rem;
}

.reportes-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
    gap: 2rem;
    margin-top: 2rem;
}

.reporte-card {
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    border: 1px solid var(--border-color);
    overflow: hidden;
}

.card-header {
    padding: 1.5rem 2rem;
    background: var(--gradient-primary);
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.card-header h3 {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 700;
}

.card-actions {
    display: flex;
    gap: 0.5rem;
}

.card-body {
    padding: 2rem;
}

.table-container {
    max-height: 400px;
    overflow-y: auto;
}

#reporte-dinamico {
    grid-column: 1 / -1;
}

@media (max-width: 768px) {
    .reportes-grid {
        grid-template-columns: 1fr;
    }
    
    .header-actions {
        flex-direction: column;
    }
    
    .card-header {
        flex-direction: column;
        gap: 1rem;
        align-items: stretch;
    }
}
</style>