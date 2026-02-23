<?php
session_start();
require_once 'config/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

// Obtener productos disponibles
$stmt = $pdo->query("
    SELECT p.*, c.nombre as categoria_nombre 
    FROM productos p 
    LEFT JOIN categorias c ON p.categoria_id = c.id 
    WHERE p.activo = 1 AND p.cantidad > 0 
    ORDER BY p.nombre
");
$productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva Venta - Bazar Andy</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
                <h1><i class="fas fa-plus-circle"></i> Nueva Venta</h1>
                <a href="ventas.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver a Ventas
                </a>
            </div>

            <div class="venta-container">
                <!-- Panel de productos -->
                <div class="productos-panel">
                    <div class="panel-header">
                        <h3><i class="fas fa-search"></i> Seleccionar Productos</h3>
                        <div class="search-box">
                            <input type="text" id="buscar-producto" placeholder="Buscar producto..." class="form-control">
                            <i class="fas fa-search"></i>
                        </div>
                    </div>
                    
                    <div class="productos-grid" id="productos-grid">
                        <?php foreach ($productos as $producto): ?>
                            <div class="producto-card" data-id="<?php echo $producto['id']; ?>" 
                                 data-nombre="<?php echo htmlspecialchars($producto['nombre']); ?>"
                                 data-precio="<?php echo $producto['precio']; ?>"
                                 data-stock="<?php echo $producto['cantidad']; ?>">
                                <div class="producto-info">
                                    <h4><?php echo htmlspecialchars($producto['nombre']); ?></h4>
                                    <p class="categoria"><?php echo htmlspecialchars($producto['categoria_nombre']); ?></p>
                                    <?php if ($producto['capacidad']): ?>
                                        <p class="capacidad"><?php echo htmlspecialchars($producto['capacidad']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="producto-precio">
                                    <span class="precio">$<?php echo number_format($producto['precio'], 2); ?></span>
                                    <span class="stock">Stock: <?php echo $producto['cantidad']; ?></span>
                                </div>
                                <button class="btn-agregar" onclick="agregarProducto(<?php echo $producto['id']; ?>)">
                                    <i class="fas fa-plus"></i> Agregar
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Panel de venta -->
                <div class="venta-panel">
                    <div class="panel-header">
                        <h3><i class="fas fa-shopping-cart"></i> Carrito de Venta</h3>
                        <button class="btn btn-danger btn-sm" onclick="limpiarCarrito()">
                            <i class="fas fa-trash"></i> Limpiar
                        </button>
                    </div>

                    <!-- Información del cliente -->
                    <div class="cliente-info">
                        <h4><i class="fas fa-user"></i> Información del Cliente</h4>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="cliente-nombre">Nombre del Cliente</label>
                                <input type="text" id="cliente-nombre" class="form-control" placeholder="Cliente General">
                            </div>
                            <div class="form-group">
                                <label for="cliente-telefono">Teléfono</label>
                                <input type="tel" id="cliente-telefono" class="form-control" placeholder="Opcional">
                            </div>
                        </div>
                    </div>

                    <!-- Items del carrito -->
                    <div class="carrito-items" id="carrito-items">
                        <div class="carrito-vacio">
                            <i class="fas fa-shopping-cart"></i>
                            <p>No hay productos en el carrito</p>
                            <small>Selecciona productos del panel izquierdo</small>
                        </div>
                    </div>

                    <!-- Totales -->
                    <div class="totales-panel">
                        <div class="total-row">
                            <span>Subtotal:</span>
                            <span id="subtotal">$0.00</span>
                        </div>
                        <div class="total-row total-final">
                            <span>Total:</span>
                            <span id="total">$0.00</span>
                        </div>
                    </div>

                    <!-- Botones de acción -->
                    <div class="acciones-venta">
                        <button class="btn btn-success btn-lg" onclick="procesarVenta()" id="btn-procesar" disabled>
                            <i class="fas fa-check-circle"></i> Procesar Venta
                        </button>
                        <button class="btn btn-primary btn-lg" onclick="guardarBorrador()">
                            <i class="fas fa-save"></i> Guardar Borrador
                        </button>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal de confirmación -->
    <div id="modal-confirmacion" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-check-circle"></i> Confirmar Venta</h3>
                <button class="modal-close" onclick="cerrarModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p>¿Está seguro de procesar esta venta?</p>
                <div class="resumen-venta" id="resumen-venta"></div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="cerrarModal()">Cancelar</button>
                <button class="btn btn-success" onclick="confirmarVenta()">
                    <i class="fas fa-check"></i> Confirmar Venta
                </button>
            </div>
        </div>
    </div>

    <script src="assets/js/nueva_venta.js"></script>
</body>
</html>

<style>
.venta-container {
    display: grid;
    grid-template-columns: 1fr 400px;
    gap: 2rem;
    height: calc(100vh - 200px);
}

.productos-panel,
.venta-panel {
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    border: 1px solid var(--border-color);
    display: flex;
    flex-direction: column;
}

.panel-header {
    padding: 1.5rem 2rem;
    background: var(--gradient-primary);
    color: white;
    border-radius: var(--border-radius) var(--border-radius) 0 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.panel-header h3 {
    margin: 0;
    font-size: 1.2rem;
    font-weight: 700;
}

.search-box {
    position: relative;
    width: 300px;
}

.search-box input {
    background: rgba(255,255,255,0.1);
    border: 1px solid rgba(255,255,255,0.2);
    color: white;
    padding-right: 3rem;
}

.search-box input::placeholder {
    color: rgba(255,255,255,0.7);
}

.search-box i {
    position: absolute;
    right: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: rgba(255,255,255,0.7);
}

.productos-grid {
    flex: 1;
    padding: 1.5rem;
    overflow-y: auto;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1rem;
}

.producto-card {
    background: #f8f9fa;
    border: 2px solid var(--border-color);
    border-radius: var(--border-radius-sm);
    padding: 1.5rem;
    transition: var(--transition);
    cursor: pointer;
}

.producto-card:hover {
    border-color: var(--accent-color);
    transform: translateY(-2px);
    box-shadow: var(--shadow);
}

.producto-info h4 {
    margin: 0 0 0.5rem 0;
    color: var(--primary-color);
    font-size: 1rem;
    font-weight: 600;
}

.producto-info .categoria {
    color: var(--text-muted);
    font-size: 0.85rem;
    margin: 0;
}

.producto-info .capacidad {
    color: var(--accent-color);
    font-weight: 600;
    margin: 0.25rem 0 0 0;
    font-size: 0.9rem;
}

.producto-precio {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 1rem 0;
}

.precio {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--success-color);
}

.stock {
    font-size: 0.8rem;
    color: var(--text-muted);
}

.btn-agregar {
    width: 100%;
    padding: 0.75rem;
    background: var(--gradient-accent);
    color: white;
    border: none;
    border-radius: var(--border-radius-sm);
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
}

.btn-agregar:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 15px rgba(66, 165, 245, 0.3);
}

.venta-panel {
    max-height: calc(100vh - 200px);
}

.cliente-info {
    padding: 1.5rem 2rem;
    border-bottom: 1px solid var(--border-color);
}

.cliente-info h4 {
    margin: 0 0 1rem 0;
    color: var(--primary-color);
    font-size: 1rem;
}

.carrito-items {
    flex: 1;
    padding: 1.5rem 2rem;
    overflow-y: auto;
    min-height: 200px;
}

.carrito-vacio {
    text-align: center;
    color: var(--text-muted);
    padding: 3rem 1rem;
}

.carrito-vacio i {
    font-size: 3rem;
    margin-bottom: 1rem;
    opacity: 0.5;
}

.carrito-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: var(--border-radius-sm);
    margin-bottom: 1rem;
    border: 1px solid var(--border-color);
}

