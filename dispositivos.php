<?php
session_start();
require_once 'config/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

// Obtener filtros
$tipo_filtro = $_GET['tipo'] ?? '';
$disponibilidad_filtro = $_GET['disponibilidad'] ?? '';
$buscar = $_GET['buscar'] ?? '';

// Construir consulta con filtros
$where_conditions = ["d.activo = 1"];
$params = [];

if ($tipo_filtro) {
    $where_conditions[] = "d.tipo = ?";
    $params[] = $tipo_filtro;
}

if ($disponibilidad_filtro) {
    $where_conditions[] = "d.disponibilidad = ?";
    $params[] = $disponibilidad_filtro;
}

if ($buscar) {
    $where_conditions[] = "(d.nombre LIKE ? OR d.marca LIKE ? OR d.modelo LIKE ? OR d.procesador LIKE ?)";
    $params[] = "%$buscar%";
    $params[] = "%$buscar%";
    $params[] = "%$buscar%";
    $params[] = "%$buscar%";
}

$where_clause = implode(" AND ", $where_conditions);

$stmt = $pdo->prepare("
    SELECT d.*
    FROM dispositivos d 
    WHERE $where_clause 
    ORDER BY d.nombre
");
$stmt->execute($params);
$dispositivos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas
$stmt = $pdo->query("
    SELECT 
        COUNT(CASE WHEN disponibilidad = 'disponible' THEN 1 END) as disponibles,
        COUNT(CASE WHEN disponibilidad = 'vendido' THEN 1 END) as vendidos,
        COUNT(CASE WHEN disponibilidad = 'reparacion' THEN 1 END) as en_reparacion,
        COUNT(CASE WHEN disponibilidad = 'reservado' THEN 1 END) as reservados,
        COUNT(CASE WHEN tipo = 'laptop' THEN 1 END) as laptops,
        COUNT(CASE WHEN tipo = 'pc_escritorio' THEN 1 END) as pcs,
        AVG(precio_actual) as precio_promedio
    FROM dispositivos WHERE activo = 1
");
$estadisticas = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dispositivos - Bazar Andy</title>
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
                <li><a href="dispositivos.php" class="active"><i class="fas fa-laptop"></i> Dispositivos</a></li>
                <li><a href="ventas.php"><i class="fas fa-shopping-cart"></i> Ventas</a></li>
                <li><a href="reparaciones.php"><i class="fas fa-tools"></i> Reparaciones</a></li>
                <li><a href="reportes.php"><i class="fas fa-chart-bar"></i> Reportes</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1><i class="fas fa-laptop"></i> Gestión de Dispositivos</h1>
                <a href="agregar_dispositivo.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Agregar Dispositivo
                </a>
            </div>

            <!-- Estadísticas -->
            <div class="metrics-grid">
                <div class="metric-card">
                    <div class="metric-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="metric-info">
                        <h3>Disponibles</h3>
                        <p class="metric-value"><?php echo $estadisticas['disponibles']; ?></p>
                    </div>
                </div>
                
                <div class="metric-card">
                    <div class="metric-icon">
                        <i class="fas fa-laptop"></i>
                    </div>
                    <div class="metric-info">
                        <h3>Laptops</h3>
                        <p class="metric-value"><?php echo $estadisticas['laptops']; ?></p>
                    </div>
                </div>
                
                <div class="metric-card">
                    <div class="metric-icon">
                        <i class="fas fa-desktop"></i>
                    </div>
                    <div class="metric-info">
                        <h3>PCs Escritorio</h3>
                        <p class="metric-value"><?php echo $estadisticas['pcs']; ?></p>
                    </div>
                </div>
                
                <div class="metric-card">
                    <div class="metric-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="metric-info">
                        <h3>Precio Promedio</h3>
                        <p class="metric-value">$<?php echo number_format($estadisticas['precio_promedio'] ?? 0, 0); ?></p>
                    </div>
                </div>
            </div>

            <!-- Filtros -->
            <div class="form-container">
                <form method="GET" class="filters-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="tipo">Tipo</label>
                            <select name="tipo" id="tipo" class="form-control">
                                <option value="">Todos los tipos</option>
                                <option value="laptop" <?php echo $tipo_filtro == 'laptop' ? 'selected' : ''; ?>>Laptops</option>
                                <option value="pc_escritorio" <?php echo $tipo_filtro == 'pc_escritorio' ? 'selected' : ''; ?>>PCs de Escritorio</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="disponibilidad">Disponibilidad</label>
                            <select name="disponibilidad" id="disponibilidad" class="form-control">
                                <option value="">Todas</option>
                                <option value="disponible" <?php echo $disponibilidad_filtro == 'disponible' ? 'selected' : ''; ?>>Disponible</option>
                                <option value="vendido" <?php echo $disponibilidad_filtro == 'vendido' ? 'selected' : ''; ?>>Vendido</option>
                                <option value="reparacion" <?php echo $disponibilidad_filtro == 'reparacion' ? 'selected' : ''; ?>>En Reparación</option>
                                <option value="reservado" <?php echo $disponibilidad_filtro == 'reservado' ? 'selected' : ''; ?>>Reservado</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="buscar">Buscar</label>
                            <input type="text" name="buscar" id="buscar" class="form-control" 
                                   placeholder="Nombre, marca, modelo..." 
                                   value="<?php echo htmlspecialchars($buscar); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i> Filtrar
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Grid de dispositivos -->
            <div class="dispositivos-grid">
                <?php if (empty($dispositivos)): ?>
                    <div class="empty-state">
                        <i class="fas fa-laptop" style="font-size: 4rem; color: #ccc; margin-bottom: 1rem;"></i>
                        <h3>No hay dispositivos registrados</h3>
                        <p>Comienza agregando tu primer dispositivo al inventario</p>
                        <a href="agregar_dispositivo.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Agregar Primer Dispositivo
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($dispositivos as $dispositivo): ?>
                        <div class="dispositivo-card">
                            <div class="card-header">
                                <div class="device-type">
                                    <i class="fas fa-<?php echo $dispositivo['tipo'] == 'laptop' ? 'laptop' : 'desktop'; ?>"></i>
                                    <?php echo ucfirst(str_replace('_', ' ', $dispositivo['tipo'])); ?>
                                </div>
                                <div class="availability-badge availability-<?php echo $dispositivo['disponibilidad']; ?>">
                                    <?php
                                    $disponibilidad_labels = [
                                        'disponible' => 'Disponible',
                                        'vendido' => 'Vendido',
                                        'reparacion' => 'En Reparación',
                                        'reservado' => 'Reservado'
                                    ];
                                    echo $disponibilidad_labels[$dispositivo['disponibilidad']];
                                    ?>
                                </div>
                            </div>
                            
                            <div class="card-body">
                                <h3 class="device-name"><?php echo htmlspecialchars($dispositivo['nombre']); ?></h3>
                                <p class="device-brand"><?php echo htmlspecialchars($dispositivo['marca'] . ' ' . $dispositivo['modelo']); ?></p>
                                
                                <div class="specs-grid">
                                    <div class="spec-item">
                                        <i class="fas fa-microchip"></i>
                                        <div>
                                            <strong>Procesador</strong>
                                            <span><?php echo htmlspecialchars($dispositivo['procesador']); ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="spec-item">
                                        <i class="fas fa-memory"></i>
                                        <div>
                                            <strong>RAM</strong>
                                            <span><?php echo htmlspecialchars($dispositivo['memoria_ram']); ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="spec-item">
                                        <i class="fas fa-hdd"></i>
                                        <div>
                                            <strong>Almacenamiento</strong>
                                            <span><?php echo ucfirst($dispositivo['almacenamiento_tipo']); ?></span>
                                            <?php if ($dispositivo['expansion_discos']): ?>
                                                <small class="expansion-badge">
                                                    <i class="fas fa-plus"></i> Expansión disponible
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <?php if ($dispositivo['tarjeta_grafica']): ?>
                                    <div class="spec-item">
                                        <i class="fas fa-tv"></i>
                                        <div>
                                            <strong>Gráficos</strong>
                                            <span><?php echo htmlspecialchars($dispositivo['tarjeta_grafica']); ?></span>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="pricing">
                                    <div class="price-current">
                                        <strong>$<?php echo number_format($dispositivo['precio_actual'], 2); ?></strong>
                                        <span>Precio actual</span>
                                    </div>
                                    <?php if ($dispositivo['precio_remate']): ?>
                                    <div class="price-sale">
                                        <strong>$<?php echo number_format($dispositivo['precio_remate'], 2); ?></strong>
                                        <span>Precio remate</span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($dispositivo['estado_general']): ?>
                                <div class="condition-info">
                                    <strong>Estado:</strong>
                                    <p><?php echo htmlspecialchars(substr($dispositivo['estado_general'], 0, 100)); ?>...</p>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="card-actions">
                                <a href="ver_dispositivo.php?id=<?php echo $dispositivo['id']; ?>" 
                                   class="btn btn-sm btn-primary">
                                    <i class="fas fa-eye"></i> Ver Detalles
                                </a>
                                <a href="editar_dispositivo.php?id=<?php echo $dispositivo['id']; ?>" 
                                   class="btn btn-sm btn-warning">
                                    <i class="fas fa-edit"></i> Editar
                                </a>
                                <?php if ($dispositivo['disponibilidad'] == 'disponible'): ?>
                                <button onclick="cambiarDisponibilidad(<?php echo $dispositivo['id']; ?>)" 
                                        class="btn btn-sm btn-success">
                                    <i class="fas fa-handshake"></i> Vender
                                </button>
                                <?php endif; ?>
                                <button onclick="eliminarDispositivo(<?php echo $dispositivo['id']; ?>)" 
                                        class="btn btn-sm btn-danger">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="assets/js/dispositivos.js"></script>
</body>
</html>

<style>
.dispositivos-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
    gap: 2rem;
    margin-top: 2rem;
}

.dispositivo-card {
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    border: 1px solid var(--border-color);
    overflow: hidden;
    transition: var(--transition);
}

.dispositivo-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-hover);
}

