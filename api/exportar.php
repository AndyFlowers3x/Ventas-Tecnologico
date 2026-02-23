<?php
session_start();
require_once '../config/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(403);
    exit('No autorizado');
}

$tipo = $_GET['tipo'] ?? '';
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');

try {
    switch ($tipo) {
        case 'ventas':
            exportarVentas($fecha_inicio, $fecha_fin);
            break;
        case 'productos':
            exportarProductosVendidos($fecha_inicio, $fecha_fin);
            break;
        case 'inventario':
            exportarInventario();
            break;
        case 'movimientos':
            exportarMovimientos($fecha_inicio, $fecha_fin);
            break;
        default:
            http_response_code(400);
            exit('Tipo de exportación no válido');
    }
} catch (Exception $e) {
    http_response_code(500);
    exit('Error del servidor: ' . $e->getMessage());
}

function exportarVentas($fecha_inicio, $fecha_fin) {
    global $pdo;
    
    // Obtener datos de ventas
    $stmt = $pdo->prepare("
        SELECT 
            v.folio as 'Folio',
            v.cliente_nombre as 'Cliente',
            v.cliente_telefono as 'Teléfono',
            v.subtotal as 'Subtotal',
            v.total as 'Total',
            v.atendido_por as 'Atendido Por',
            DATE_FORMAT(v.fecha_venta, '%d/%m/%Y %H:%i') as 'Fecha y Hora',
            GROUP_CONCAT(
                CONCAT(dv.producto_nombre, ' (', dv.cantidad, ' x $', dv.precio_unitario, ')')
                SEPARATOR '; '
            ) as 'Productos'
        FROM ventas v
        LEFT JOIN detalle_ventas dv ON v.id = dv.venta_id
        WHERE DATE(v.fecha_venta) BETWEEN ? AND ? AND v.total > 0
        GROUP BY v.id
        ORDER BY v.fecha_venta DESC
    ");
    
    $stmt->execute([$fecha_inicio, $fecha_fin]);
    $ventas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcular totales
    $total_ventas = array_sum(array_column($ventas, 'Total'));
    $num_ventas = count($ventas);
    
    // Agregar fila de totales
    $ventas[] = [
        'Folio' => 'TOTALES',
        'Cliente' => '',
        'Teléfono' => '',
        'Subtotal' => '',
        'Total' => $total_ventas,
        'Atendido Por' => '',
        'Fecha y Hora' => '',
        'Productos' => "$num_ventas ventas"
    ];
    
    generarExcel($ventas, "Reporte_Ventas_{$fecha_inicio}_{$fecha_fin}");
}

function exportarProductosVendidos($fecha_inicio, $fecha_fin) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT 
            dv.producto_nombre as 'Producto',
            SUM(dv.cantidad) as 'Cantidad Vendida',
            ROUND(SUM(dv.subtotal), 2) as 'Ingresos Generados',
            COUNT(DISTINCT dv.venta_id) as 'Veces Vendido',
            ROUND(AVG(dv.precio_unitario), 2) as 'Precio Promedio',
            ROUND(MIN(dv.precio_unitario), 2) as 'Precio Mínimo',
            ROUND(MAX(dv.precio_unitario), 2) as 'Precio Máximo'
        FROM detalle_ventas dv
        JOIN ventas v ON dv.venta_id = v.id
        WHERE DATE(v.fecha_venta) BETWEEN ? AND ? AND v.total > 0
        GROUP BY dv.producto_id, dv.producto_nombre
        ORDER BY SUM(dv.cantidad) DESC
    ");
    
    $stmt->execute([$fecha_inicio, $fecha_fin]);
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    generarExcel($productos, "Productos_Vendidos_{$fecha_inicio}_{$fecha_fin}");
}