.item-info h5 {
    margin: 0 0 0.25rem 0;
    color: var(--primary-color);
    font-size: 0.95rem;
}

.item-info small {
    color: var(--text-muted);
}

.item-controls {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.cantidad-control {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.cantidad-control button {
    width: 30px;
    height: 30px;
    border: none;
    background: var(--accent-color);
    color: white;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}

.cantidad-control input {
    width: 60px;
    text-align: center;
    border: 1px solid var(--border-color);
    border-radius: var(--border-radius-sm);
    padding: 0.25rem;
}

.item-precio {
    font-weight: 700;
    color: var(--success-color);
    min-width: 80px;
    text-align: right;
}

.btn-eliminar {
    background: var(--danger-color);
    color: white;
    border: none;
    border-radius: 50%;
    width: 30px;
    height: 30px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}

.totales-panel {
    padding: 1.5rem 2rem;
    border-top: 2px solid var(--border-color);
    background: #f8f9fa;
}

.total-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 0.5rem;
    font-size: 1rem;
}

.total-final {
    font-size: 1.3rem;
    font-weight: 700;
    color: var(--primary-color);
    border-top: 1px solid var(--border-color);
    padding-top: 0.5rem;
    margin-top: 0.5rem;
}

.acciones-venta {
    padding: 1.5rem 2rem;
    display: flex;
    gap: 1rem;
}

.btn-lg {
    padding: 1rem 2rem;
    font-size: 1.1rem;
    flex: 1;
}

/* Modal */
.modal {
    display: none;
    position: fixed;
    z-index: 10000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
    backdrop-filter: blur(5px);
}

.modal-content {
    background-color: white;
    margin: 10% auto;
    border-radius: var(--border-radius);
    width: 90%;
    max-width: 500px;
    box-shadow: var(--shadow-hover);
    animation: slideInUp 0.3s ease-out;
}

.modal-header {
    padding: 1.5rem 2rem;
    background: var(--gradient-primary);
    color: white;
    border-radius: var(--border-radius) var(--border-radius) 0 0;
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
    transition: var(--transition);
}

.modal-close:hover {
    background: rgba(255,255,255,0.1);
}

.modal-body {
    padding: 2rem;
}

.modal-footer {
    padding: 1.5rem 2rem;
    border-top: 1px solid var(--border-color);
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
}

.resumen-venta {
    background: #f8f9fa;
    padding: 1rem;
    border-radius: var(--border-radius-sm);
    margin-top: 1rem;
}

@media (max-width: 1200px) {
    .venta-container {
        grid-template-columns: 1fr;
        grid-template-rows: auto 1fr;
    }
    
    .venta-panel {
        max-height: none;
    }
}

@media (max-width: 768px) {
    .search-box {
        width: 200px;
    }
    
    .productos-grid {
        grid-template-columns: 1fr;
    }
    
    .acciones-venta {
        flex-direction: column;
    }
    
    .modal-content {
        margin: 5% auto;
        width: 95%;
    }
}
</style>