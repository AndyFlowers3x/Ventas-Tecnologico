<?php
session_start();
require_once 'config/conexion.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bazar Andy - Sistema de Ventas</title>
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
                <li><a href="index.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="inventario.php"><i class="fas fa-boxes"></i> Inventario</a></li>
                <li><a href="dispositivos.php"><i class="fas fa-laptop"></i> Dispositivos</a></li>
                <li><a href="ventas.php"><i class="fas fa-shopping-cart"></i> Ventas</a></li>
                <li><a href="reparaciones.php"><i class="fas fa-tools"></i> Reparaciones</a></li>
                <li><a href="reportes.php"><i class="fas fa-chart-bar"></i> Reportes</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <main class="main-content">
            <div class="dashboard">
                <h1>Dashboard Principal</h1>
                
                <!-- Métricas principales -->
                <div class="metrics-grid">
                    <div class="metric-card">
                        <div class="metric-icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="metric-info">
                            <h3>Ventas Hoy</h3>
                            <p class="metric-value" id="ventas-hoy">$0</p>
                        </div>
                    </div>
                    
                    <div class="metric-card">
                        <div class="metric-icon">
                            <i class="fas fa-boxes"></i>
                        </div>
                        <div class="metric-info">
                            <h3>Productos en Stock</h3>
                            <p class="metric-value" id="productos-stock">0</p>
                        </div>
                    </div>
                    
                    <div class="metric-card">
                        <div class="metric-icon">
                            <i class="fas fa-tools"></i>
                        </div>
                        <div class="metric-info">
                            <h3>Reparaciones Pendientes</h3>
                            <p class="metric-value" id="reparaciones-pendientes">0</p>
                        </div>
                    </div>
                    
                    <div class="metric-card">
                        <div class="metric-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="metric-info">
                            <h3>Stock Bajo</h3>
                            <p class="metric-value" id="stock-bajo">0</p>
                        </div>
                    </div>
                </div>

                <!-- Acciones rápidas -->
                <div class="quick-actions">
                    <h2>Acciones Rápidas</h2>
                    <div class="actions-grid">
                        <a href="ventas.php?nueva=1" class="action-btn">
                            <i class="fas fa-plus"></i>
                            Nueva Venta
                        </a>
                        <a href="inventario.php?agregar=1" class="action-btn">
                            <i class="fas fa-box"></i>
                            Agregar Producto
                        </a>
                        <a href="reparaciones.php?nueva=1" class="action-btn">
                            <i class="fas fa-wrench"></i>
                            Nueva Reparación
                        </a>
                        <a href="reportes.php" class="action-btn">
                            <i class="fas fa-chart-line"></i>
                            Ver Reportes
                        </a>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/dashboard.js"></script>
</body>
</html>