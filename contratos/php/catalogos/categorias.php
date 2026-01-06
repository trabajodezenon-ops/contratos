<?php
require_once '../config.php';

// Obtener todas las categorías o una específica
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $conn = getConnection();
    
    if (isset($_GET['id'])) {
        // Obtener una categoría específica
        $id = $_GET['id'];
        $stmt = $conn->prepare("SELECT * FROM categorias WHERE id_categoria = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            echo json_encode(['success' => true, 'categoria' => $row]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Categoría no encontrada']);
        }
        $stmt->close();
    } else {
        // Obtener todas las categorías
        $sql = "SELECT * FROM categorias ORDER BY nombre";
        $result = $conn->query($sql);
        
        $categorias = [];
        while($row = $result->fetch_assoc()) {
            $categorias[] = $row;
        }
        
        echo json_encode($categorias);
    }
    $conn->close();
}

// Crear o actualizar categoría
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getConnection();
    
    // Verificar si solo estamos actualizando el estatus
    if (isset($_POST['estatus']) && isset($_POST['id']) && !isset($_POST['nombre'])) {
        // Solo actualizar estatus
        $id = $_POST['id'];
        $estatus = $_POST['estatus'];
        
        $stmt = $conn->prepare("UPDATE categorias SET estatus = ? WHERE id_categoria = ?");
        $stmt->bind_param("ii", $estatus, $id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $conn->error]);
        }
        
        $stmt->close();
    } else {
        // Crear o actualizar categoría completa
        $id = $_POST['id'] ?? 0;
        $nombre = $_POST['nombre'] ?? '';
        $estatus = isset($_POST['estatus']) ? $_POST['estatus'] : 1;
        
        if ($id > 0) {
            // Actualizar
            $stmt = $conn->prepare("UPDATE categorias SET nombre = ?, estatus = ? WHERE id_categoria = ?");
            $stmt->bind_param("sii", $nombre, $estatus, $id);
        } else {
            // Insertar
            // Obtener el siguiente ID
            $result = $conn->query("SELECT COALESCE(MAX(id_categoria), 0) + 1 as next_id FROM categorias");
            $row = $result->fetch_assoc();
            $next_id = $row['next_id'];
            
            $stmt = $conn->prepare("INSERT INTO categorias (id_categoria, nombre, estatus) VALUES (?, ?, ?)");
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