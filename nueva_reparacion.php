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
        $pdo->beginTransaction();
        
        // Generar folio único
        $folio = generarFolioReparacion();
        
        // Insertar reparación
        $stmt = $pdo->prepare("
            INSERT INTO reparaciones (folio, cliente_nombre, cliente_telefono, equipo, 
                                    problema_reportado, estado_general_equipo, como_se_recibio, 
                                    errores_fallas_detectadas, defectos_esteticos, faltantes, 
                                    observaciones_tecnicas, tiempo_estimado_horas, prioridad, notas) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $folio,
            $_POST['cliente_nombre'],
            $_POST['cliente_telefono'],
            $_POST['equipo'],
            $_POST['problema_reportado'],
            $_POST['estado_general_equipo'] ?: null,
            $_POST['como_se_recibio'] ?: null,
            $_POST['errores_fallas_detectadas'] ?: null,
            $_POST['defectos_esteticos'] ?: null,
            $_POST['faltantes'] ?: null,
            $_POST['observaciones_tecnicas'] ?: null,
            $_POST['tiempo_estimado_horas'] ?: null,
            $_POST['prioridad'],
            $_POST['notas'] ?: null
        ]);
        
        $pdo->commit();
        
        $mensaje = "Reparación registrada correctamente con folio: $folio";
        $tipo_mensaje = 'success';
        
        // Limpiar formulario
        $_POST = [];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $mensaje = 'Error al registrar la reparación: ' . $e->getMessage();
        $tipo_mensaje = 'danger';
    }
}

