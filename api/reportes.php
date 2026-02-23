<?php
header('Content-Type: application/json');
session_start();
require_once '../config/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

$tipo = $_GET['tipo'] ?? '';
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');

try {
    switch ($tipo) {
        case 'ventas':
            $data = obtenerReporteVentas($fecha_inicio, $fecha_fin);
            break;
        case 'productos':
            $data = obtenerReporteProductos($fecha_inicio, $fecha_fin);
            break;
        case 'inventario':
            $data = obtenerReporteInventario();
            break;
        case 'movimientos':
            $data = obtenerReporteMovimientos($fecha_inicio, $fecha_fin);
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Tipo de reporte no válido']);
            exit();
    }
    
    echo json_encode(['success' => true, 'data' => $data]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error del servidor: ' . $e->getMessage()]);
}

function obtenerReporteVentas($fecha_inicio, $fecha_fin) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT 
            v.id,
            v.folio,
            v.cliente_nombre,
            v.cliente_telefono,
            v.subtotal,
            v.total,
            v.atendido_por,
            v.fecha_venta,
            COUNT(dv.id) as total_productos,
            SUM(dv.cantidad) as total_items
        FROM ventas v
        LEFT JOIN detalle_ventas dv ON v.id = dv.venta_id
        WHERE DATE(v.fecha_venta) BETWEEN ? AND ? AND v.total > 0
        GROUP BY v.id
        ORDER BY v.fecha_venta DESC
    ");
    
    $stmt->execute([$fecha_inicio, $fecha_fin]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function obtenerReporteProductos($fecha_inicio, $fecha_fin) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT 
            dv.producto_nombre,
            SUM(dv.cantidad) as total_vendido,
            SUM(dv.subtotal) as ingresos_generados,
            COUNT(DISTINCT dv.venta_id) as veces_vendido,
            AVG(dv.precio_unitario) as precio_promedio,
            MIN(dv.precio_unitario) as precio_minimo,
            MAX(dv.precio_unitario) as precio_maximo
        FROM detalle_ventas dv
        JOIN ventas v ON dv.venta_id = v.id
        WHERE DATE(v.fecha_venta) BETWEEN ? AND ? AND v.total > 0
        GROUP BY dv.producto_id, dv.producto_nombre
        ORDER BY total_vendido DESC
    ");
    
    $stmt->execute([$fecha_inicio, $fecha_fin]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function obtenerReporteInventario() {
    global $pdo;
    
    $stmt = $pdo->query("
        SELECT 
            p.id,
            p.nombre,
            p.tipo,
            p.capacidad,
            p.cantidad,
            p.precio,
            p.estado,
            p.vida_util,
            p.marca,
            p.modelo,
            c.nombre as categoria_nombre,
            (p.cantidad * p.precio) as valor_total
        FROM productos p
        LEFT JOIN categorias c ON p.categoria_id = c.id
        WHERE p.activo = 1
        ORDER BY p.nombre
    ");
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function obtenerReporteMovimientos($fecha_inicio, $fecha_fin) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT 
            mi.fecha,
            mi.tipo,
            mi.cantidad,
            mi.cantidad_anterior,
            mi.cantidad_nueva,
            mi.motivo,
            mi.referencia_tipo,
            p.nombre as producto_nombre,
            u.nombre as usuario_nombre
        FROM movimientos_inventario mi
        JOIN productos p ON mi.producto_id = p.id
        JOIN usuarios u ON mi.usuario_id = u.id
        WHERE DATE(mi.fecha) BETWEEN ? AND ?
        ORDER BY mi.fecha DESC
    ");
    
    $stmt->execute([$fecha_inicio, $fecha_fin]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Función para obtener estadísticas adicionales
function obtenerEstadisticasGenerales($fecha_inicio, $fecha_fin) {
    global $pdo;
    
    $stats = [];
    
    // Resumen de ventas
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_ventas,
            SUM(total) as ingresos_totales,
            AVG(total) as venta_promedio,
            MIN(total) as venta_minima,
            MAX(total) as venta_maxima
        FROM ventas 
        WHERE DATE(fecha_venta) BETWEEN ? AND ? AND total > 0
    ");
    $stmt->execute([$fecha_inicio, $fecha_fin]);
    $stats['ventas'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Productos más vendidos
    $stmt = $pdo->prepare("
        SELECT 
            dv.producto_nombre,
            SUM(dv.cantidad) as total_vendido
        FROM detalle_ventas dv
        JOIN ventas v ON dv.venta_id = v.id
        WHERE DATE(v.fecha_venta) BETWEEN ? AND ? AND v.total > 0
        GROUP BY dv.producto_id, dv.producto_nombre
        ORDER BY total_vendido DESC
        LIMIT 5
    ");
    $stmt->execute([$fecha_inicio, $fecha_fin]);
    $stats['productos_top'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Ventas por día
    $stmt = $pdo->prepare("
        SELECT 
            DATE(fecha_venta) as fecha,
            COUNT(*) as num_ventas,
            SUM(total) as total_dia
        FROM ventas 
        WHERE DATE(fecha_venta) BETWEEN ? AND ? AND total > 0
        GROUP BY DATE(fecha_venta)
        ORDER BY fecha
    ");
    $stmt->execute([$fecha_inicio, $fecha_fin]);
    $stats['ventas_diarias'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return $stats;
}
?>