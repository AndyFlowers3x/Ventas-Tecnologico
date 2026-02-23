<?php
header('Content-Type: application/json');
session_start();
require_once '../config/conexion.php';

// Verificar autenticación
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

try {
    $data = [];
    
    // Ventas del día
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(total), 0) as ventas_hoy 
        FROM ventas 
        WHERE DATE(fecha_venta) = CURDATE()
    ");
    $stmt->execute();
    $data['ventas_hoy'] = $stmt->fetchColumn();
    
    // Productos en stock
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as productos_stock 
        FROM productos 
        WHERE cantidad > 0
    ");
    $stmt->execute();
    $data['productos_stock'] = $stmt->fetchColumn();
    
    // Reparaciones pendientes
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as reparaciones_pendientes 
        FROM reparaciones 
        WHERE estado IN ('pendiente', 'en_proceso')
    ");
    $stmt->execute();
    $data['reparaciones_pendientes'] = $stmt->fetchColumn();
    
    // Stock bajo (menos de 5 unidades)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as stock_bajo 
        FROM productos 
        WHERE cantidad < 5 AND cantidad > 0
    ");
    $stmt->execute();
    $data['stock_bajo'] = $stmt->fetchColumn();
    
    echo json_encode([
        'success' => true,
        'data' => $data
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error en la base de datos'
    ]);
}
?>