<?php
header('Content-Type: application/json; charset=utf-8');
include '../conexion.php';

$operacion = isset($_GET['operacion']) ? $_GET['operacion'] : '';

switch ($operacion) {
    case 'listar':
        listarInventarioGeneral($link);
        break;
    case 'exportar':
        exportarExcel($link);
        break;
    default:
        echo json_encode(['error' => 'Operación no válida']);
        break;
}

function listarInventarioGeneral($link) {
    $sql = "SELECT 
                p.id_producto,
                p.codigo_producto,
                CASE 
                    WHEN p.descripcion IS NULL OR p.descripcion = '' THEN 'SIN DESCRIPCION'
                    ELSE p.descripcion
                END AS descripcion,
                p.presentacion,
                p.valor,
                p.valor_venta,
                p.valor_unidad,
                i.Unidad,
                i.stock,
                i.fecha_movimiento
            FROM tbl_producto p
            INNER JOIN tbl_inventario i ON p.id_producto = i.id_producto
            WHERE p.id_producto IS NOT NULL
            ORDER BY 
                CASE 
                    WHEN p.descripcion IS NULL OR p.descripcion = '' THEN 1
                    ELSE 0
                END,
                p.descripcion ASC";
    
    $resultado = mysqli_query($link, $sql);
    
    if ($resultado) {
        $datos = array();
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $datos[] = array(
                'id_producto' => $fila['id_producto'],
                'codigo_producto' => $fila['codigo_producto'],
                'descripcion' => $fila['descripcion'] . ' ' . $fila['presentacion'],
                'Unidad' => intval($fila['Unidad']),
                'stock' => intval($fila['stock']),
                'valor' => floatval($fila['valor']),
                'valor_venta' => floatval($fila['valor_venta']),
                'valor_unidad' => floatval($fila['valor_unidad']),
                'fecha_movimiento' => $fila['fecha_movimiento']
            );
        }
        echo json_encode($datos);
    } else {
        echo json_encode(['error' => 'Error en la consulta: ' . mysqli_error($link)]);
    }
}

function exportarExcel($link) {
    $sql = "SELECT 
                p.codigo_producto,
                CASE 
                    WHEN p.descripcion IS NULL OR p.descripcion = '' THEN 'SIN DESCRIPCION'
                    ELSE p.descripcion
                END AS descripcion,
                p.presentacion,
                i.Unidad,
                i.stock,
                p.valor,
                p.valor_venta,
                p.valor_unidad,
                (i.Unidad * p.valor + i.stock * p.valor_unidad) as total_inventario
            FROM tbl_producto p
            INNER JOIN tbl_inventario i ON p.id_producto = i.id_producto
            WHERE p.id_producto IS NOT NULL
            ORDER BY 
                CASE 
                    WHEN p.descripcion IS NULL OR p.descripcion = '' THEN 1
                    ELSE 0
                END,
                p.descripcion ASC";
    
    $resultado = mysqli_query($link, $sql);
    
    if ($resultado) {
        // Configurar headers para descarga de Excel
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="inventario_general_' . date('Y-m-d_H-i-s') . '.xls"');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        // Crear tabla HTML para Excel
        echo "\xEF\xBB\xBF"; // BOM para UTF-8
        echo '<table border="1">';
        echo '<thead>';
        echo '<tr style="background-color: #4CAF50; color: white; font-weight: bold;">';
        echo '<th>Código</th>';
        echo '<th>Descripción</th>';
        echo '<th>Unidad</th>';
        echo '<th>Stock</th>';
        echo '<th>Valor</th>';
        echo '<th>Valor Venta</th>';
        echo '<th>Valor Unidad</th>';
        echo '<th>Total Inventario</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        $totalGeneral = 0;
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $totalGeneral += $fila['total_inventario'];
            echo '<tr>';
            echo '<td>' . $fila['codigo_producto'] . '</td>';
            echo '<td>' . $fila['descripcion'] . ' ' . $fila['presentacion'] . '</td>';
            echo '<td style="text-align: center;">' . $fila['Unidad'] . '</td>';
            echo '<td style="text-align: center;">' . $fila['stock'] . '</td>';
            echo '<td style="text-align: right;">$' . number_format($fila['valor'], 0, ',', '.') . '</td>';
            echo '<td style="text-align: right;">$' . number_format($fila['valor_venta'], 0, ',', '.') . '</td>';
            echo '<td style="text-align: right;">$' . number_format($fila['valor_unidad'], 0, ',', '.') . '</td>';
            echo '<td style="text-align: right;">$' . number_format($fila['total_inventario'], 0, ',', '.') . '</td>';
            echo '</tr>';
        }
        
        echo '<tr style="background-color: #2196F3; color: white; font-weight: bold;">';
        echo '<td colspan="7" style="text-align: right;">TOTAL GENERAL:</td>';
        echo '<td style="text-align: right;">$' . number_format($totalGeneral, 0, ',', '.') . '</td>';
        echo '</tr>';
        
        echo '</tbody>';
        echo '</table>';
    } else {
        echo 'Error en la consulta: ' . mysqli_error($link);
    }
}
?>
