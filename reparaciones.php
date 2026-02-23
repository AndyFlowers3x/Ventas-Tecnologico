<?php
session_start();
require_once 'config/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

// Obtener reparaciones con filtros
$estado_filtro = $_GET['estado'] ?? '';
$buscar = $_GET['buscar'] ?? '';

$where_conditions = ["1=1"];
$params = [];

if ($estado_filtro) {
    $where_conditions[] = "estado = ?";
    $params[] = $estado_filtro;
}

if ($buscar) {
    $where_conditions[] = "(folio LIKE ? OR cliente_nombre LIKE ? OR equipo LIKE ?)";
    $params[] = "%$buscar%";
    $params[] = "%$buscar%";
    $params[] = "%$buscar%";
}

$where_clause = implode(" AND ", $where_conditions);

$stmt = $pdo->prepare("
    SELECT r.*, 
           COUNT(rc.id) as componentes_utilizados,
           SUM(rc.cantidad * rc.precio_unitario) as costo_componentes
    FROM reparaciones r 
    LEFT JOIN reparacion_componentes rc ON r.id = rc.reparacion_id 
    WHERE $where_clause 
    GROUP BY r.id 
    ORDER BY r.fecha_ingreso DESC
");
$stmt->execute($params);
$reparaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Estadísticas
$stmt = $pdo->query("
    SELECT 
        COUNT(CASE WHEN estado = 'pendiente' THEN 1 END) as pendientes,
        COUNT(CASE WHEN estado = 'en_proceso' THEN 1 END) as en_proceso,
        COUNT(CASE WHEN estado = 'finalizado' THEN 1 END) as finalizados,
        COUNT(CASE WHEN estado = 'entregado' THEN 1 END) as entregados,
        SUM(CASE WHEN DATE(fecha_ingreso) = CURDATE() THEN 1 ELSE 0 END) as hoy,
        AVG(costo) as costo_promedio
    FROM reparaciones
");
$estadisticas = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reparaciones - Bazar Andy</title>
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
                <li><a href="ventas.php"><i class="fas fa-shopping-cart"></i> Ventas</a></li>
                <li><a href="reparaciones.php" class="active"><i class="fas fa-tools"></i> Reparaciones</a></li>
                <li><a href="reportes.php"><i class="fas fa-chart-bar"></i> Reportes</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1><i class="fas fa-tools"></i> Gestión de Reparaciones</h1>
                <a href="nueva_reparacion.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nueva Reparación
                </a>
            </div>

            <!-- Estadísticas de reparaciones -->
            <div class="metrics-grid">
                <div class="metric-card">
                    <div class="metric-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="metric-info">
                        <h3>Pendientes</h3>
                        <p class="metric-value"><?php echo $estadisticas['pendientes']; ?></p>
                    </div>
                </div>
                
                <div class="metric-card">
                    <div class="metric-icon">
                        <i class="fas fa-cog"></i>
                    </div>
                    <div class="metric-info">
                        <h3>En Proceso</h3>
                        <p class="metric-value"><?php echo $estadisticas['en_proceso']; ?></p>
                    </div>
                </div>
                
                <div class="metric-card">
                    <div class="metric-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="metric-info">
                        <h3>Finalizados</h3>
                        <p class="metric-value"><?php echo $estadisticas['finalizados']; ?></p>
                    </div>
                </div>
                
                <div class="metric-card">
                    <div class="metric-icon">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <div class="metric-info">
                        <h3>Entregados</h3>
                        <p class="metric-value"><?php echo $estadisticas['entregados']; ?></p>
                    </div>
                </div>
            </div>

            <!-- Filtros -->
            <div class="form-container">
                <form method="GET" class="filters-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="estado">Estado</label>
                            <select name="estado" id="estado" class="form-control">
                                <option value="">Todos los estados</option>
                                <option value="pendiente" <?php echo $estado_filtro == 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                <option value="en_proceso" <?php echo $estado_filtro == 'en_proceso' ? 'selected' : ''; ?>>En Proceso</option>
                                <option value="finalizado" <?php echo $estado_filtro == 'finalizado' ? 'selected' : ''; ?>>Finalizado</option>
                                <option value="entregado" <?php echo $estado_filtro == 'entregado' ? 'selected' : ''; ?>>Entregado</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="buscar">Buscar</label>
                            <input type="text" name="buscar" id="buscar" class="form-control" 
                                   placeholder="Folio, cliente o equipo..." 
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

            <!-- Tabla de reparaciones -->
            <div class="table-container">
                <div class="table-header">
                    <h2>Reparaciones Registradas</h2>
                    <div class="table-actions">
                        <button class="btn btn-success btn-sm" onclick="exportarReparaciones()">
                            <i class="fas fa-file-excel"></i> Exportar
                        </button>
                    </div>
                </div>
                
                <table class="table">
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Cliente</th>
                            <th>Equipo</th>
                            <th>Estado</th>
                            <th>Costo</th>
                            <th>Fecha Ingreso</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reparaciones)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 2rem;">
                                    <i class="fas fa-tools" style="font-size: 3rem; color: #ccc; margin-bottom: 1rem;"></i>
                                    <p>No hay reparaciones registradas</p>
                                    <a href="nueva_reparacion.php" class="btn btn-primary">
                                        <i class="fas fa-plus"></i> Crear Primera Reparación
                                    </a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reparaciones as $reparacion): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($reparacion['folio']); ?></strong>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($reparacion['cliente_nombre']); ?></strong>
                                            <?php if ($reparacion['cliente_telefono']): ?>
                                                <br><small><i class="fas fa-phone"></i> <?php echo htmlspecialchars($reparacion['cliente_telefono']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($reparacion['equipo']); ?></strong>
                                        <br><small class="text-muted"><?php echo htmlspecialchars(substr($reparacion['problema_reportado'], 0, 50)); ?>...</small>
                                    </td>
                                    <td>
                                        <?php
                                        $estados = [
                                            'pendiente' => ['badge-warning', 'clock'],
                                            'en_proceso' => ['badge-info', 'cog'],
                                            'finalizado' => ['badge-success', 'check-circle'],
                                            'entregado' => ['badge-success', 'handshake']
                                        ];
                                        $estado_info = $estados[$reparacion['estado']] ?? ['badge-secondary', 'question'];
                                        ?>
                                        <span class="badge <?php echo $estado_info[0]; ?>">
                                            <i class="fas fa-<?php echo $estado_info[1]; ?>"></i>
                                            <?php echo ucfirst(str_replace('_', ' ', $reparacion['estado'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($reparacion['costo'] > 0): ?>
                                            <strong class="text-success">$<?php echo number_format($reparacion['costo'], 2); ?></strong>
                                        <?php else: ?>
                                            <span class="text-muted">Pendiente</span>
                                        <?php endif; ?>
                                        <?php if ($reparacion['componentes_utilizados'] > 0): ?>
                                            <br><small><?php echo $reparacion['componentes_utilizados']; ?> componentes</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo date('d/m/Y', strtotime($reparacion['fecha_ingreso'])); ?>
                                        <br><small class="text-muted"><?php echo date('H:i', strtotime($reparacion['fecha_ingreso'])); ?></small>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="ver_reparacion.php?id=<?php echo $reparacion['id']; ?>" 
                                               class="btn btn-sm btn-primary" title="Ver Detalle">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="editar_reparacion.php?id=<?php echo $reparacion['id']; ?>" 
                                               class="btn btn-sm btn-warning" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if ($reparacion['estado'] != 'entregado'): ?>
                                                <button onclick="cambiarEstado(<?php echo $reparacion['id']; ?>, '<?php echo $reparacion['estado']; ?>')" 
                                                        class="btn btn-sm btn-success" title="Cambiar Estado">
                                                    <i class="fas fa-arrow-right"></i>
                                                </button>
                                            <?php endif; ?>
                                            <button onclick="imprimirOrden(<?php echo $reparacion['id']; ?>)" 
                                                    class="btn btn-sm btn-info" title="Imprimir Orden">
                                                <i class="fas fa-print"></i>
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

    <!-- Modal cambiar estado -->
    <div id="modal-estado" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-exchange-alt"></i> Cambiar Estado</h3>
                <button class="modal-close" onclick="cerrarModalEstado()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="form-estado">
                    <input type="hidden" id="reparacion-id">
                    
                    <div class="form-group">
                        <label for="nuevo-estado">Nuevo Estado</label>
                        <select id="nuevo-estado" class="form-control" required>
                            <option value="">Seleccionar estado</option>
                            <option value="pendiente">Pendiente</option>
                            <option value="en_proceso">En Proceso</option>
                            <option value="finalizado">Finalizado</option>
                            <option value="entregado">Entregado</option>
                        </select>
                    </div>
                    
                    <div class="form-group" id="grupo-diagnostico" style="display: none;">
                        <label for="diagnostico">Diagnóstico</label>
                        <textarea id="diagnostico" class="form-control" rows="3" 
                                  placeholder="Describa el diagnóstico del equipo..."></textarea>
                    </div>
                    
                    <div class="form-group" id="grupo-costo" style="display: none;">
                        <label for="costo">Costo de Reparación</label>
                        <input type="number" id="costo" class="form-control" min="0" step="0.01" 
                               placeholder="0.00">
                    </div>
                    
                    <div class="form-group">
                        <label for="notas">Notas Adicionales</label>
                        <textarea id="notas" class="form-control" rows="2" 
                                  placeholder="Notas opcionales..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="cerrarModalEstado()">Cancelar</button>
                <button class="btn btn-success" onclick="confirmarCambioEstado()">
                    <i class="fas fa-check"></i> Cambiar Estado
                </button>
            </div>
        </div>
    </div>

    <script src="assets/js/reparaciones.js"></script>
</body>
</html>

<style>
.filters-form .form-row {
    display: grid;
    grid-template-columns: 1fr 2fr auto;
    gap: 1rem;
    align-items: end;
}

.action-buttons {
    display: flex;
    gap: 0.25rem;
    flex-wrap: wrap;
}

.badge {
    padding: 0.4rem 0.8rem;
    border-radius: 15px;
    font-size: 0.75rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
}

.badge-warning {
    background: linear-gradient(135deg, var(--warning-color), #ffb74d);
    color: white;
}

.badge-info {
    background: linear-gradient(135deg, var(--info-color), #64b5f6);
    color: white;
}

.badge-success {
    background: var(--gradient-success);
    color: white;
}

.badge-secondary {
    background: linear-gradient(135deg, #6c757d, #495057);
    color: white;
}

/* Modal styles */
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
    margin: 5% auto;
    border-radius: var(--border-radius);
    width: 90%;
    max-width: 600px;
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

@media (max-width: 768px) {
    .filters-form .form-row {
        grid-template-columns: 1fr;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .modal-content {
        margin: 2% auto;
        width: 95%;
    }
}
</style>