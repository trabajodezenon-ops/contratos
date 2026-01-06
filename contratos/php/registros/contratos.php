<?php
require_once '../config.php';

// Obtener todos los contratos con información completa
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $conn = getConnection();
    
    $sql = "SELECT c.*, 
                   g.nombre as gerencia_nombre,
                   d.nombre as departamento_nombre,
                   cat.nombre as categoria_nombre,
                   con.nombre as concepto_nombre,
                   u.nombre as unidad_nombre
            FROM contratos c
            LEFT JOIN gerencias g ON c.id_gerencia = g.id_gerencia
            LEFT JOIN departamentos d ON c.id_departamento = d.id_departamento
            LEFT JOIN categorias cat ON c.id_categoria = cat.id_categoria
            LEFT JOIN conceptos con ON c.id_concepto = con.id_concepto
            LEFT JOIN unidades u ON c.id_unidad = u.id_unidad
            WHERE c.estatus = 1
            ORDER BY c.fecha_inicio DESC";
    
    $result = $conn->query($sql);
    
    $contratos = [];
    while($row = $result->fetch_assoc()) {
        $row['monto_total'] = $row['precio_unitario'] * $row['cantidad_contratada'];
        $contratos[] = $row;
    }
    
    echo json_encode($contratos);
    $conn->close();
}

// Crear o actualizar contrato
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getConnection();
    
    $id = $_POST['id'] ?? 0;
    $contrato_numero = trim($_POST['contrato']);
    $id_gerencia = $_POST['id_gerencia'];
    $id_departamento = $_POST['id_departamento'];
    $id_categoria = $_POST['id_categoria'];
    $id_concepto = $_POST['id_concepto'];
    $precio_unitario = $_POST['precio_unitario'];
    $cantidad_contratada = $_POST['cantidad_contratada'];
    $id_unidad = $_POST['id_unidad'];
    $fecha_inicio = $_POST['fecha_inicio'];
    $fecha_termino = $_POST['fecha_termino'];
    $estatus = isset($_POST['estatus']) ? 1 : 0;
    
    // Validar que el número de contrato sea único
    if ($id == 0) {
        $check_sql = "SELECT id FROM contratos WHERE contrato = '$contrato_numero'";
        $check_result = $conn->query($check_sql);
        if ($check_result->num_rows > 0) {
            echo json_encode(['success' => false, 'error' => 'El número de contrato ya existe']);
            $conn->close();
            exit;
        }
    }
    
    if ($id > 0) {
        // Actualizar
        $stmt = $conn->prepare("UPDATE contratos SET 
            contrato = ?, id_gerencia = ?, id_departamento = ?, id_categoria = ?, 
            id_concepto = ?, precio_unitario = ?, cantidad_contratada = ?, id_unidad = ?,
            fecha_inicio = ?, fecha_termino = ?, estatus = ?
            WHERE id = ?");
        
        $stmt->bind_param("siiiiiiissii", 
            $contrato_numero, $id_gerencia, $id_departamento, $id_categoria,
            $id_concepto, $precio_unitario, $cantidad_contratada, $id_unidad,
            $fecha_inicio, $fecha_termino, $estatus, $id
        );
    } else {
        // Insertar
        $stmt = $conn->prepare("INSERT INTO contratos (
            contrato, id_gerencia, id_departamento, id_categoria, id_concepto,
            precio_unitario, cantidad_contratada, id_unidad, fecha_inicio,
            fecha_termino, estatus
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->bind_param("siiiiiiissi",
            $contrato_numero, $id_gerencia, $id_departamento, $id_categoria,
            $id_concepto, $precio_unitario, $cantidad_contratada, $id_unidad,
            $fecha_inicio, $fecha_termino, $estatus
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