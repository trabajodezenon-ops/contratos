<?php
require_once '../config.php';

// Obtener todas las gerencias o una específica
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $conn = getConnection();
    
    if (isset($_GET['id'])) {
        // Obtener una gerencia específica
        $id = $_GET['id'];
        $stmt = $conn->prepare("SELECT * FROM gerencias WHERE id_gerencia = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            echo json_encode(['success' => true, 'gerencia' => $row]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Gerencia no encontrada']);
        }
        $stmt->close();
    } else {
        // Obtener todas las gerencias
        $sql = "SELECT * FROM gerencias ORDER BY nombre";
        $result = $conn->query($sql);
        
        $gerencias = [];
        while($row = $result->fetch_assoc()) {
            $gerencias[] = $row;
        }
        
        echo json_encode($gerencias);
    }
    $conn->close();
}

// Crear o actualizar gerencia
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getConnection();
    
    // Verificar si solo estamos actualizando el estatus
    if (isset($_POST['estatus']) && isset($_POST['id']) && !isset($_POST['nombre'])) {
        // Solo actualizar estatus
        $id = $_POST['id'];
        $estatus = $_POST['estatus'];
        
        $stmt = $conn->prepare("UPDATE gerencias SET estatus = ? WHERE id_gerencia = ?");
        $stmt->bind_param("ii", $estatus, $id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $conn->error]);
        }
        
        $stmt->close();
    } else {
        // Crear o actualizar gerencia completa
        $id = $_POST['id'] ?? 0;
        $nombre = $_POST['nombre'] ?? '';
        $estatus = isset($_POST['estatus']) ? $_POST['estatus'] : 1;
        
        if ($id > 0) {
            // Actualizar
            $stmt = $conn->prepare("UPDATE gerencias SET nombre = ?, estatus = ? WHERE id_gerencia = ?");
            $stmt->bind_param("sii", $nombre, $estatus, $id);
        } else {
            // Insertar
            // Obtener el siguiente ID
            $result = $conn->query("SELECT COALESCE(MAX(id_gerencia), 0) + 1 as next_id FROM gerencias");
            $row = $result->fetch_assoc();
            $next_id = $row['next_id'];
            
            $stmt = $conn->prepare("INSERT INTO gerencias (id_gerencia, nombre, estatus) VALUES (?, ?, ?)");
            $stmt->bind_param("isi", $next_id, $nombre, $estatus);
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