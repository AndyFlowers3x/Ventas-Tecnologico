<?php
header('Content-Type: application/json');
session_start();
require_once '../config/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

try {
    switch ($method) {
        case 'GET':
            handleGet();
            break;
        case 'POST':
            handlePost($input);
            break;
        case 'PUT':
            handlePut($input);
            break;
        case 'DELETE':
            handleDelete($input);
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error del servidor: ' . $e->getMessage()]);
}

function handleGet() {
    global $pdo;
    
    if (isset($_GET['id'])) {
        // Obtener reparación específica con componentes
        $stmt = $pdo->prepare("
            SELECT r.*, 
                   GROUP_CONCAT(
                       CONCAT(rc.cantidad, 'x ', p.nombre, ' ($', rc.precio_unitario, ')')
                       SEPARATOR '; '
                   ) as componentes_detalle
            FROM reparaciones r 
            LEFT JOIN reparacion_componentes rc ON r.id = rc.reparacion_id 
            LEFT JOIN productos p ON rc.producto_id = p.id 
            WHERE r.id = ?
            GROUP BY r.id
        ");
        $stmt->execute([$_GET['id']]);
        $reparacion = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($reparacion) {
            // Obtener componentes utilizados
            $stmt = $pdo->prepare("
                SELECT rc.*, p.nombre as producto_nombre 
                FROM reparacion_componentes rc 
                LEFT JOIN productos p ON rc.producto_id = p.id 
                WHERE rc.reparacion_id = ?
            ");
            $stmt->execute([$_GET['id']]);
            $reparacion['componentes'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $reparacion]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Reparación no encontrada']);
        }
    } else {
        // Obtener todas las reparaciones con paginación
        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 50;
        $offset = ($page - 1) * $limit;
        
        $stmt = $pdo->prepare("
            SELECT r.*, 
                   COUNT(rc.id) as componentes_utilizados,
                   SUM(rc.cantidad * rc.precio_unitario) as costo_componentes
            FROM reparaciones r 
            LEFT JOIN reparacion_componentes rc ON r.id = rc.reparacion_id 
            GROUP BY r.id 
            ORDER BY r.fecha_ingreso DESC 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$limit, $offset]);
        $reparaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Contar total de reparaciones
        $stmt = $pdo->query("SELECT COUNT(*) FROM reparaciones");
        $total = $stmt->fetchColumn();
        
        echo json_encode([
            'success' => true, 
            'data' => $reparaciones,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit)
            ]
        ]);
    }
}

function handlePost($input) {
    global $pdo;
    
    // Validar datos requeridos
    $required = ['cliente_nombre', 'cliente_telefono', 'equipo', 'problema_reportado'];
    foreach ($required as $field) {
        if (!isset($input[$field]) || $input[$field] === '') {
            echo json_encode(['success' => false, 'message' => "El campo $field es requerido"]);
            return;
        }
    }
    
    $pdo->beginTransaction();
    
    try {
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
            $input['cliente_nombre'],
            $input['cliente_telefono'],
            $input['equipo'],
            $input['problema_reportado'],
            $input['estado_general_equipo'] ?? null,
            $input['como_se_recibio'] ?? null,
            $input['errores_fallas_detectadas'] ?? null,
            $input['defectos_esteticos'] ?? null,
            $input['faltantes'] ?? null,
            $input['observaciones_tecnicas'] ?? null,
            $input['tiempo_estimado_horas'] ?? null,
            $input['prioridad'] ?? 'media',
            $input['notas'] ?? null
        ]);
        
        $reparacion_id = $pdo->lastInsertId();
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Reparación registrada correctamente',
            'reparacion_id' => $reparacion_id,
            'folio' => $folio
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error al registrar la reparación: ' . $e->getMessage()]);
    }
}

