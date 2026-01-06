<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once '../config.php';

header('Content-Type: application/json');

try {
    $conn = getConnection();
    
    // Total de contratos
    $sql_total = "SELECT COUNT(*) as total FROM contratos WHERE estatus = 1";
    $result = $conn->query($sql_total);
    $row = $result->fetch_assoc();
    $totalContratos = intval($row['total'] ?? 0);
    
    // Total de activos (siempre será igual al total si solo mostramos activos)
    $totalActivos = $totalContratos;
    
    // Monto total
    $sql_monto = "SELECT SUM(precio_unitario * cantidad_contratada) as monto_total 
                  FROM contratos 
                  WHERE estatus = 1";
    $result = $conn->query($sql_monto);
    $row = $result->fetch_assoc();
    $montoTotal = floatval($row['monto_total'] ?? 0);
    
    // Promedio por contrato
    $promedioContrato = 0;
    if ($totalContratos > 0) {
        $promedioContrato = $montoTotal / $totalContratos;
    }
    
    $response = [
        'success' => true,
        'totalContratos' => $totalContratos,
        'totalActivos' => $totalActivos,
        'montoTotal' => $montoTotal,
        'promedioContrato' => $promedioContrato
    ];
    
    echo json_encode($response);
    
    $conn->close();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'totalContratos' => 0,
        'totalActivos' => 0,
        'montoTotal' => 0,
        'promedioContrato' => 0
    ]);
}
?>