function generarFolioReparacion() {
    global $pdo;
    
    // Generar folio con formato: R-YYYYMMDD-NNNN
    $fecha = date('Ymd');
    
    // Obtener el último número del día
    $stmt = $pdo->prepare("
        SELECT folio FROM reparaciones 
        WHERE folio LIKE ? 
        ORDER BY folio DESC 
        LIMIT 1
    ");
    $stmt->execute(["R-$fecha-%"]);
    $ultimo_folio = $stmt->fetchColumn();
    
    if ($ultimo_folio) {
        $numero = intval(substr($ultimo_folio, -4)) + 1;
    } else {
        $numero = 1;
    }
    
    return sprintf("R-%s-%04d", $fecha, $numero);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva Reparación - Bazar Andy</title>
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
                <h1><i class="fas fa-plus-circle"></i> Nueva Reparación</h1>
                <a href="reparaciones.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver a Reparaciones
                </a>
            </div>

            <?php if ($mensaje): ?>
                <div class="alert alert-<?php echo $tipo_mensaje; ?>">
                    <i class="fas fa-<?php echo $tipo_mensaje === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo $mensaje; ?>
                </div>
            <?php endif; ?>

            <div class="form-container">
                <form method="POST" id="reparacion-form">
                    <!-- Información del cliente -->
                    <div class="form-section">
                        <h3><i class="fas fa-user"></i> Información del Cliente</h3>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="cliente_nombre">Nombre del Cliente *</label>
                                <input type="text" name="cliente_nombre" id="cliente_nombre" class="form-control" required
                                       value="<?php echo htmlspecialchars($_POST['cliente_nombre'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="cliente_telefono">Teléfono *</label>
                                <input type="tel" name="cliente_telefono" id="cliente_telefono" class="form-control" required
                                       value="<?php echo htmlspecialchars($_POST['cliente_telefono'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Información del equipo -->
                    <div class="form-section">
                        <h3><i class="fas fa-laptop"></i> Información del Equipo</h3>
                        
                        <div class="form-group">
                            <label for="equipo">Equipo *</label>
                            <input type="text" name="equipo" id="equipo" class="form-control" required
                                   placeholder="Ej: Laptop HP Pavilion 15, PC Dell Optiplex"
                                   value="<?php echo htmlspecialchars($_POST['equipo'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="problema_reportado">Problema Reportado por el Cliente *</label>
                            <textarea name="problema_reportado" id="problema_reportado" class="form-control" rows="3" required
                                      placeholder="Describe el problema tal como lo reporta el cliente..."><?php echo htmlspecialchars($_POST['problema_reportado'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <!-- Estado del equipo al recibirlo -->
                    <div class="form-section">
                        <h3><i class="fas fa-clipboard-check"></i> Estado del Equipo al Recibirlo</h3>
                        
                        <div class="form-group">
                            <label for="estado_general_equipo">Estado General del Equipo</label>
                            <textarea name="estado_general_equipo" id="estado_general_equipo" class="form-control" rows="3"
                                      placeholder="Describe el estado físico general del equipo..."><?php echo htmlspecialchars($_POST['estado_general_equipo'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="como_se_recibio">Nota sobre Cómo se Recibió el Equipo</label>
                            <textarea name="como_se_recibio" id="como_se_recibio" class="form-control" rows="3"
                                      placeholder="Condiciones en las que el cliente entregó el equipo, contexto del problema..."><?php echo htmlspecialchars($_POST['como_se_recibio'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="defectos_esteticos">Defectos Estéticos</label>
                                <textarea name="defectos_esteticos" id="defectos_esteticos" class="form-control" rows="3"
                                          placeholder="Rayones, golpes, desgaste, roturas, etc."><?php echo htmlspecialchars($_POST['defectos_esteticos'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="faltantes">Faltantes</label>
                                <textarea name="faltantes" id="faltantes" class="form-control" rows="3"
                                          placeholder="Tornillos, cargador, batería, piezas faltantes, etc."><?php echo htmlspecialchars($_POST['faltantes'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Diagnóstico técnico -->
                    <div class="form-section">
                        <h3><i class="fas fa-stethoscope"></i> Diagnóstico Técnico</h3>
                        
                        <div class="form-group">
                            <label for="errores_fallas_detectadas">Errores o Fallas Detectadas</label>
                            <textarea name="errores_fallas_detectadas" id="errores_fallas_detectadas" class="form-control" rows="4"
                                      placeholder="Detalla los errores técnicos encontrados durante el diagnóstico..."><?php echo htmlspecialchars($_POST['errores_fallas_detectadas'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="observaciones_tecnicas">Observaciones Técnicas</label>
                            <textarea name="observaciones_tecnicas" id="observaciones_tecnicas" class="form-control" rows="3"
                                      placeholder="Observaciones técnicas adicionales, recomendaciones, etc."><?php echo htmlspecialchars($_POST['observaciones_tecnicas'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <!-- Gestión de la reparación -->
                    <div class="form-section">
                        <h3><i class="fas fa-cogs"></i> Gestión de la Reparación</h3>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="prioridad">Prioridad *</label>
                                <select name="prioridad" id="prioridad" class="form-control" required>
                                    <option value="media" <?php echo ($_POST['prioridad'] ?? '') == 'media' ? 'selected' : ''; ?>>Media</option>
                                    <option value="baja" <?php echo ($_POST['prioridad'] ?? '') == 'baja' ? 'selected' : ''; ?>>Baja</option>
                                    <option value="alta" <?php echo ($_POST['prioridad'] ?? '') == 'alta' ? 'selected' : ''; ?>>Alta</option>
                                    <option value="urgente" <?php echo ($_POST['prioridad'] ?? '') == 'urgente' ? 'selected' : ''; ?>>Urgente</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="tiempo_estimado_horas">Tiempo Estimado (horas)</label>
                                <input type="number" name="tiempo_estimado_horas" id="tiempo_estimado_horas" class="form-control" 
                                       min="1" max="200" step="0.5"
                                       value="<?php echo htmlspecialchars($_POST['tiempo_estimado_horas'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Notas adicionales -->
                    <div class="form-section">
                        <h3><i class="fas fa-sticky-note"></i> Notas Adicionales</h3>
                        
                        <div class="form-group">
                            <label for="notas">Notas Generales</label>
                            <textarea name="notas" id="notas" class="form-control" rows="3"
                                      placeholder="Cualquier información adicional relevante..."><?php echo htmlspecialchars($_POST['notas'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Registrar Reparación
                        </button>
                        <a href="reparaciones.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script src="assets/js/nueva_reparacion.js"></script>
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

.form-section:nth-child(1) { border-left-color: var(--info-color); }
.form-section:nth-child(2) { border-left-color: var(--accent-color); }
.form-section:nth-child(3) { border-left-color: var(--warning-color); }
.form-section:nth-child(4) { border-left-color: var(--danger-color); }
.form-section:nth-child(5) { border-left-color: var(--success-color); }
.form-section:nth-child(6) { border-left-color: var(--primary-color); }

.form-actions {
    display: flex;
    gap: 1rem;
    margin-top: 3rem;
    padding-top: 2rem;
    border-top: 2px solid var(--border-color);
    justify-content: flex-end;
}

/* Estilos para prioridades */
#prioridad option[value="baja"] { color: #28a745; }
#prioridad option[value="media"] { color: #ffc107; }
#prioridad option[value="alta"] { color: #fd7e14; }
#prioridad option[value="urgente"] { color: #dc3545; }

@media (max-width: 768px) {
    .form-section {
        padding: 1.5rem;
    }
    
    .form-actions {
        flex-direction: column;
    }
}
</style>