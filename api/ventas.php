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
        // Obtener venta específica con detalles
        $stmt = $pdo->prepare("
            SELECT v.*, 
                   GROUP_CONCAT(
                       CONCAT(dv.producto_nombre, ' x', dv.cantidad, ' = $', dv.subtotal)
                       SEPARATOR '; '
                   ) as productos_detalle
            FROM ventas v 
            LEFT JOIN detalle_ventas dv ON v.id = dv.venta_id 
            WHERE v.id = ?
            GROUP BY v.id
        ");
        $stmt->execute([$_GET['id']]);
        $venta = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($venta) {
            // Obtener detalles de productos
            $stmt = $pdo->prepare("
                SELECT dv.*, p.tipo, p.capacidad 
                FROM detalle_ventas dv 
                LEFT JOIN productos p ON dv.producto_id = p.id 
                WHERE dv.venta_id = ?
            ");
            $stmt->execute([$_GET['id']]);
            $venta['productos'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $venta]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Venta no encontrada']);
        }
    } else {
        // Obtener todas las ventas con paginación
        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 50;
        $offset = ($page - 1) * $limit;
        
        $stmt = $pdo->prepare("
            SELECT v.*, 
                   COUNT(dv.id) as total_productos,
                   SUM(dv.cantidad) as total_items
            FROM ventas v 
            LEFT JOIN detalle_ventas dv ON v.id = dv.venta_id 
            GROUP BY v.id 
            ORDER BY v.fecha_venta DESC 
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$limit, $offset]);
        $ventas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Contar total de ventas
        $stmt = $pdo->query("SELECT COUNT(*) FROM ventas");
        $total = $stmt->fetchColumn();
        
        echo json_encode([
            'success' => true, 
            'data' => $ventas,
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
    if (!isset($input['productos']) || empty($input['productos'])) {
        echo json_encode(['success' => false, 'message' => 'Debe agregar productos a la venta']);
        return;
    }
    
    $pdo->beginTransaction();
    
    try {
        // Generar folio único
        $folio = generarFolio();
        
        // Calcular totales
        $subtotal = 0;
        foreach ($input['productos'] as $producto) {
            $subtotal += $producto['precio_unitario'] * $producto['cantidad'];
        }
        $total = $subtotal; // Aquí se pueden agregar impuestos
        
        // Insertar venta
        $stmt = $pdo->prepare("
            INSERT INTO ventas (folio, cliente_nombre, cliente_telefono, subtotal, total, atendido_por) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $folio,
            $input['cliente_nombre'] ?? 'Cliente General',
            $input['cliente_telefono'] ?? null,
            $subtotal,
            $total,
            $_SESSION['usuario_nombre'] ?? 'Andy'
        ]);
        
        $venta_id = $pdo->lastInsertId();
        
        // Insertar detalles y actualizar inventario
        foreach ($input['productos'] as $producto) {
            // Verificar stock disponible
            $stmt = $pdo->prepare("SELECT cantidad FROM productos WHERE id = ?");
            $stmt->execute([$producto['id']]);
            $stock_actual = $stmt->fetchColumn();
            
            if ($stock_actual < $producto['cantidad']) {
                throw new Exception("Stock insuficiente para el producto: " . $producto['nombre']);
            }
            
            // Insertar detalle de venta
            $stmt = $pdo->prepare("
                INSERT INTO detalle_ventas (venta_id, producto_id, producto_nombre, cantidad, precio_unitario, subtotal) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $subtotal_producto = $producto['precio_unitario'] * $producto['cantidad'];
            
            $stmt->execute([
                $venta_id,
                $producto['id'],
                $producto['nombre'],
                $producto['cantidad'],
                $producto['precio_unitario'],
                $subtotal_producto
            ]);
            
            // Actualizar stock del producto
            $nuevo_stock = $stock_actual - $producto['cantidad'];
            $stmt = $pdo->prepare("UPDATE productos SET cantidad = ? WHERE id = ?");
            $stmt->execute([$nuevo_stock, $producto['id']]);
            
            // Registrar movimiento de inventario
            $stmt = $pdo->prepare("
                INSERT INTO movimientos_inventario 
                (producto_id, tipo, cantidad, cantidad_anterior, cantidad_nueva, motivo, referencia_id, referencia_tipo, usuario_id) 
                VALUES (?, 'salida', ?, ?, ?, ?, ?, 'venta', ?)
            ");
            
            $stmt->execute([
                $producto['id'],
                $producto['cantidad'],
                $stock_actual,
                $nuevo_stock,
                'Venta - Folio: ' . $folio,
                $venta_id,
                $_SESSION['usuario_id']
            ]);
        }
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Venta procesada correctamente',
            'venta_id' => $venta_id,
            'folio' => $folio
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handlePut($input) {
    global $pdo;
    
    if (!isset($input['id'])) {
        echo json_encode(['success' => false, 'message' => 'ID requerido']);
        return;
    }
    
    // Por ahora solo permitimos anular ventas
    if (isset($input['action']) && $input['action'] === 'anular') {
        anularVenta($input['id']);
        return;
    }
    
    echo json_encode(['success' => false, 'message' => 'Acción no válida']);
}

function anularVenta($venta_id) {
    global $pdo;
    
    $pdo->beginTransaction();
    
    try {
        // Verificar que la venta existe
        $stmt = $pdo->prepare("SELECT * FROM ventas WHERE id = ?");
        $stmt->execute([$venta_id]);
        $venta = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$venta) {
            throw new Exception('Venta no encontrada');
        }
        
        // Obtener productos de la venta
        $stmt = $pdo->prepare("SELECT * FROM detalle_ventas WHERE venta_id = ?");
        $stmt->execute([$venta_id]);
        $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Restaurar stock de cada producto
        foreach ($productos as $producto) {
            $stmt = $pdo->prepare("SELECT cantidad FROM productos WHERE id = ?");
            $stmt->execute([$producto['producto_id']]);
            $stock_actual = $stmt->fetchColumn();
            
            $nuevo_stock = $stock_actual + $producto['cantidad'];
            
            $stmt = $pdo->prepare("UPDATE productos SET cantidad = ? WHERE id = ?");
            $stmt->execute([$nuevo_stock, $producto['producto_id']]);
            
            // Registrar movimiento de inventario
            $stmt = $pdo->prepare("
                INSERT INTO movimientos_inventario 
                (producto_id, tipo, cantidad, cantidad_anterior, cantidad_nueva, motivo, referencia_id, referencia_tipo, usuario_id) 
                VALUES (?, 'entrada', ?, ?, ?, ?, ?, 'venta', ?)
            ");
            
            $stmt->execute([
                $producto['producto_id'],
                $producto['cantidad'],
                $stock_actual,
                $nuevo_stock,
                'Anulación de venta - Folio: ' . $venta['folio'],
                $venta_id,
                $_SESSION['usuario_id']
            ]);
        }
        
        // Marcar venta como anulada (agregar campo si no existe)
        // Por ahora eliminamos los detalles y marcamos total en 0
        $stmt = $pdo->prepare("UPDATE ventas SET total = 0, subtotal = 0 WHERE id = ?");
        $stmt->execute([$venta_id]);
        
        $pdo->commit();
        
        echo json_encode(['success' => true, 'message' => 'Venta anulada correctamente']);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handleDelete($input) {
    global $pdo;
    
    if (!isset($input['id'])) {
        echo json_encode(['success' => false, 'message' => 'ID requerido']);
        return;
    }
    
    // Anular la venta en lugar de eliminarla
    anularVenta($input['id']);
}

function generarFolio() {
    global $pdo;
    
    // Generar folio con formato: V-YYYYMMDD-NNNN
    $fecha = date('Ymd');
    
    // Obtener el último número del día
    $stmt = $pdo->prepare("
        SELECT folio FROM ventas 
        WHERE folio LIKE ? 
        ORDER BY folio DESC 
        LIMIT 1
    ");
    $stmt->execute(["V-$fecha-%"]);
    $ultimo_folio = $stmt->fetchColumn();
    
    if ($ultimo_folio) {
        $numero = intval(substr($ultimo_folio, -4)) + 1;
    } else {
        $numero = 1;
    }
    
    return sprintf("V-%s-%04d", $fecha, $numero);
}

// Función para obtener estadísticas de ventas
function obtenerEstadisticasVentas() {
    global $pdo;
    
    $stats = [];
    
    // Ventas del día
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(total), 0) as ventas_hoy, COUNT(*) as transacciones_hoy
        FROM ventas 
        WHERE DATE(fecha_venta) = CURDATE() AND total > 0
    ");
    $stmt->execute();
    $hoy = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stats['ventas_hoy'] = $hoy['ventas_hoy'];
    $stats['transacciones_hoy'] = $hoy['transacciones_hoy'];
    $stats['promedio_venta'] = $hoy['transacciones_hoy'] > 0 ? $hoy['ventas_hoy'] / $hoy['transacciones_hoy'] : 0;
    
    // Ventas del mes
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(total), 0) as ventas_mes
        FROM ventas 
        WHERE YEAR(fecha_venta) = YEAR(CURDATE()) 
        AND MONTH(fecha_venta) = MONTH(CURDATE()) 
        AND total > 0
    ");
    $stmt->execute();
    $stats['ventas_mes'] = $stmt->fetchColumn();
    
    return $stats;
}
?>