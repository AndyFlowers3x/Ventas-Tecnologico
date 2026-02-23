<?php
session_start();
require_once 'config/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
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
        
        // Insertar producto
        $stmt = $pdo->prepare("
            INSERT INTO productos (categoria_id, nombre, tipo, capacidad, cantidad, precio, estado, 
                                 vida_util, numero_serie, marca, modelo, procesador, ram, 
                                 almacenamiento, notas) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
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
            $_POST['notas'] ?: null
        ]);
        
        $producto_id = $pdo->lastInsertId();
        
        // Registrar movimiento de inventario
        $stmt = $pdo->prepare("
            INSERT INTO movimientos_inventario (producto_id, tipo, cantidad, cantidad_anterior, 
                                              cantidad_nueva, motivo, referencia_tipo, usuario_id) 
            VALUES (?, 'entrada', ?, 0, ?, 'Producto agregado', 'ajuste', ?)
        ");
        
        $stmt->execute([
            $producto_id,
            $_POST['cantidad'],
            $_POST['cantidad'],
            $_SESSION['usuario_id']
        ]);
        
        $pdo->commit();
        
        $mensaje = 'Producto agregado correctamente';
        $tipo_mensaje = 'success';
        
        // Limpiar formulario
        $_POST = [];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $mensaje = 'Error al agregar el producto: ' . $e->getMessage();
        $tipo_mensaje = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Producto - Bazar Andy</title>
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
                <h1><i class="fas fa-plus"></i> Agregar Producto</h1>
                <a href="inventario.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver al Inventario
                </a>
            </div>

            <?php if ($mensaje): ?>
                <div class="alert alert-<?php echo $tipo_mensaje; ?>">
                    <i class="fas fa-<?php echo $tipo_mensaje === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo $mensaje; ?>
                </div>
            <?php endif; ?>

            <div class="form-container">
                <form method="POST" id="producto-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="categoria_id">Categoría *</label>
                            <select name="categoria_id" id="categoria_id" class="form-control" required>
                                <option value="">Seleccionar categoría</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" 
                                            <?php echo ($_POST['categoria_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="tipo">Tipo *</label>
                            <select name="tipo" id="tipo" class="form-control" required>
                                <option value="">Seleccionar tipo</option>
                                <option value="ram" <?php echo ($_POST['tipo'] ?? '') == 'ram' ? 'selected' : ''; ?>>RAM</option>
                                <option value="ssd_sata" <?php echo ($_POST['tipo'] ?? '') == 'ssd_sata' ? 'selected' : ''; ?>>SSD SATA</option>
                                <option value="nvme_m2" <?php echo ($_POST['tipo'] ?? '') == 'nvme_m2' ? 'selected' : ''; ?>>NVMe M.2</option>
                                <option value="hdd" <?php echo ($_POST['tipo'] ?? '') == 'hdd' ? 'selected' : ''; ?>>HDD</option>
                                <option value="dispositivo" <?php echo ($_POST['tipo'] ?? '') == 'dispositivo' ? 'selected' : ''; ?>>Dispositivo</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="nombre">Nombre del Producto *</label>
                        <input type="text" name="nombre" id="nombre" class="form-control" required
                               value="<?php echo htmlspecialchars($_POST['nombre'] ?? ''); ?>">
                    </div>

                    <!-- Campos específicos por tipo -->
                    <div id="campos-ram" class="campos-tipo" style="display: none;">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="capacidad-ram">Capacidad</label>
                                <select name="capacidad" id="capacidad-ram" class="form-control">
                                    <option value="">Seleccionar capacidad</option>
                                    <option value="4GB">4GB</option>
                                    <option value="8GB">8GB</option>
                                    <option value="16GB">16GB</option>
                                    <option value="32GB">32GB</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div id="campos-ssd" class="campos-tipo" style="display: none;">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="capacidad-ssd">Capacidad</label>
                                <select name="capacidad" id="capacidad-ssd" class="form-control">
                                    <option value="">Seleccionar capacidad</option>
                                    <option value="120GB">120GB</option>
                                    <option value="240GB">240GB</option>
                                    <option value="480GB">480GB</option>
                                    <option value="1TB">1TB</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div id="campos-nvme" class="campos-tipo" style="display: none;">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="capacidad-nvme">Capacidad</label>
                                <select name="capacidad" id="capacidad-nvme" class="form-control">
                                    <option value="">Seleccionar capacidad</option>
                                    <option value="256GB">256GB</option>
                                    <option value="512GB">512GB</option>
                                    <option value="1TB">1TB</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div id="campos-hdd" class="campos-tipo" style="display: none;">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="capacidad-hdd">Capacidad</label>
                                <select name="capacidad" id="capacidad-hdd" class="form-control">
                                    <option value="">Seleccionar capacidad</option>
                                    <option value="120GB">120GB</option>
                                    <option value="240GB">240GB</option>
                                    <option value="480GB">480GB</option>
                                    <option value="1TB">1TB</option>
                                    <option value="2TB">2TB</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="vida_util">Vida Útil (%)</label>
                                <input type="number" name="vida_util" id="vida_util" class="form-control" 
                                       min="0" max="100" value="<?php echo htmlspecialchars($_POST['vida_util'] ?? '100'); ?>">
                            </div>
                        </div>
                    </div>

                    <div id="campos-dispositivo" class="campos-tipo" style="display: none;">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="marca">Marca</label>
                                <input type="text" name="marca" id="marca" class="form-control"
                                       value="<?php echo htmlspecialchars($_POST['marca'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="modelo">Modelo</label>
                                <input type="text" name="modelo" id="modelo" class="form-control"
                                       value="<?php echo htmlspecialchars($_POST['modelo'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="procesador">Procesador</label>
                                <input type="text" name="procesador" id="procesador" class="form-control"
                                       value="<?php echo htmlspecialchars($_POST['procesador'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="ram">RAM</label>
                                <input type="text" name="ram" id="ram" class="form-control"
                                       value="<?php echo htmlspecialchars($_POST['ram'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="almacenamiento">Almacenamiento</label>
                            <input type="text" name="almacenamiento" id="almacenamiento" class="form-control"
                                   value="<?php echo htmlspecialchars($_POST['almacenamiento'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="numero_serie">Número de Serie</label>
                            <input type="text" name="numero_serie" id="numero_serie" class="form-control"
                                   value="<?php echo htmlspecialchars($_POST['numero_serie'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="cantidad">Cantidad *</label>
                            <input type="number" name="cantidad" id="cantidad" class="form-control" required min="0"
                                   value="<?php echo htmlspecialchars($_POST['cantidad'] ?? '1'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="precio">Precio *</label>
                            <input type="number" name="precio" id="precio" class="form-control" required min="0" step="0.01"
                                   value="<?php echo htmlspecialchars($_POST['precio'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="estado">Estado *</label>
                            <select name="estado" id="estado" class="form-control" required>
                                <option value="nuevo" <?php echo ($_POST['estado'] ?? '') == 'nuevo' ? 'selected' : ''; ?>>Nuevo</option>
                                <option value="usado" <?php echo ($_POST['estado'] ?? '') == 'usado' ? 'selected' : ''; ?>>Usado</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="notas">Notas</label>
                        <textarea name="notas" id="notas" class="form-control" rows="3"><?php echo htmlspecialchars($_POST['notas'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar Producto
                        </button>
                        <a href="inventario.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script src="assets/js/agregar_producto.js"></script>
</body>
</html>

<style>
.form-actions {
    display: flex;
    gap: 1rem;
    margin-top: 2rem;
    padding-top: 2rem;
    border-top: 1px solid #eee;
}

.campos-tipo {
    margin: 1rem 0;
    padding: 1rem;
    background: #f8f9fa;
    border-radius: 5px;
    border-left: 4px solid var(--accent-color);
}

.btn-secondary {
    background: #6c757d;
    color: white;
}

.btn-secondary:hover {
    background: #5a6268;
}
</style>