function exportarInventario() {
    global $pdo;
    
    $stmt = $pdo->query("
        SELECT 
            p.nombre as 'Producto',
            c.nombre as 'Categoría',
            p.tipo as 'Tipo',
            p.capacidad as 'Capacidad',
            p.cantidad as 'Stock Actual',
            ROUND(p.precio, 2) as 'Precio Unitario',
            ROUND(p.cantidad * p.precio, 2) as 'Valor Total',
            p.estado as 'Estado',
            p.vida_util as 'Vida Útil (%)',
            p.marca as 'Marca',
            p.modelo as 'Modelo',
            p.numero_serie as 'Número de Serie',
            p.notas as 'Notas',
            DATE_FORMAT(p.fecha_creacion, '%d/%m/%Y') as 'Fecha Creación'
        FROM productos p
        LEFT JOIN categorias c ON p.categoria_id = c.id
        WHERE p.activo = 1
        ORDER BY p.nombre
    ");
    
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcular totales
    $total_productos = count($productos);
    $valor_total_inventario = array_sum(array_column($productos, 'Valor Total'));
    $stock_total = array_sum(array_column($productos, 'Stock Actual'));
    
    // Agregar fila de totales
    $productos[] = [
        'Producto' => 'TOTALES',
        'Categoría' => '',
        'Tipo' => '',
        'Capacidad' => '',
        'Stock Actual' => $stock_total,
        'Precio Unitario' => '',
        'Valor Total' => $valor_total_inventario,
        'Estado' => '',
        'Vida Útil (%)' => '',
        'Marca' => '',
        'Modelo' => '',
        'Número de Serie' => '',
        'Notas' => "$total_productos productos",
        'Fecha Creación' => ''
    ];
    
    generarExcel($productos, "Inventario_" . date('Y-m-d'));
}

function exportarMovimientos($fecha_inicio, $fecha_fin) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(mi.fecha, '%d/%m/%Y %H:%i') as 'Fecha y Hora',
            p.nombre as 'Producto',
            UPPER(mi.tipo) as 'Tipo Movimiento',
            mi.cantidad as 'Cantidad',
            mi.cantidad_anterior as 'Stock Anterior',
            mi.cantidad_nueva as 'Stock Nuevo',
            mi.motivo as 'Motivo',
            UPPER(COALESCE(mi.referencia_tipo, '')) as 'Tipo Referencia',
            u.nombre as 'Usuario'
        FROM movimientos_inventario mi
        JOIN productos p ON mi.producto_id = p.id
        JOIN usuarios u ON mi.usuario_id = u.id
        WHERE DATE(mi.fecha) BETWEEN ? AND ?
        ORDER BY mi.fecha DESC
    ");
    
    $stmt->execute([$fecha_inicio, $fecha_fin]);
    $movimientos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    generarExcel($movimientos, "Movimientos_Inventario_{$fecha_inicio}_{$fecha_fin}");
}

function generarExcel($data, $filename) {
    if (empty($data)) {
        http_response_code(404);
        exit('No hay datos para exportar');
    }
    
    // Headers para descarga de Excel
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="' . $filename . '.xls"');
    header('Cache-Control: max-age=0');
    
    // Crear contenido HTML que Excel puede interpretar
    echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
    echo '<head>';
    echo '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
    echo '<meta name="ProgId" content="Excel.Sheet">';
    echo '<meta name="Generator" content="Microsoft Excel 11">';
    echo '<style>';
    echo 'table { border-collapse: collapse; width: 100%; }';
    echo 'th, td { border: 1px solid #000; padding: 8px; text-align: left; }';
    echo 'th { background-color: #f2f2f2; font-weight: bold; }';
    echo '.number { mso-number-format: "#,##0.00"; }';
    echo '.text { mso-number-format: "@"; }';
    echo '</style>';
    echo '</head>';
    echo '<body>';
    
    // Información del reporte
    echo '<h2>Bazar Andy - Sistema de Punto de Venta</h2>';
    echo '<p><strong>Reporte:</strong> ' . str_replace('_', ' ', $filename) . '</p>';
    echo '<p><strong>Generado:</strong> ' . date('d/m/Y H:i:s') . '</p>';
    echo '<p><strong>Usuario:</strong> ' . $_SESSION['usuario_nombre'] . '</p>';
    echo '<br>';
    
    // Tabla de datos
    echo '<table>';
    
    // Headers
    if (!empty($data)) {
        echo '<tr>';
        foreach (array_keys($data[0]) as $header) {
            echo '<th>' . htmlspecialchars($header) . '</th>';
        }
        echo '</tr>';
        
        // Datos
        foreach ($data as $row) {
            echo '<tr>';
            foreach ($row as $key => $value) {
                $class = '';
                
                // Detectar si es un número para formato
                if (is_numeric($value) && (strpos($key, 'Total') !== false || 
                    strpos($key, 'Precio') !== false || 
                    strpos($key, 'Subtotal') !== false ||
                    strpos($key, 'Ingresos') !== false ||
                    strpos($key, 'Valor') !== false)) {
                    $class = 'number';
                } else {
                    $class = 'text';
                }
                
                echo '<td class="' . $class . '">' . htmlspecialchars($value ?? '') . '</td>';
            }
            echo '</tr>';
        }
    }
    
    echo '</table>';
    echo '</body>';
    echo '</html>';
}

// Función alternativa para generar CSV (más simple)
function generarCSV($data, $filename) {
    if (empty($data)) {
        http_response_code(404);
        exit('No hay datos para exportar');
    }
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment;filename="' . $filename . '.csv"');
    header('Cache-Control: max-age=0');
    
    $output = fopen('php://output', 'w');
    
    // BOM para UTF-8
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Headers
    if (!empty($data)) {
        fputcsv($output, array_keys($data[0]));
        
        // Datos
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
    }
    
    fclose($output);
}
?>