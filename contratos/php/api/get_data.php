<?php
require_once '../config.php';

$tabla = $_GET['tabla'] ?? '';

$conn = getConnection();

switch($tabla) {
    case 'gerencias':
        $sql = "SELECT * FROM gerencias WHERE estatus = 1 ORDER BY nombre";
        break;
        
    case 'departamentos':
        $sql = "SELECT d.*, g.nombre as gerencia_nombre 
                FROM departamentos d 
                LEFT JOIN gerencias g ON d.id_gerencia = g.id_gerencia 
                WHERE d.estatus = 1 
                ORDER BY d.nombre";
        break;
        
    case 'categorias':
        $sql = "SELECT * FROM categorias WHERE estatus = 1 ORDER BY nombre";
        break;
        
    case 'conceptos':
        $sql = "SELECT c.*, cat.nombre as categoria_nombre 
                FROM conceptos c 
                LEFT JOIN categorias cat ON c.id_categoria = cat.id_categoria 
                WHERE c.estatus = 1 
                ORDER BY c.nombre";
        break;
        
    case 'unidades':
        $sql = "SELECT * FROM unidades WHERE estatus = 1 ORDER BY nombre";
        break;
        
    case 'contratos':
        $sql = "SELECT * FROM contratos WHERE estatus = 1 ORDER BY contrato";
        break;
        
    case 'ejercido':
        $sql = "SELECT e.*, c.contrato as contrato_numero 
                FROM ejercido e 
                LEFT JOIN contratos c ON e.contrato = c.id 
                WHERE e.estatus = 1 
                ORDER BY e.fecha_remision DESC";
        break;
        
    default:
        echo json_encode(['error' => 'Tabla no especificada o no válida']);
        $conn->close();
        exit;
}

$result = $conn->query($sql);

if (!$result) {
    echo json_encode(['error' => $conn->error]);
    $conn->close();
    exit;
}

$datos = [];
while($row = $result->fetch_assoc()) {
    $datos[] = $row;
}

echo json_encode($datos);
$conn->close();
?>