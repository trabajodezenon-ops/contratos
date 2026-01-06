<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Registrar errores en un archivo de log
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');

require_once '../config.php';

header('Content-Type: application/json');

error_log("=== INICIO DE RESUMEN.PHP ===");

try {
    $conn = getConnection();
    error_log("Conexión a BD establecida");
    
    // Calcular total contratado - CORREGIDO: usar cantidad_contratada
    $sql_contratado = "SELECT SUM(c.precio_unitario * c.cantidad_contratada) as total_contratado 
                       FROM contratos c 
                       WHERE c.estatus = 1";
    
    error_log("SQL Contratado: " . $sql_contratado);
    $result = $conn->query($sql_contratado);
    
    if (!$result) {
        $error = "Error en consulta de total contratado: " . $conn->error;
        error_log($error);
        throw new Exception($error);
    }
    
    $row = $result->fetch_assoc();
    $totalContratado = floatval($row['total_contratado'] ?? 0);
    error_log("Total contratado: " . $totalContratado);
    
    // Calcular total ejercido - CORREGIDO: unir correctamente con la tabla ejercido
    $sql_ejercido = "SELECT SUM(c.precio_unitario * e.cantidad_ejercida) as total_ejercido 
                     FROM ejercido e
                     INNER JOIN contratos c ON e.contrato = c.contrato
                     WHERE e.estatus = 1 AND c.estatus = 1";
    
    error_log("SQL Ejercido: " . $sql_ejercido);
    $result = $conn->query($sql_ejercido);
    
    if (!$result) {
        $error = "Error en consulta de total ejercido: " . $conn->error;
        error_log($error);
        throw new Exception($error);
    }
    
    $row = $result->fetch_assoc();
    $totalEjercido = floatval($row['total_ejercido'] ?? 0);
    error_log("Total ejercido: " . $totalEjercido);
    
    // Calcular por ejercer
    $porEjercer = $totalContratado - $totalEjercido;
    error_log("Por ejercer: " . $porEjercer);
    
    // Calcular porcentaje ejercido
    $porcentajeEjercido = 0;
    if ($totalContratado > 0) {
        $porcentajeEjercido = round(($totalEjercido / $totalContratado) * 100, 2);
    }
    error_log("Porcentaje ejercido: " . $porcentajeEjercido . "%");
    
    $response = [
        'success' => true,
        'totalContratado' => $totalContratado,
        'totalEjercido' => $totalEjercido,
        'porEjercer' => $porEjercer,
        'porcentajeEjercido' => $porcentajeEjercido
    ];
    
    error_log("Respuesta: " . print_r($response, true));
    
    echo json_encode($response);
    
    $conn->close();
    
} catch (Exception $e) {
    error_log("EXCEPCIÓN EN RESUMEN.PHP: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'totalContratado' => 0,
        'totalEjercido' => 0,
        'porEjercer' => 0,
        'porcentajeEjercido' => 0
    ]);
}

error_log("=== FIN DE RESUMEN.PHP ===");
?>