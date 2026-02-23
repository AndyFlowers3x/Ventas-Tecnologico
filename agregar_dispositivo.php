<?php
session_start();
require_once 'config/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

$mensaje = '';
$tipo_mensaje = '';

if ($_POST) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO dispositivos (nombre, tipo, marca, modelo, procesador, memoria_ram, 
                                    almacenamiento_tipo, almacenamiento_detalle, expansion_discos, 
                                    tarjeta_grafica, precio_actual, precio_remate, disponibilidad, 
                                    numero_serie, estado_general, defectos_esteticos, faltantes, 
                                    especificaciones_adicionales, notas) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $_POST['nombre'],
            $_POST['tipo'],
            $_POST['marca'],
            $_POST['modelo'],
            $_POST['procesador'],
            $_POST['memoria_ram'],
            $_POST['almacenamiento_tipo'],
            $_POST['almacenamiento_detalle'] ?: null,
            isset($_POST['expansion_discos']) ? 1 : 0,
            $_POST['tarjeta_grafica'] ?: null,
            $_POST['precio_actual'],
            $_POST['precio_remate'] ?: null,
            $_POST['disponibilidad'],
            $_POST['numero_serie'] ?: null,
            $_POST['estado_general'] ?: null,
            $_POST['defectos_esteticos'] ?: null,
            $_POST['faltantes'] ?: null,
            $_POST['especificaciones_adicionales'] ?: null,
            $_POST['notas'] ?: null
        ]);
        
        $mensaje = 'Dispositivo agregado correctamente';
        $tipo_mensaje = 'success';
        
        // Limpiar formulario
        $_POST = [];
        
    } catch (Exception $e) {
        $mensaje = 'Error al agregar el dispositivo: ' . $e->getMessage();
        $tipo_mensaje = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Dispositivo - Bazar Andy</title>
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
                <h1><i class="fas fa-plus"></i> Agregar Dispositivo</h1>
                <a href="dispositivos.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver a Dispositivos
                </a>
            </div>

            <?php if ($mensaje): ?>
                <div class="alert alert-<?php echo $tipo_mensaje; ?>">
                    <i class="fas fa-<?php echo $tipo_mensaje === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo $mensaje; ?>
                </div>
            <?php endif; ?>

            <div class="form-container">
                <form method="POST" id="dispositivo-form">
                    <!-- Información básica -->
                    <div class="form-section">
                        <h3><i class="fas fa-info-circle"></i> Información Básica</h3>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nombre">Nombre del Dispositivo *</label>
                                <input type="text" name="nombre" id="nombre" class="form-control" required
                                       placeholder="Ej: Laptop HP Pavilion 15"
                                       value="<?php echo htmlspecialchars($_POST['nombre'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="tipo">Tipo *</label>
                                <select name="tipo" id="tipo" class="form-control" required>
                                    <option value="">Seleccionar tipo</option>
                                    <option value="laptop" <?php echo ($_POST['tipo'] ?? '') == 'laptop' ? 'selected' : ''; ?>>Laptop</option>
                                    <option value="pc_escritorio" <?php echo ($_POST['tipo'] ?? '') == 'pc_escritorio' ? 'selected' : ''; ?>>PC de Escritorio</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="marca">Marca *</label>
                                <input type="text" name="marca" id="marca" class="form-control" required
                                       placeholder="Ej: HP, Dell, Lenovo, ASUS"
                                       value="<?php echo htmlspecialchars($_POST['marca'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="modelo">Modelo *</label>
                                <input type="text" name="modelo" id="modelo" class="form-control" required
                                       placeholder="Ej: Pavilion 15-eh1001la"
                                       value="<?php echo htmlspecialchars($_POST['modelo'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Especificaciones técnicas -->
                    <div class="form-section">
                        <h3><i class="fas fa-microchip"></i> Especificaciones Técnicas</h3>
                        
                        <div class="form-group">
                            <label for="procesador">Procesador *</label>
                            <input type="text" name="procesador" id="procesador" class="form-control" required
                                   placeholder="Ej: Intel Core i5-1135G7 2.4GHz"
                                   value="<?php echo htmlspecialchars($_POST['procesador'] ?? ''); ?>">
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="memoria_ram">Memoria RAM *</label>
                                <input type="text" name="memoria_ram" id="memoria_ram" class="form-control" required
                                       placeholder="Ej: 8GB DDR4 (1x8GB)"
                                       value="<?php echo htmlspecialchars($_POST['memoria_ram'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="almacenamiento_tipo">Tipo de Almacenamiento *</label>
                                <select name="almacenamiento_tipo" id="almacenamiento_tipo" class="form-control" required>
                                    <option value="">Seleccionar tipo</option>
                                    <option value="m2" <?php echo ($_POST['almacenamiento_tipo'] ?? '') == 'm2' ? 'selected' : ''; ?>>M.2 NVMe</option>
                                    <option value="sata" <?php echo ($_POST['almacenamiento_tipo'] ?? '') == 'sata' ? 'selected' : ''; ?>>SATA</option>
                                    <option value="hibrido" <?php echo ($_POST['almacenamiento_tipo'] ?? '') == 'hibrido' ? 'selected' : ''; ?>>Híbrido (M.2 + SATA)</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="almacenamiento_detalle">Detalle del Almacenamiento</label>
                            <textarea name="almacenamiento_detalle" id="almacenamiento_detalle" class="form-control" rows="2"
                                      placeholder="Ej: SSD NVMe 512GB M.2 + slot SATA libre"><?php echo htmlspecialchars($_POST['almacenamiento_detalle'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="tarjeta_grafica">Tarjeta Gráfica</label>
                                <input type="text" name="tarjeta_grafica" id="tarjeta_grafica" class="form-control"
                                       placeholder="Ej: NVIDIA GeForce RTX 3060 6GB"
                                       value="<?php echo htmlspecialchars($_POST['tarjeta_grafica'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="expansion_discos" value="1" 
                                               <?php echo isset($_POST['expansion_discos']) ? 'checked' : ''; ?>>
                                        <span class="checkmark"></span>
                                        Permite expansión (2 discos)
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Precios y disponibilidad -->
                    <div class="form-section">
                        <h3><i class="fas fa-dollar-sign"></i> Precios y Disponibilidad</h3>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="precio_actual">Precio Actual *</label>
                                <input type="number" name="precio_actual" id="precio_actual" class="form-control" 
                                       required min="0" step="0.01"
                                       value="<?php echo htmlspecialchars($_POST['precio_actual'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="precio_remate">Precio de Remate</label>
                                <input type="number" name="precio_remate" id="precio_remate" class="form-control" 
                                       min="0" step="0.01"
                                       value="<?php echo htmlspecialchars($_POST['precio_remate'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="disponibilidad">Disponibilidad *</label>
                                <select name="disponibilidad" id="disponibilidad" class="form-control" required>
                                    <option value="disponible" <?php echo ($_POST['disponibilidad'] ?? '') == 'disponible' ? 'selected' : ''; ?>>Disponible</option>
                                    <option value="vendido" <?php echo ($_POST['disponibilidad'] ?? '') == 'vendido' ? 'selected' : ''; ?>>Vendido</option>
                                    <option value="reparacion" <?php echo ($_POST['disponibilidad'] ?? '') == 'reparacion' ? 'selected' : ''; ?>>En Reparación</option>
                                    <option value="reservado" <?php echo ($_POST['disponibilidad'] ?? '') == 'reservado' ? 'selected' : ''; ?>>Reservado</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Estado y condición -->
                    <div class="form-section">
                        <h3><i class="fas fa-clipboard-check"></i> Estado y Condición</h3>
                        
                        <div class="form-group">
                            <label for="numero_serie">Número de Serie</label>
                            <input type="text" name="numero_serie" id="numero_serie" class="form-control"
                                   value="<?php echo htmlspecialchars($_POST['numero_serie'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="estado_general">Estado General del Equipo</label>
                            <textarea name="estado_general" id="estado_general" class="form-control" rows="3"
                                      placeholder="Describe el estado general del dispositivo..."><?php echo htmlspecialchars($_POST['estado_general'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="defectos_esteticos">Defectos Estéticos</label>
                                <textarea name="defectos_esteticos" id="defectos_esteticos" class="form-control" rows="2"
                                          placeholder="Rayones, golpes, desgaste, etc."><?php echo htmlspecialchars($_POST['defectos_esteticos'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="faltantes">Faltantes</label>
                                <textarea name="faltantes" id="faltantes" class="form-control" rows="2"
                                          placeholder="Tornillos, cargador, piezas, etc."><?php echo htmlspecialchars($_POST['faltantes'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Información adicional -->
                    <div class="form-section">
                        <h3><i class="fas fa-info"></i> Información Adicional</h3>
                        
                        <div class="form-group">
                            <label for="especificaciones_adicionales">Especificaciones Adicionales</label>
                            <textarea name="especificaciones_adicionales" id="especificaciones_adicionales" class="form-control" rows="3"
                                      placeholder="Pantalla, conectividad, características especiales, etc."><?php echo htmlspecialchars($_POST['especificaciones_adicionales'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="notas">Notas</label>
                            <textarea name="notas" id="notas" class="form-control" rows="3"
                                      placeholder="Observaciones adicionales..."><?php echo htmlspecialchars($_POST['notas'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar Dispositivo
                        </button>
                        <a href="dispositivos.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script src="assets/js/agregar_dispositivo.js"></script>
</body>
</html>

<style>
.form-section {
    margin-bottom: 3rem;
    padding: 2rem;
    background: #f8f9fa;
    border-radius: var(--border-radius);
    border-left: 4px solid var(--accent-color);
}

.form-section h3 {
    margin: 0 0 2rem 0;
    color: var(--primary-color);
    font-size: 1.2rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.checkbox-group {
    display: flex;
    align-items: center;
    height: 100%;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    cursor: pointer;
    font-weight: 500;
    color: var(--primary-color);
}

.checkbox-label input[type="checkbox"] {
    display: none;
}

.checkmark {
    width: 20px;
    height: 20px;
    border: 2px solid var(--border-color);
    border-radius: 4px;
    position: relative;
    transition: var(--transition);
}

.checkbox-label input[type="checkbox"]:checked + .checkmark {
    background: var(--accent-color);
    border-color: var(--accent-color);
}

.checkbox-label input[type="checkbox"]:checked + .checkmark::after {
    content: '✓';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    color: white;
    font-weight: bold;
    font-size: 0.9rem;
}

.form-actions {
    display: flex;
    gap: 1rem;
    margin-top: 3rem;
    padding-top: 2rem;
    border-top: 2px solid var(--border-color);
    justify-content: flex-end;
}

@media (max-width: 768px) {
    .form-section {
        padding: 1.5rem;
    }
    
    .form-actions {
        flex-direction: column;
    }
}
</style>