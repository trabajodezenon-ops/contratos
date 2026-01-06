<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once '../config.php';

header('Content-Type: application/json');

try {
    $conn = getConnection();
    
    // Obtener filtros
    $anio = $_GET['anio'] ?? '';
    $gerencia = $_GET['gerencia'] ?? '';
    $departamento = $_GET['departamento'] ?? '';
    $categoria = $_GET['categoria'] ?? '';
    
    // ========== RESUMEN GENERAL ==========
    $resumen = [];
    
    // Total de contratos activos
    $sql_contratos = "SELECT COUNT(*) as total_contratos FROM contratos WHERE estatus = 1";
    $result = $conn->query($sql_contratos);
    $row = $result->fetch_assoc();
    $resumen['total_contratos'] = intval($row['total_contratos'] ?? 0);
    
    // Monto total contratado
    $sql_monto = "SELECT SUM(precio_unitario * cantidad_contratada) as monto_total 
                  FROM contratos WHERE estatus = 1";
    $result = $conn->query($sql_monto);
    $row = $result->fetch_assoc();
    $resumen['monto_total'] = floatval($row['monto_total'] ?? 0);
    
    // Total ejercido
    $sql_ejercido = "SELECT SUM(c.precio_unitario * e.cantidad_ejercida) as total_ejercido 
                     FROM ejercido e
                     INNER JOIN contratos c ON e.contrato = c.contrato
                     WHERE e.estatus = 1 AND c.estatus = 1";
    $result = $conn->query($sql_ejercido);
    $row = $result->fetch_assoc();
    $resumen['total_ejercido'] = floatval($row['total_ejercido'] ?? 0);
    
    // Porcentaje ejercido
    $resumen['porcentaje_ejercido'] = 0;
    if ($resumen['monto_total'] > 0) {
        $resumen['porcentaje_ejercido'] = round(($resumen['total_ejercido'] / $resumen['monto_total']) * 100, 2);
    }
    
    // ========== DATOS DETALLADOS ==========
    $detalle = [];
    
    $sql_detalle = "SELECT c.contrato, 
                           g.nombre as gerencia_nombre,
                           d.nombre as departamento_nombre,
                           cat.nombre as categoria_nombre,
                           con.nombre as concepto_nombre,
                           (c.precio_unitario * c.cantidad_contratada) as total_contratado,
                           COALESCE(SUM(e.cantidad_ejercida * c.precio_unitario), 0) as total_ejercido
                    FROM contratos c
                    LEFT JOIN gerencias g ON c.id_gerencia = g.id_gerencia
                    LEFT JOIN departamentos d ON c.id_departamento = d.id_departamento
                    LEFT JOIN categorias cat ON c.id_categoria = cat.id_categoria
                    LEFT JOIN conceptos con ON c.id_concepto = con.id_concepto
                    LEFT JOIN ejercido e ON c.contrato = e.contrato AND e.estatus = 1
                    WHERE c.estatus = 1";
    
    // Aplicar filtros
    if ($gerencia) {
        $sql_detalle .= " AND c.id_gerencia = " . intval($gerencia);
    }
    
    if ($departamento) {
        $sql_detalle .= " AND c.id_departamento = " . intval($departamento);
    }
    
    if ($categoria) {
        $sql_detalle .= " AND c.id_categoria = " . intval($categoria);
    }
    
    $sql_detalle .= " GROUP BY c.id, c.contrato, g.nombre, d.nombre, cat.nombre, con.nombre, 
                             c.precio_unitario, c.cantidad_contratada
                      ORDER BY c.contrato";
    
    $result = $conn->query($sql_detalle);
    
    while($row = $result->fetch_assoc()) {
        $total_contratado = floatval($row['total_contratado'] ?? 0);
        $total_ejercido = floatval($row['total_ejercido'] ?? 0);
        $porcentaje = 0;
        
        if ($total_contratado > 0) {
            $porcentaje = round(($total_ejercido / $total_contratado) * 100, 2);
        }
        
        $detalle[] = [
            'contrato' => $row['contrato'],
            'gerencia_nombre' => $row['gerencia_nombre'],
            'departamento_nombre' => $row['departamento_nombre'],
            'categoria_nombre' => $row['categoria_nombre'],
            'concepto_nombre' => $row['concepto_nombre'],
            'total_contratado' => $total_contratado,
            'total_ejercido' => $total_ejercido,
            'porcentaje_ejercido' => $porcentaje
        ];
    }
    
    // ========== DATOS PARA GRÁFICOS ==========
    $graficos = [];
    
    // 1. Distribución por gerencia
    $sql_gerencias = "SELECT g.nombre, 
                             SUM(c.precio_unitario * c.cantidad_contratada) as total
                      FROM contratos c
                      INNER JOIN gerencias g ON c.id_gerencia = g.id_gerencia
                      WHERE c.estatus = 1";
    
    if ($gerencia) {
        $sql_gerencias .= " AND c.id_gerencia = " . intval($gerencia);
    }
    
    $sql_gerencias .= " GROUP BY g.id_gerencia, g.nombre
                        ORDER BY total DESC";
    
    $result = $conn->query($sql_gerencias);
    $graficos['gerencias'] = [];
    while($row = $result->fetch_assoc()) {
        $graficos['gerencias'][] = [
            'nombre' => $row['nombre'],
            'total' => floatval($row['total'] ?? 0)
        ];
    }
    
    // 2. Ejercido mensual (último año)
    $sql_mensual = "SELECT MONTH(e.fecha_remision) as mes,
                           SUM(c.precio_unitario * e.cantidad_ejercida) as total
                    FROM ejercido e
                    INNER JOIN contratos c ON e.contrato = c.contrato
                    WHERE e.estatus = 1 AND c.estatus = 1";
    
    if ($anio) {
        $sql_mensual .= " AND YEAR(e.fecha_remision) = " . intval($anio);
    } else {
        $sql_mensual .= " AND YEAR(e.fecha_remision) = YEAR(CURDATE())";
    }
    
    $sql_mensual .= " GROUP BY MONTH(e.fecha_remision)
                      ORDER BY mes";
    
    $result = $conn->query($sql_mensual);
    $graficos['ejercido_mensual'] = [];
    while($row = $result->fetch_assoc()) {
        $graficos['ejercido_mensual'][] = [
            'mes' => intval($row['mes']),
            'total' => floatval($row['total'] ?? 0)
        ];
    }
    
    // 3. Contratos por categoría
    $sql_categorias = "SELECT cat.nombre, COUNT(*) as cantidad
                       FROM contratos c
                       INNER JOIN categorias cat ON c.id_categoria = cat.id_categoria
                       WHERE c.estatus = 1";
    
    if ($categoria) {
        $sql_categorias .= " AND c.id_categoria = " . intval($categoria);
    }
    
    $sql_categorias .= " GROUP BY cat.id_categoria, cat.nombre
                         ORDER BY cantidad DESC";
    
    $result = $conn->query($sql_categorias);
    $graficos['categorias'] = [];
    while($row = $result->fetch_assoc()) {
        $graficos['categorias'][] = [
            'nombre' => $row['nombre'],
            'cantidad' => intval($row['cantidad'])
        ];
    }
    
    // 4. Comparativa por concepto
    $sql_comparativa = "SELECT con.nombre,
                               SUM(c.precio_unitario * c.cantidad_contratada) as contratado,
                               COALESCE(SUM(e.cantidad_ejercida * c.precio_unitario), 0) as ejercido
                        FROM contratos c
                        INNER JOIN conceptos con ON c.id_concepto = con.id_concepto
                        LEFT JOIN ejercido e ON c.contrato = e.contrato AND e.estatus = 1
                        WHERE c.estatus = 1";
    
    if ($gerencia) {
        $sql_comparativa .= " AND c.id_gerencia = " . intval($gerencia);
    }
    
    $sql_comparativa .= " GROUP BY con.id_concepto, con.nombre
                          HAVING contratado > 0
                          ORDER BY contratado DESC
                          LIMIT 10";
    
    $result = $conn->query($sql_comparativa);
    $graficos['comparativa'] = [];
    while($row = $result->fetch_assoc()) {
        $graficos['comparativa'][] = [
            'nombre' => $row['nombre'],
            'contratado' => floatval($row['contratado'] ?? 0),
            'ejercido' => floatval($row['ejercido'] ?? 0)
        ];
    }
    
    // ========== RESPUESTA FINAL ==========
    $response = [
        'success' => true,
        'resumen' => $resumen,
        'detalle' => $detalle,
        'graficos' => $graficos
    ];
    
    echo json_encode($response);
    
    $conn->close();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>