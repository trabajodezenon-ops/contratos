<?php
require_once '../config.php';

// Obtener todos los ejercicios con información completa
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $conn = getConnection();
    
    $sql = "SELECT e.*, 
                   c.contrato as contrato_numero,
                   c.precio_unitario,
                   (c.precio_unitario * e.cantidad_ejercida) as total_ejercido,
                   g.nombre as gerencia_nombre,
                   d.nombre as departamento_nombre,
                   cat.nombre as categoria_nombre,
                   con.nombre as concepto_nombre
            FROM ejercido e
            LEFT JOIN contratos c ON e.contrato = c.id
            LEFT JOIN gerencias g ON c.id_gerencia = g.id_gerencia
            LEFT JOIN departamentos d ON c.id_departamento = d.id_departamento
            LEFT JOIN categorias cat ON c.id_categoria = cat.id_categoria
            LEFT JOIN conceptos con ON c.id_concepto = con.id_concepto
            WHERE e.estatus = 1
            ORDER BY e.fecha_remision DESC";
    
    $result = $conn->query($sql);
    
    $ejercicios = [];
    while($row = $result->fetch_assoc()) {
        $ejercicios[] = $row;
    }
    
    echo json_encode($ejercicios);
    $conn->close();
}

// Crear o actualizar ejercicio
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getConnection();
    
    $id = $_POST['id'] ?? 0;
    $contrato_id = $_POST['contrato'];
    $remision = trim($_POST['remision'] ?? '');
    $fecha_remision = $_POST['fecha_remision'];
    $cantidad_ejercida = $_POST['cantidad_ejercida'];
    $factura = trim($_POST['factura'] ?? '');
    $fecha_factura = $_POST['fecha_factura'] ?? null;
    $estatus = isset($_POST['estatus']) ? 1 : 0;
    
    // Obtener el número de contrato
    $contrato_sql = "SELECT contrato FROM contratos WHERE id = '$contrato_id'";
    $contrato_result = $conn->query($contrato_sql);
    
    if ($contrato_result->num_rows === 0) {
        echo json_encode(['success' => false, 'error' => 'Contrato no encontrado']);
        $conn->close();
        exit;
    }
    
    $contrato_row = $contrato_result->fetch_assoc();
    $contrato_numero = $contrato_row['contrato'];
    
    if ($id > 0) {
        // Actualizar
        $stmt = $conn->prepare("UPDATE ejercido SET 
            contrato = ?, remision = ?, fecha_remision = ?, 
            cantidad_ejercida = ?, factura = ?, fecha_factura = ?, estatus = ?
            WHERE id = ?");
        
        $stmt->bind_param("sssisssi",
            $contrato_numero, $remision, $fecha_remision, $cantidad_ejercida,
            $factura, $fecha_factura, $estatus, $id
        );
    } else {
        // Insertar
        $stmt = $conn->prepare("INSERT INTO ejercido (
            contrato, remision, fecha_remision, cantidad_ejercida,
            factura, fecha_factura, estatus
        ) VALUES (?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->bind_param("sssissi",
            $contrato_numero, $remision, $fecha_remision, $cantidad_ejercida,
            $factura, $fecha_factura, $estatus
        );
    }
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
    
    $stmt->close();
    $conn->close();
}
?>