.card-header {
    padding: 1.5rem;
    background: var(--gradient-primary);
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.device-type {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 600;
}

.availability-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: 600;
}

.availability-disponible {
    background: var(--success-color);
    color: white;
}

.availability-vendido {
    background: var(--danger-color);
    color: white;
}

.availability-reparacion {
    background: var(--warning-color);
    color: white;
}

.availability-reservado {
    background: var(--info-color);
    color: white;
}

.card-body {
    padding: 2rem;
}

.device-name {
    margin: 0 0 0.5rem 0;
    color: var(--primary-color);
    font-size: 1.3rem;
    font-weight: 700;
}

.device-brand {
    color: var(--text-muted);
    margin: 0 0 1.5rem 0;
    font-size: 1rem;
}

.specs-grid {
    display: grid;
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.spec-item {
    display: flex;
    align-items: flex-start;
    gap: 1rem;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: var(--border-radius-sm);
}

.spec-item i {
    color: var(--accent-color);
    font-size: 1.2rem;
    margin-top: 0.2rem;
}

.spec-item div {
    flex: 1;
}

.spec-item strong {
    display: block;
    color: var(--primary-color);
    font-size: 0.9rem;
    margin-bottom: 0.25rem;
}

.spec-item span {
    color: var(--text-dark);
    font-size: 0.9rem;
}

.expansion-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    background: var(--success-color);
    color: white;
    padding: 0.2rem 0.5rem;
    border-radius: 10px;
    font-size: 0.7rem;
    margin-top: 0.25rem;
}

