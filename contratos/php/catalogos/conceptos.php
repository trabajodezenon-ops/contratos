<?php
require_once '../config.php';

// Obtener todos los conceptos o uno específico
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $conn = getConnection();
    
    if (isset($_GET['id'])) {
        // Obtener un concepto específico
        $id = $_GET['id'];
        $stmt = $conn->prepare("SELECT * FROM conceptos WHERE id_concepto = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            echo json_encode(['success' => true, 'concepto' => $row]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Concepto no encontrado']);
        }
        $stmt->close();
    } else {
        // Obtener todos los conceptos con nombre de categoría
        $sql = "SELECT c.*, cat.nombre as categoria_nombre 
                FROM conceptos c 
                LEFT JOIN categorias cat ON c.id_categoria = cat.id_categoria 
                ORDER BY c.nombre";
        $result = $conn->query($sql);
        
        $conceptos = [];
        while($row = $result->fetch_assoc()) {
            $conceptos[] = $row;
        }
        
        echo json_encode($conceptos);
    }
    $conn->close();
}

// Crear o actualizar concepto
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getConnection();
    
    // Verificar si solo estamos actualizando el estatus
    if (isset($_POST['estatus']) && isset($_POST['id']) && !isset($_POST['nombre'])) {
        // Solo actualizar estatus
        $id = $_POST['id'];
        $estatus = $_POST['estatus'];
        
        $stmt = $conn->prepare("UPDATE conceptos SET estatus = ? WHERE id_concepto = ?");
        $stmt->bind_param("ii", $estatus, $id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => $conn->error]);
        }
        
        $stmt->close();
    } else {
        // Crear o actualizar concepto completo
        $id = $_POST['id'] ?? 0;
        $nombre = $_POST['nombre'] ?? '';
        $id_categoria = $_POST['id_categoria'] ?? 0;
        $estatus = isset($_POST['estatus']) ? $_POST['estatus'] : 1;
        
        if ($id > 0) {
            // Actualizar
            $stmt = $conn->prepare("UPDATE conceptos SET nombre = ?, id_categoria = ?, estatus = ? WHERE id_concepto = ?");
            $stmt->bind_param("siii", $nombre, $id_categoria, $estatus, $id);
        } else {
            // Insertar
            // Obtener el siguiente ID
            $result = $conn->query("SELECT COALESCE(MAX(id_concepto), 0) + 1 as next_id FROM conceptos");
            $row = $result->fetch_assoc();
            $next_id = $row['next_id'];
            
            $stmt = $conn->prepare("INSERT INTO conceptos (id_concepto, nombre, id_categoria, estatus) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isii", $next_id, $nombre, $id_categoria, $estatus);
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