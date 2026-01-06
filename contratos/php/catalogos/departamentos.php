<?php
require_once '../config.php';

// Obtener todos los departamentos o uno específico
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $conn = getConnection();
    
    if (isset($_GET['id'])) {
        // Obtener un departamento específico
        $id = $_GET['id'];
        $stmt = $conn->prepare("SELECT * FROM departamentos WHERE id_departamento = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            echo json_encode(['success' => true, 'departamento' => $row]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Departamento no encontrado']);
        }
        $stmt->close();
    } else {
        // Obtener todos los departamentos con nombre de gerencia
        $sql = "SELECT d.*, g.nombre as gerencia_nombre 
                FROM departamentos d 
                LEFT JOIN gerencias g ON d.id_gerencia = g.id_gerencia 
                ORDER BY d.nombre";
        $result = $conn->query($sql);
        
        $departamentos = [];
        while($row = $result->fetch_assoc()) {
            $departamentos[] = $row;
        }
        
        echo json_encode($departamentos);
    }
    $conn->close();
}

// Crear o actualizar departamento
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getConnection();
    
    // Verificar si solo estamos actualizando el estatus
    if (isset($_POST['estatus']) && isset($_POST['id']) && !isset($_POST['nombre'])) {
        // Solo actualizar estatus
        $id = $_POST['id'];
        $estatus = $_POST['estatus'];
        
        $stmt = $conn->prepare("UPDATE departamentos SET estatus = ? WHERE id_departamento = ?");
        $stmt->bind_param("ii", $estatus, $id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $conn->error]);
        }
        
        $stmt->close();
    } else {
        // Crear o actualizar departamento completo
        $id = $_POST['id'] ?? 0;
        $nombre = $_POST['nombre'] ?? '';
        $id_gerencia = $_POST['id_gerencia'] ?? 0;
        $estatus = isset($_POST['estatus']) ? $_POST['estatus'] : 1;
        
        if ($id > 0) {
            // Actualizar
            $stmt = $conn->prepare("UPDATE departamentos SET nombre = ?, id_gerencia = ?, estatus = ? WHERE id_departamento = ?");
            $stmt->bind_param("siii", $nombre, $id_gerencia, $estatus, $id);
        } else {
            // Insertar
            // Obtener el siguiente ID
            $result = $conn->query("SELECT COALESCE(MAX(id_departamento), 0) + 1 as next_id FROM departamentos");
            $row = $result->fetch_assoc();
            $next_id = $row['next_id'];
            
            $stmt = $conn->prepare("INSERT INTO departamentos (id_departamento, nombre, id_gerencia, estatus) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isii", $next_id, $nombre, $id_gerencia, $estatus);
        }
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $conn->error]);
        }
        
        $stmt->close();
    }
    
    $conn->close();
}
?>