.pricing {
    display: flex;
    justify-content: space-between;
    margin-bottom: 1.5rem;
    padding: 1rem;
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    border-radius: var(--border-radius-sm);
}

.price-current,
.price-sale {
    text-align: center;
}

.price-current strong {
    display: block;
    font-size: 1.3rem;
    color: var(--success-color);
}

.price-sale strong {
    display: block;
    font-size: 1.1rem;
    color: var(--warning-color);
}

.price-current span,
.price-sale span {
    font-size: 0.8rem;
    color: var(--text-muted);
}

.condition-info {
    background: #fff3cd;
    padding: 1rem;
    border-radius: var(--border-radius-sm);
    border-left: 4px solid var(--warning-color);
    margin-bottom: 1rem;
}

.condition-info strong {
    color: var(--primary-color);
}

.condition-info p {
    margin: 0.5rem 0 0 0;
    color: var(--text-dark);
    font-size: 0.9rem;
}

.card-actions {
    padding: 1.5rem;
    background: #f8f9fa;
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.empty-state {
    grid-column: 1 / -1;
    text-align: center;
    padding: 4rem 2rem;
    color: var(--text-muted);
}

.empty-state h3 {
    margin: 0 0 1rem 0;
    color: var(--primary-color);
}

@media (max-width: 768px) {
    .dispositivos-grid {
        grid-template-columns: 1fr;
    }
    
    .card-actions {
        flex-direction: column;
    }
    
    .pricing {
        flex-direction: column;
        gap: 1rem;
    }
}
</style>