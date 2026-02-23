<?php
session_start();
require_once 'config/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

// Obtener ventas recientes
$stmt = $pdo->query("
    SELECT v.*, 
           COUNT(dv.id) as total_productos,
           SUM(dv.cantidad) as total_items
    FROM ventas v 
    LEFT JOIN detalle_ventas dv ON v.id = dv.venta_id 
    GROUP BY v.id 
    ORDER BY v.fecha_venta DESC 
    LIMIT 50
");
$ventas = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ventas - Bazar Andy</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
                <li><a href="ventas.php" class="active"><i class="fas fa-shopping-cart"></i> Ventas</a></li>
                <li><a href="reparaciones.php"><i class="fas fa-tools"></i> Reparaciones</a></li>
                <li><a href="reportes.php"><i class="fas fa-chart-bar"></i> Reportes</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1><i class="fas fa-shopping-cart"></i> Gestión de Ventas</h1>
                <a href="nueva_venta.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nueva Venta
                </a>
            </div>

            <!-- Resumen de ventas del día -->
            <div class="metrics-grid" style="margin-bottom: 2rem;">
                <div class="metric-card">
                    <div class="metric-icon" style="background: var(--success-color);">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="metric-info">
                        <h3>Ventas Hoy</h3>
                        <p class="metric-value" id="ventas-hoy">$0</p>
                    </div>
                </div>
                
                <div class="metric-card">
                    <div class="metric-icon" style="background: var(--accent-color);">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="metric-info">
                        <h3>Transacciones Hoy</h3>
                        <p class="metric-value" id="transacciones-hoy">0</p>
                    </div>
                </div>
                
                <div class="metric-card">
                    <div class="metric-icon" style="background: var(--warning-color);">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="metric-info">
                        <h3>Promedio por Venta</h3>
                        <p class="metric-value" id="promedio-venta">$0</p>
                    </div>
                </div>
            </div>

            <!-- Tabla de ventas -->
            <div class="table-container">
                <div class="table-header">
                    <h2>Ventas Recientes</h2>
                    <div class="table-actions">
                        <input type="text" id="buscar-venta" placeholder="Buscar por folio o cliente..." class="form-control">
                    </div>
                </div>
                
                <table class="table">
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Cliente</th>
                            <th>Teléfono</th>
                            <th>Productos</th>
                            <th>Total</th>
                            <th>Fecha</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tabla-ventas">
                        <?php if (empty($ventas)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 2rem;">
                                    <i class="fas fa-shopping-cart" style="font-size: 3rem; color: #ccc; margin-bottom: 1rem;"></i>
                                    <p>No hay ventas registradas</p>
                                    <a href="nueva_venta.php" class="btn btn-primary">
                                        <i class="fas fa-plus"></i> Crear Primera Venta
                                    </a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($ventas as $venta): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($venta['folio']); ?></strong>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($venta['cliente_nombre'] ?: 'Cliente General'); ?>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($venta['cliente_telefono'] ?: '-'); ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-info">
                                            <?php echo $venta['total_items']; ?> items
                                        </span>
                                        <small>(<?php echo $venta['total_productos']; ?> productos)</small>
                                    </td>
                                    <td>
                                        <strong class="text-success">
                                            $<?php echo number_format($venta['total'], 2); ?>
                                        </strong>
                                    </td>
                                    <td>
                                        <?php echo date('d/m/Y H:i', strtotime($venta['fecha_venta'])); ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="ver_venta.php?id=<?php echo $venta['id']; ?>" 
                                               class="btn btn-sm btn-primary" title="Ver Detalle">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="imprimir_factura.php?id=<?php echo $venta['id']; ?>" 
                                               class="btn btn-sm btn-success" title="Imprimir Factura" target="_blank">
                                                <i class="fas fa-print"></i>
                                            </a>
                                            <button onclick="anularVenta(<?php echo $venta['id']; ?>)" 
                                                    class="btn btn-sm btn-danger" title="Anular Venta">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script src="assets/js/ventas.js"></script>
</body>
</html>

<style>
.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem;
    background: var(--primary-color);
    color: white;
}

.table-header h2 {
    margin: 0;
    font-size: 1.2rem;
}

.table-actions {
    display: flex;
    gap: 1rem;
    align-items: center;
}

.table-actions .form-control {
    width: 250px;
}

.badge {
    padding: 0.25rem 0.5rem;
    border-radius: 15px;
    font-size: 0.75rem;
    font-weight: bold;
}

.badge-info {
    background: var(--accent-color);
    color: white;
}

.text-success {
    color: var(--success-color) !important;
}

.action-buttons {
    display: flex;
    gap: 0.25rem;
}

.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.8rem;
}

@media (max-width: 768px) {
    .table-header {
        flex-direction: column;
        gap: 1rem;
        align-items: stretch;
    }
    
    .table-actions .form-control {
        width: 100%;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .metrics-grid {
        grid-template-columns: 1fr;
    }
}
</style>