function handlePut($input) {
    global $pdo;
    
    if (!isset($input['id'])) {
        echo json_encode(['success' => false, 'message' => 'ID requerido']);
        return;
    }
    
    if (isset($input['action']) && $input['action'] === 'cambiar_estado') {
        cambiarEstado($input);
        return;
    }
    
    // Actualizar reparación completa
    try {
        $stmt = $pdo->prepare("
            UPDATE reparaciones 
            SET cliente_nombre = ?, cliente_telefono = ?, equipo = ?, problema_reportado = ?, 
                estado_general_equipo = ?, como_se_recibio = ?, errores_fallas_detectadas = ?, 
                defectos_esteticos = ?, faltantes = ?, observaciones_tecnicas = ?, 
                tiempo_estimado_horas = ?, prioridad = ?, notas = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $input['cliente_nombre'],
            $input['cliente_telefono'],
            $input['equipo'],
            $input['problema_reportado'],
            $input['estado_general_equipo'] ?? null,
            $input['como_se_recibio'] ?? null,
            $input['errores_fallas_detectadas'] ?? null,
            $input['defectos_esteticos'] ?? null,
            $input['faltantes'] ?? null,
            $input['observaciones_tecnicas'] ?? null,
            $input['tiempo_estimado_horas'] ?? null,
            $input['prioridad'] ?? 'media',
            $input['notas'] ?? null,
            $input['id']
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Reparación actualizada correctamente']);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al actualizar la reparación: ' . $e->getMessage()]);
    }
}

function cambiarEstado($input) {
    global $pdo;
    
    if (!isset($input['estado'])) {
        echo json_encode(['success' => false, 'message' => 'Estado requerido']);
        return;
    }
    
    $pdo->beginTransaction();
    
    try {
        $updates = ['estado = ?'];
        $params = [$input['estado']];
        
        // Campos adicionales según el estado
        if (isset($input['diagnostico']) && $input['diagnostico']) {
            $updates[] = 'diagnostico = ?';
            $params[] = $input['diagnostico'];
        }
        
        if (isset($input['costo']) && $input['costo'] > 0) {
            $updates[] = 'costo = ?';
            $params[] = $input['costo'];
        }
        
        if (isset($input['notas']) && $input['notas']) {
            $updates[] = 'notas = ?';
            $params[] = $input['notas'];
        }
        
        // Actualizar fechas según el estado
        switch ($input['estado']) {
            case 'finalizado':
                $updates[] = 'fecha_finalizacion = NOW()';
                break;
            case 'entregado':
                $updates[] = 'fecha_entrega = NOW()';
                if (!isset($input['fecha_finalizacion'])) {
                    $updates[] = 'fecha_finalizacion = NOW()';
                }
                break;
        }
        
        $params[] = $input['id'];
        
        $stmt = $pdo->prepare("UPDATE reparaciones SET " . implode(', ', $updates) . " WHERE id = ?");
        $stmt->execute($params);
        
        $pdo->commit();
        
        echo json_encode(['success' => true, 'message' => 'Estado actualizado correctamente']);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error al actualizar el estado: ' . $e->getMessage()]);
    }
}

function handleDelete($input) {
    global $pdo;
    
    if (!isset($input['id'])) {
        echo json_encode(['success' => false, 'message' => 'ID requerido']);
        return;
    }
    
    $pdo->beginTransaction();
    
    try {
        // Eliminar componentes asociados
        $stmt = $pdo->prepare("DELETE FROM reparacion_componentes WHERE reparacion_id = ?");
        $stmt->execute([$input['id']]);
        
        // Eliminar reparación
        $stmt = $pdo->prepare("DELETE FROM reparaciones WHERE id = ?");
        $stmt->execute([$input['id']]);
        
        if ($stmt->rowCount() > 0) {
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Reparación eliminada correctamente']);
        } else {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Reparación no encontrada']);
        }
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error al eliminar la reparación: ' . $e->getMessage()]);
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

// Función para obtener estadísticas de reparaciones
function obtenerEstadisticasReparaciones() {
    global $pdo;
    
    $stats = [];
    
    // Reparaciones por estado
    $stmt = $pdo->query("
        SELECT 
            COUNT(CASE WHEN estado = 'pendiente' THEN 1 END) as pendientes,
            COUNT(CASE WHEN estado = 'en_proceso' THEN 1 END) as en_proceso,
            COUNT(CASE WHEN estado = 'finalizado' THEN 1 END) as finalizados,
            COUNT(CASE WHEN estado = 'entregado' THEN 1 END) as entregados,
            AVG(costo) as costo_promedio,
            AVG(tiempo_estimado_horas) as tiempo_promedio
        FROM reparaciones
    ");
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Reparaciones del mes
    $stmt = $pdo->query("
        SELECT COUNT(*) as reparaciones_mes
        FROM reparaciones 
        WHERE YEAR(fecha_ingreso) = YEAR(CURDATE()) 
        AND MONTH(fecha_ingreso) = MONTH(CURDATE())
    ");
    $stats['reparaciones_mes'] = $stmt->fetchColumn();
    
    return $stats;
}
?>