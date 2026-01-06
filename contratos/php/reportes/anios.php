<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once '../config.php';

header('Content-Type: application/json');

try {
    $conn = getConnection();
    
    // Obtener años únicos de ejercido
    $sql = "SELECT DISTINCT YEAR(fecha_remision) as anio 
            FROM ejercido 
            WHERE fecha_remision IS NOT NULL 
            AND estatus = 1
            ORDER BY anio DESC";
    
    $result = $conn->query($sql);
    
    $anios = [];
    while($row = $result->fetch_assoc()) {
        if ($row['anio']) {
            $anios[] = $row['anio'];
        }
    }
    
    // Si no hay años en ejercido, buscar en contratos
    if (empty($anios)) {
        $sql = "SELECT DISTINCT YEAR(fecha_inicio) as anio 
                FROM contratos 
                WHERE fecha_inicio IS NOT NULL 
                AND estatus = 1
                ORDER BY anio DESC";
        
        $result = $conn->query($sql);
        
        while($row = $result->fetch_assoc()) {
            if ($row['anio']) {
                $anios[] = $row['anio'];
            }
        }
    }
    
    // Si aún no hay años, agregar el año actual
    if (empty($anios)) {
        $anios[] = date('Y');
    }
    
    echo json_encode($anios);
    
    $conn->close();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>