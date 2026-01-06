<?php
require_once '../config.php';

if (isset($_GET['contrato'])) {
    $conn = getConnection();
    $contrato = $conn->real_escape_string($_GET['contrato']);
    
    $sql = "SELECT c.*, 
                   g.nombre as gerencia_nombre,
                   d.nombre as departamento_nombre,
                   cat.nombre as categoria_nombre,
                   con.nombre as concepto_nombre
            FROM contratos c
            LEFT JOIN gerencias g ON c.id_gerencia = g.id_gerencia
            LEFT JOIN departamentos d ON c.id_departamento = d.id_departamento
            LEFT JOIN categorias cat ON c.id_categoria = cat.id_categoria
            LEFT JOIN conceptos con ON c.id_concepto = con.id_concepto
            WHERE c.contrato = '$contrato'";
    
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        echo json_encode([
            'success' => true,
            'gerencia_nombre' => $row['gerencia_nombre'],
            'departamento_nombre' => $row['departamento_nombre'],
            'categoria_nombre' => $row['categoria_nombre'],
            'concepto_nombre' => $row['concepto_nombre'],
            'precio_unitario' => $row['precio_unitario'],
            'cantidad_contratada' => $row['cantidad_contratada']
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Contrato no encontrado']);
    }
    
    $conn->close();
}
?>