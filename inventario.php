<?php
session_start();
require_once 'config/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

// Obtener categorías para el filtro
$stmt = $pdo->query("SELECT * FROM categorias WHERE activo = 1 ORDER BY nombre");
$categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Filtros
$categoria_filtro = $_GET['categoria'] ?? '';
$tipo_filtro = $_GET['tipo'] ?? '';
$buscar = $_GET['buscar'] ?? '';

// Construir consulta con filtros
$where_conditions = ["p.activo = 1"];
$params = [];

if ($categoria_filtro) {
    $where_conditions[] = "p.categoria_id = ?";
    $params[] = $categoria_filtro;
}

if ($tipo_filtro) {
    $where_conditions[] = "p.tipo = ?";
    $params[] = $tipo_filtro;
}

if ($buscar) {
    $where_conditions[] = "(p.nombre LIKE ? OR p.marca LIKE ? OR p.modelo LIKE ?)";
    $params[] = "%$buscar%";
    $params[] = "%$buscar%";
    $params[] = "%$buscar%";
}

$where_clause = implode(" AND ", $where_conditions);

$stmt = $pdo->prepare("
    SELECT p.*, c.nombre as categoria_nombre 
    FROM productos p 
    LEFT JOIN categorias c ON p.categoria_id = c.id 
    WHERE $where_clause 
    ORDER BY p.nombre
");
$stmt->execute($params);
$productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario - Bazar Andy</title>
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
                <li><a href="inventario.php" class="active"><i class="fas fa-boxes"></i> Inventario</a></li>
                <li><a href="dispositivos.php"><i class="fas fa-laptop"></i> Dispositivos</a></li>
                <li><a href="ventas.php"><i class="fas fa-shopping-cart"></i> Ventas</a></li>
                <li><a href="reparaciones.php"><i class="fas fa-tools"></i> Reparaciones</a></li>
                <li><a href="reportes.php"><i class="fas fa-chart-bar"></i> Reportes</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h1><i class="fas fa-boxes"></i> Gestión de Inventario</h1>
                <a href="agregar_producto.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Agregar Producto
                </a>
            </div>

            <!-- Filtros -->
            <div class="form-container">
                <form method="GET" class="filters-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="categoria">Categoría</label>
                            <select name="categoria" id="categoria" class="form-control">
                                <option value="">Todas las categorías</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" 
                                            <?php echo $categoria_filtro == $cat['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="tipo">Tipo</label>
                            <select name="tipo" id="tipo" class="form-control">
                                <option value="">Todos los tipos</option>
                                <option value="ram" <?php echo $tipo_filtro == 'ram' ? 'selected' : ''; ?>>RAM</option>
                                <option value="ssd_sata" <?php echo $tipo_filtro == 'ssd_sata' ? 'selected' : ''; ?>>SSD SATA</option>
                                <option value="nvme_m2" <?php echo $tipo_filtro == 'nvme_m2' ? 'selected' : ''; ?>>NVMe M.2</option>
                                <option value="hdd" <?php echo $tipo_filtro == 'hdd' ? 'selected' : ''; ?>>HDD</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="buscar">Buscar</label>
                            <input type="text" name="buscar" id="buscar" class="form-control" 
                                   placeholder="Nombre, marca o modelo..." 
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

            <!-- Tabla de productos -->
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Categoría</th>
                            <th>Tipo</th>
                            <th>Capacidad</th>
                            <th>Stock</th>
                            <th>Precio</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($productos)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 2rem;">
                                    <i class="fas fa-box-open" style="font-size: 3rem; color: #ccc; margin-bottom: 1rem;"></i>
                                    <p>No se encontraron productos</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($productos as $producto): ?>
                                <tr class="<?php echo $producto['cantidad'] < 5 ? 'stock-bajo' : ''; ?>">
                                    <td>
                                        <strong><?php echo htmlspecialchars($producto['nombre']); ?></strong>
                                        <?php if ($producto['marca']): ?>
                                            <br><small><?php echo htmlspecialchars($producto['marca']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($producto['categoria_nombre']); ?></td>
                                    <td>
                                        <?php
                                        $tipos = [
                                            'ram' => 'RAM',
                                            'ssd_sata' => 'SSD SATA',
                                            'nvme_m2' => 'NVMe M.2',
                                            'hdd' => 'HDD'
                                        ];
                                        echo $tipos[$producto['tipo']] ?? $producto['tipo'];
                                        ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($producto['capacidad'] ?? '-'); ?></td>
                                    <td>
                                        <span class="stock-badge <?php echo $producto['cantidad'] < 5 ? 'stock-bajo' : 'stock-ok'; ?>">
                                            <?php echo $producto['cantidad']; ?>
                                        </span>
                                        <?php if ($producto['tipo'] == 'hdd' && $producto['vida_util']): ?>
                                            <br><small>Vida útil: <?php echo $producto['vida_util']; ?>%</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>$<?php echo number_format($producto['precio'], 2); ?></td>
                                    <td>
                                        <span class="estado-badge estado-<?php echo $producto['estado']; ?>">
                                            <?php echo ucfirst($producto['estado']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="editar_producto.php?id=<?php echo $producto['id']; ?>" 
                                               class="btn btn-sm btn-warning" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="ajustar_stock.php?id=<?php echo $producto['id']; ?>" 
                                               class="btn btn-sm btn-primary" title="Ajustar Stock">
                                                <i class="fas fa-plus-minus"></i>
                                            </a>
                                            <button onclick="eliminarProducto(<?php echo $producto['id']; ?>)" 
                                                    class="btn btn-sm btn-danger" title="Eliminar">
                                                <i class="fas fa-trash"></i>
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

    <script src="assets/js/inventario.js"></script>
</body>
</html>

<style>
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
}

.filters-form .form-row {
    display: grid;
    grid-template-columns: 1fr 1fr 2fr auto;
    gap: 1rem;
    align-items: end;
}

.stock-badge {
    padding: 0.25rem 0.5rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: bold;
}

.stock-ok {
    background: #d4edda;
    color: #155724;
}

.stock-bajo {
    background: #f8d7da;
    color: #721c24;
}

.estado-badge {
    padding: 0.25rem 0.5rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: bold;
}

.estado-nuevo {
    background: #d4edda;
    color: #155724;
}

.estado-usado {
    background: #fff3cd;
    color: #856404;
}

.action-buttons {
    display: flex;
    gap: 0.25rem;
}

.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.8rem;
}

tr.stock-bajo {
    background-color: #fff5f5;
}

@media (max-width: 768px) {
    .filters-form .form-row {
        grid-template-columns: 1fr;
    }
    
    .page-header {
        flex-direction: column;
        gap: 1rem;
        align-items: stretch;
    }
    
    .action-buttons {
        flex-direction: column;
    }
}
</style>