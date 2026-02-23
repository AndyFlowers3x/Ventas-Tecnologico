<?php
session_start();
require_once 'config/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

$producto_id = $_GET['id'] ?? 0;

if (!$producto_id) {
    header('Location: inventario.php');
    exit();
}

// Obtener producto
$stmt = $pdo->prepare("SELECT * FROM productos WHERE id = ? AND activo = 1");
$stmt->execute([$producto_id]);
$producto = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$producto) {
    header('Location: inventario.php');
    exit();
}

// Obtener categorías
$stmt = $pdo->query("SELECT * FROM categorias WHERE activo = 1 ORDER BY nombre");
$categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);

$mensaje = '';
$tipo_mensaje = '';

if ($_POST) {
    try {
        $pdo->beginTransaction();
        
        // Actualizar producto
        $stmt = $pdo->prepare("
            UPDATE productos 
            SET categoria_id = ?, nombre = ?, tipo = ?, capacidad = ?, cantidad = ?, 
                precio = ?, estado = ?, vida_util = ?, numero_serie = ?, marca = ?, 
                modelo = ?, procesador = ?, ram = ?, almacenamiento = ?, notas = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $_POST['categoria_id'],
            $_POST['nombre'],
            $_POST['tipo'],
            $_POST['capacidad'] ?: null,
            $_POST['cantidad'],
            $_POST['precio'],
            $_POST['estado'],
            $_POST['vida_util'] ?: null,
            $_POST['numero_serie'] ?: null,
            $_POST['marca'] ?: null,
            $_POST['modelo'] ?: null,
            $_POST['procesador'] ?: null,
            $_POST['ram'] ?: null,
            $_POST['almacenamiento'] ?: null,
            $_POST['notas'] ?: null,
            $producto_id
        ]);
        
        // Si cambió la cantidad, registrar movimiento
        if ($_POST['cantidad'] != $producto['cantidad']) {
            $diferencia = $_POST['cantidad'] - $producto['cantidad'];
            $tipo_movimiento = $diferencia > 0 ? 'entrada' : 'salida';
            
            $stmt = $pdo->prepare("
                INSERT INTO movimientos_inventario (producto_id, tipo, cantidad, cantidad_anterior, 
                                                  cantidad_nueva, motivo, referencia_tipo, usuario_id) 
                VALUES (?, ?, ?, ?, ?, 'Ajuste por edición', 'ajuste', ?)
            ");
            
            $stmt->execute([
                $producto_id,
                $tipo_movimiento,
                abs($diferencia),
                $producto['cantidad'],
                $_POST['cantidad'],
                $_SESSION['usuario_id']
            ]);
        }
        
        $pdo->commit();
        
        $mensaje = 'Producto actualizado correctamente';
        $tipo_mensaje = 'success';
        
        // Actualizar datos del producto para mostrar
        $producto = array_merge($producto, $_POST);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $mensaje = 'Error al actualizar el producto: ' . $e->getMessage();
        $tipo_mensaje = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Producto - Bazar Andy</title>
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
                <h1><i class="fas fa-edit"></i> Editar Producto</h1>
                <div class="header-actions">
                    <a href="inventario.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Volver al Inventario
                    </a>
                    <a href="ver_producto.php?id=<?php echo $producto_id; ?>" class="btn btn-info">
                        <i class="fas fa-eye"></i> Ver Detalles
                    </a>
                </div>
            </div>

            <?php if ($mensaje): ?>
                <div class="alert alert-<?php echo $tipo_mensaje; ?>">
                    <i class="fas fa-<?php echo $tipo_mensaje === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo $mensaje; ?>
                </div>
            <?php endif; ?>

            <div class="form-container">
                <div class="product-info-header">
                    <h3><i class="fas fa-info-circle"></i> Editando: <?php echo htmlspecialchars($producto['nombre']); ?></h3>
                    <div class="product-meta">
                        <span class="meta-item">
                            <i class="fas fa-calendar"></i>
                            Creado: <?php echo date('d/m/Y', strtotime($producto['fecha_creacion'])); ?>
                        </span>
                        <span class="meta-item">
                            <i class="fas fa-clock"></i>
                            Actualizado: <?php echo date('d/m/Y H:i', strtotime($producto['fecha_actualizacion'])); ?>
                        </span>
                    </div>
                </div>

                <form method="POST" id="producto-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="categoria_id">Categoría *</label>
                            <select name="categoria_id" id="categoria_id" class="form-control" required>
                                <option value="">Seleccionar categoría</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" 
                                            <?php echo $producto['categoria_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="tipo">Tipo *</label>
                            <select name="tipo" id="tipo" class="form-control" required>
                                <option value="">Seleccionar tipo</option>
                                <option value="ram" <?php echo $producto['tipo'] == 'ram' ? 'selected' : ''; ?>>RAM</option>
                                <option value="ssd_sata" <?php echo $producto['tipo'] == 'ssd_sata' ? 'selected' : ''; ?>>SSD SATA</option>
                                <option value="nvme_m2" <?php echo $producto['tipo'] == 'nvme_m2' ? 'selected' : ''; ?>>NVMe M.2</option>
                                <option value="hdd" <?php echo $producto['tipo'] == 'hdd' ? 'selected' : ''; ?>>HDD</option>
                                <option value="dispositivo" <?php echo $producto['tipo'] == 'dispositivo' ? 'selected' : ''; ?>>Dispositivo</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="nombre">Nombre del Producto *</label>
                        <input type="text" name="nombre" id="nombre" class="form-control" required
                               value="<?php echo htmlspecialchars($producto['nombre']); ?>">
                    </div>

                    <!-- Campos específicos por tipo -->
                    <div id="campos-ram" class="campos-tipo" style="display: <?php echo $producto['tipo'] == 'ram' ? 'block' : 'none'; ?>;">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="capacidad-ram">Capacidad</label>
                                <select name="capacidad" id="capacidad-ram" class="form-control">
                                    <option value="">Seleccionar capacidad</option>
                                    <option value="4GB" <?php echo $producto['capacidad'] == '4GB' ? 'selected' : ''; ?>>4GB</option>
                                    <option value="8GB" <?php echo $producto['capacidad'] == '8GB' ? 'selected' : ''; ?>>8GB</option>
                                    <option value="16GB" <?php echo $producto['capacidad'] == '16GB' ? 'selected' : ''; ?>>16GB</option>
                                    <option value="32GB" <?php echo $producto['capacidad'] == '32GB' ? 'selected' : ''; ?>>32GB</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div id="campos-ssd" class="campos-tipo" style="display: <?php echo $producto['tipo'] == 'ssd_sata' ? 'block' : 'none'; ?>;">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="capacidad-ssd">Capacidad</label>
                                <select name="capacidad" id="capacidad-ssd" class="form-control">
                                    <option value="">Seleccionar capacidad</option>
                                    <option value="120GB" <?php echo $producto['capacidad'] == '120GB' ? 'selected' : ''; ?>>120GB</option>
                                    <option value="240GB" <?php echo $producto['capacidad'] == '240GB' ? 'selected' : ''; ?>>240GB</option>
                                    <option value="480GB" <?php echo $producto['capacidad'] == '480GB' ? 'selected' : ''; ?>>480GB</option>
                                    <option value="1TB" <?php echo $producto['capacidad'] == '1TB' ? 'selected' : ''; ?>>1TB</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div id="campos-nvme" class="campos-tipo" style="display: <?php echo $producto['tipo'] == 'nvme_m2' ? 'block' : 'none'; ?>;">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="capacidad-nvme">Capacidad</label>
                                <select name="capacidad" id="capacidad-nvme" class="form-control">
                                    <option value="">Seleccionar capacidad</option>
                                    <option value="256GB" <?php echo $producto['capacidad'] == '256GB' ? 'selected' : ''; ?>>256GB</option>
                                    <option value="512GB" <?php echo $producto['capacidad'] == '512GB' ? 'selected' : ''; ?>>512GB</option>
                                    <option value="1TB" <?php echo $producto['capacidad'] == '1TB' ? 'selected' : ''; ?>>1TB</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div id="campos-hdd" class="campos-tipo" style="display: <?php echo $producto['tipo'] == 'hdd' ? 'block' : 'none'; ?>;">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="capacidad-hdd">Capacidad</label>
                                <select name="capacidad" id="capacidad-hdd" class="form-control">
                                    <option value="">Seleccionar capacidad</option>
                                    <option value="120GB" <?php echo $producto['capacidad'] == '120GB' ? 'selected' : ''; ?>>120GB</option>
                                    <option value="240GB" <?php echo $producto['capacidad'] == '240GB' ? 'selected' : ''; ?>>240GB</option>
                                    <option value="480GB" <?php echo $producto['capacidad'] == '480GB' ? 'selected' : ''; ?>>480GB</option>
                                    <option value="1TB" <?php echo $producto['capacidad'] == '1TB' ? 'selected' : ''; ?>>1TB</option>
                                    <option value="2TB" <?php echo $producto['capacidad'] == '2TB' ? 'selected' : ''; ?>>2TB</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="vida_util">Vida Útil (%)</label>
                                <input type="number" name="vida_util" id="vida_util" class="form-control" 
                                       min="0" max="100" value="<?php echo htmlspecialchars($producto['vida_util'] ?? '100'); ?>">
                            </div>
                        </div>
                    </div>

                    <div id="campos-dispositivo" class="campos-tipo" style="display: <?php echo $producto['tipo'] == 'dispositivo' ? 'block' : 'none'; ?>;">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="marca">Marca</label>
                                <input type="text" name="marca" id="marca" class="form-control"
                                       value="<?php echo htmlspecialchars($producto['marca'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="modelo">Modelo</label>
                                <input type="text" name="modelo" id="modelo" class="form-control"
                                       value="<?php echo htmlspecialchars($producto['modelo'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="procesador">Procesador</label>
                                <input type="text" name="procesador" id="procesador" class="form-control"
                                       value="<?php echo htmlspecialchars($producto['procesador'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="ram">RAM</label>
                                <input type="text" name="ram" id="ram" class="form-control"
                                       value="<?php echo htmlspecialchars($producto['ram'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="almacenamiento">Almacenamiento</label>
                            <input type="text" name="almacenamiento" id="almacenamiento" class="form-control"
                                   value="<?php echo htmlspecialchars($producto['almacenamiento'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="numero_serie">Número de Serie</label>
                            <input type="text" name="numero_serie" id="numero_serie" class="form-control"
                                   value="<?php echo htmlspecialchars($producto['numero_serie'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="cantidad">Cantidad *</label>
                            <div class="quantity-input">
                                <input type="number" name="cantidad" id="cantidad" class="form-control" required min="0"
                                       value="<?php echo htmlspecialchars($producto['cantidad']); ?>">
                                <small class="form-text">Cantidad anterior: <?php echo $producto['cantidad']; ?></small>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="precio">Precio *</label>
                            <input type="number" name="precio" id="precio" class="form-control" required min="0" step="0.01"
                                   value="<?php echo htmlspecialchars($producto['precio']); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="estado">Estado *</label>
                            <select name="estado" id="estado" class="form-control" required>
                                <option value="nuevo" <?php echo $producto['estado'] == 'nuevo' ? 'selected' : ''; ?>>Nuevo</option>
                                <option value="usado" <?php echo $producto['estado'] == 'usado' ? 'selected' : ''; ?>>Usado</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="notas">Notas</label>
                        <textarea name="notas" id="notas" class="form-control" rows="3"><?php echo htmlspecialchars($producto['notas'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Actualizar Producto
                        </button>
                        <a href="inventario.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                        <button type="button" class="btn btn-danger" onclick="confirmarEliminacion()">
                            <i class="fas fa-trash"></i> Eliminar Producto
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script src="assets/js/editar_producto.js"></script>
    <script>
        const productoId = <?php echo $producto_id; ?>;
    </script>
</body>
</html>

<style>
.header-actions {
    display: flex;
    gap: 1rem;
}

.product-info-header {
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    padding: 2rem;
    border-radius: var(--border-radius);
    margin-bottom: 2rem;
    border-left: 4px solid var(--accent-color);
}

.product-info-header h3 {
    margin: 0 0 1rem 0;
    color: var(--primary-color);
    font-size: 1.3rem;
}

.product-meta {
    display: flex;
    gap: 2rem;
    flex-wrap: wrap;
}

.meta-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--text-muted);
    font-size: 0.9rem;
}

.meta-item i {
    color: var(--accent-color);
}

.quantity-input small {
    color: var(--text-muted);
    font-size: 0.8rem;
    margin-top: 0.25rem;
    display: block;
}

.form-actions {
    display: flex;
    gap: 1rem;
    margin-top: 2rem;
    padding-top: 2rem;
    border-top: 2px solid var(--border-color);
    justify-content: flex-end;
}

@media (max-width: 768px) {
    .header-actions {
        flex-direction: column;
    }
    
    .product-meta {
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .form-actions {
        flex-direction: column;
    }
}
</style>