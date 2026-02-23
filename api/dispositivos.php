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
    
    if (isset($_GET['search'])) {
        // Búsqueda para autocompletado
        $search = $_GET['search'];
        $stmt = $pdo->prepare("
            SELECT id, nombre, marca, modelo 
            FROM dispositivos 
            WHERE activo = 1 AND (nombre LIKE ? OR marca LIKE ? OR modelo LIKE ?) 
            ORDER BY nombre 
            LIMIT 10
        ");
        $stmt->execute(["%$search%", "%$search%", "%$search%"]);
        $dispositivos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $dispositivos]);
        return;
    }
    
    if (isset($_GET['id'])) {
        // Obtener dispositivo específico
        $stmt = $pdo->prepare("SELECT * FROM dispositivos WHERE id = ? AND activo = 1");
        $stmt->execute([$_GET['id']]);
        $dispositivo = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($dispositivo) {
            echo json_encode(['success' => true, 'data' => $dispositivo]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Dispositivo no encontrado']);
        }
    } else {
        // Obtener todos los dispositivos
        $stmt = $pdo->query("
            SELECT * FROM dispositivos 
            WHERE activo = 1 
            ORDER BY nombre
        ");
        $dispositivos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $dispositivos]);
    }
}

function handlePost($input) {
    global $pdo;
    
    // Validar datos requeridos
    $required = ['nombre', 'tipo', 'marca', 'modelo', 'procesador', 'memoria_ram', 'almacenamiento_tipo', 'precio_actual'];
    foreach ($required as $field) {
        if (!isset($input[$field]) || $input[$field] === '') {
            echo json_encode(['success' => false, 'message' => "El campo $field es requerido"]);
            return;
        }
    }
    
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
            $input['nombre'],
            $input['tipo'],
            $input['marca'],
            $input['modelo'],
            $input['procesador'],
            $input['memoria_ram'],
            $input['almacenamiento_tipo'],
            $input['almacenamiento_detalle'] ?? null,
            $input['expansion_discos'] ?? 0,
            $input['tarjeta_grafica'] ?? null,
            $input['precio_actual'],
            $input['precio_remate'] ?? null,
            $input['disponibilidad'] ?? 'disponible',
            $input['numero_serie'] ?? null,
            $input['estado_general'] ?? null,
            $input['defectos_esteticos'] ?? null,
            $input['faltantes'] ?? null,
            $input['especificaciones_adicionales'] ?? null,
            $input['notas'] ?? null
        ]);
        
        $dispositivo_id = $pdo->lastInsertId();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Dispositivo agregado correctamente',
            'id' => $dispositivo_id
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al agregar el dispositivo: ' . $e->getMessage()]);
    }
}

function handlePut($input) {
    global $pdo;
    
    if (!isset($input['id'])) {
        echo json_encode(['success' => false, 'message' => 'ID requerido']);
        return;
    }
    
    if (isset($input['action']) && $input['action'] === 'cambiar_disponibilidad') {
        cambiarDisponibilidad($input);
        return;
    }
    
    // Actualizar dispositivo completo
    try {
        $stmt = $pdo->prepare("
            UPDATE dispositivos 
            SET nombre = ?, tipo = ?, marca = ?, modelo = ?, procesador = ?, memoria_ram = ?, 
                almacenamiento_tipo = ?, almacenamiento_detalle = ?, expansion_discos = ?, 
                tarjeta_grafica = ?, precio_actual = ?, precio_remate = ?, disponibilidad = ?, 
                numero_serie = ?, estado_general = ?, defectos_esteticos = ?, faltantes = ?, 
                especificaciones_adicionales = ?, notas = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $input['nombre'],
            $input['tipo'],
            $input['marca'],
            $input['modelo'],
            $input['procesador'],
            $input['memoria_ram'],
            $input['almacenamiento_tipo'],
            $input['almacenamiento_detalle'] ?? null,
            $input['expansion_discos'] ?? 0,
            $input['tarjeta_grafica'] ?? null,
            $input['precio_actual'],
            $input['precio_remate'] ?? null,
            $input['disponibilidad'] ?? 'disponible',
            $input['numero_serie'] ?? null,
            $input['estado_general'] ?? null,
            $input['defectos_esteticos'] ?? null,
            $input['faltantes'] ?? null,
            $input['especificaciones_adicionales'] ?? null,
            $input['notas'] ?? null,
            $input['id']
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Dispositivo actualizado correctamente']);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al actualizar el dispositivo: ' . $e->getMessage()]);
    }
}

function cambiarDisponibilidad($input) {
    global $pdo;
    
    if (!isset($input['disponibilidad'])) {
        echo json_encode(['success' => false, 'message' => 'Disponibilidad requerida']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE dispositivos SET disponibilidad = ? WHERE id = ?");
        $stmt->execute([$input['disponibilidad'], $input['id']]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Disponibilidad actualizada correctamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Dispositivo no encontrado']);
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al actualizar la disponibilidad: ' . $e->getMessage()]);
    }
}

function handleDelete($input) {
    global $pdo;
    
    if (!isset($input['id'])) {
        echo json_encode(['success' => false, 'message' => 'ID requerido']);
        return;
    }
    
    try {
        // Soft delete - marcar como inactivo
        $stmt = $pdo->prepare("UPDATE dispositivos SET activo = 0 WHERE id = ?");
        $stmt->execute([$input['id']]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Dispositivo eliminado correctamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Dispositivo no encontrado']);
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al eliminar el dispositivo: ' . $e->getMessage()]);
    }
}
?>