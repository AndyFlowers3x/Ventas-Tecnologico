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
    echo json_encode(['success' => false, 'message' => 'Error del servidor']);
}

function handleGet() {
    global $pdo;
    
    if (isset($_GET['id'])) {
        // Obtener producto específico
        $stmt = $pdo->prepare("SELECT * FROM productos WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $producto = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($producto) {
            echo json_encode(['success' => true, 'data' => $producto]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Producto no encontrado']);
        }
    } else {
        // Obtener todos los productos
        $stmt = $pdo->query("
            SELECT p.*, c.nombre as categoria_nombre 
            FROM productos p 
            LEFT JOIN categorias c ON p.categoria_id = c.id 
            WHERE p.activo = 1 
            ORDER BY p.nombre
        ");
        $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $productos]);
    }
}

function handlePost($input) {
    global $pdo;
    
    // Validar datos requeridos
    $required = ['categoria_id', 'nombre', 'tipo', 'cantidad', 'precio', 'estado'];
    foreach ($required as $field) {
        if (!isset($input[$field]) || $input[$field] === '') {
            echo json_encode(['success' => false, 'message' => "El campo $field es requerido"]);
            return;
        }
    }
    
    $pdo->beginTransaction();
    
    try {
        // Insertar producto
        $stmt = $pdo->prepare("
            INSERT INTO productos (categoria_id, nombre, tipo, capacidad, cantidad, precio, estado, 
                                 vida_util, numero_serie, marca, modelo, procesador, ram, 
                                 almacenamiento, notas) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $input['categoria_id'],
            $input['nombre'],
            $input['tipo'],
            $input['capacidad'] ?? null,
            $input['cantidad'],
            $input['precio'],
            $input['estado'],
            $input['vida_util'] ?? null,
            $input['numero_serie'] ?? null,
            $input['marca'] ?? null,
            $input['modelo'] ?? null,
            $input['procesador'] ?? null,
            $input['ram'] ?? null,
            $input['almacenamiento'] ?? null,
            $input['notas'] ?? null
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
            $input['cantidad'],
            $input['cantidad'],
            $_SESSION['usuario_id']
        ]);
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Producto agregado correctamente',
            'id' => $producto_id
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error al agregar el producto']);
    }
}

function handlePut($input) {
    global $pdo;
    
    if (!isset($input['id'])) {
        echo json_encode(['success' => false, 'message' => 'ID requerido']);
        return;
    }
    
    if (isset($input['action']) && $input['action'] === 'ajustar_stock') {
        ajustarStock($input);
        return;
    }
    
    // Actualizar producto
    $pdo->beginTransaction();
    
    try {
        $stmt = $pdo->prepare("
            UPDATE productos 
            SET categoria_id = ?, nombre = ?, tipo = ?, capacidad = ?, cantidad = ?, 
                precio = ?, estado = ?, vida_util = ?, numero_serie = ?, marca = ?, 
                modelo = ?, procesador = ?, ram = ?, almacenamiento = ?, notas = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $input['categoria_id'],
            $input['nombre'],
            $input['tipo'],
            $input['capacidad'] ?? null,
            $input['cantidad'],
            $input['precio'],
            $input['estado'],
            $input['vida_util'] ?? null,
            $input['numero_serie'] ?? null,
            $input['marca'] ?? null,
            $input['modelo'] ?? null,
            $input['procesador'] ?? null,
            $input['ram'] ?? null,
            $input['almacenamiento'] ?? null,
            $input['notas'] ?? null,
            $input['id']
        ]);
        
        $pdo->commit();
        
        echo json_encode(['success' => true, 'message' => 'Producto actualizado correctamente']);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error al actualizar el producto']);
    }
}

function ajustarStock($input) {
    global $pdo;
    
    if (!isset($input['cantidad'])) {
        echo json_encode(['success' => false, 'message' => 'Cantidad requerida']);
        return;
    }
    
    $pdo->beginTransaction();
    
    try {
        // Obtener cantidad actual
        $stmt = $pdo->prepare("SELECT cantidad FROM productos WHERE id = ?");
        $stmt->execute([$input['id']]);
        $cantidad_anterior = $stmt->fetchColumn();
        
        if ($cantidad_anterior === false) {
            echo json_encode(['success' => false, 'message' => 'Producto no encontrado']);
            return;
        }
        
        $nueva_cantidad = $cantidad_anterior + $input['cantidad'];
        
        if ($nueva_cantidad < 0) {
            echo json_encode(['success' => false, 'message' => 'No hay suficiente stock']);
            return;
        }
        
        // Actualizar cantidad
        $stmt = $pdo->prepare("UPDATE productos SET cantidad = ? WHERE id = ?");
        $stmt->execute([$nueva_cantidad, $input['id']]);
        
        // Registrar movimiento
        $tipo = $input['cantidad'] > 0 ? 'entrada' : 'salida';
        $motivo = $input['motivo'] ?? 'Ajuste manual';
        
        $stmt = $pdo->prepare("
            INSERT INTO movimientos_inventario (producto_id, tipo, cantidad, cantidad_anterior, 
                                              cantidad_nueva, motivo, referencia_tipo, usuario_id) 
            VALUES (?, ?, ?, ?, ?, ?, 'ajuste', ?)
        ");
        
        $stmt->execute([
            $input['id'],
            $tipo,
            abs($input['cantidad']),
            $cantidad_anterior,
            $nueva_cantidad,
            $motivo,
            $_SESSION['usuario_id']
        ]);
        
        $pdo->commit();
        
        echo json_encode(['success' => true, 'message' => 'Stock ajustado correctamente']);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error al ajustar el stock']);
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
        $stmt = $pdo->prepare("UPDATE productos SET activo = 0 WHERE id = ?");
        $stmt->execute([$input['id']]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Producto eliminado correctamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Producto no encontrado']);
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error al eliminar el producto']);
    }
}
?>