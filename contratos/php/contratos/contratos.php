<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Registrar todos los errores en un archivo de log
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');

require_once '../config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Temporal para desarrollo

// Log para verificar que se está accediendo al archivo
error_log("=== INICIO DE CONTRATOS.PHP ===");
error_log("Método: " . $_SERVER['REQUEST_METHOD']);
error_log("POST data: " . print_r($_POST, true));

try {
    $conn = getConnection();
    error_log("Conexión a BD establecida");
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        error_log("Procesando GET request");
        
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
                WHERE 1=1";
        
        $params = [];
        $types = '';
        
        // Aplicar filtros
        if (isset($_GET['id']) && !empty($_GET['id'])) {
            $sql .= " AND c.id = ?";
            $params[] = $_GET['id'];
            $types .= 'i';
        }
        
        if (isset($_GET['contrato']) && !empty($_GET['contrato'])) {
            $sql .= " AND c.contrato = ?";
            $params[] = $_GET['contrato'];
            $types .= 's';
        }
        
        if (isset($_GET['gerencia']) && !empty($_GET['gerencia'])) {
            $sql .= " AND c.id_gerencia = ?";
            $params[] = $_GET['gerencia'];
            $types .= 'i';
        }
        
        if (isset($_GET['departamento']) && !empty($_GET['departamento'])) {
            $sql .= " AND c.id_departamento = ?";
            $params[] = $_GET['departamento'];
            $types .= 'i';
        }
        
        if (isset($_GET['categoria']) && !empty($_GET['categoria'])) {
            $sql .= " AND c.id_categoria = ?";
            $params[] = $_GET['categoria'];
            $types .= 'i';
        }
        
        if (isset($_GET['estatus']) && $_GET['estatus'] !== '') {
            $sql .= " AND c.estatus = ?";
            $params[] = $_GET['estatus'];
            $types .= 'i';
        } else {
            $sql .= " AND c.estatus IN (0,1)";
        }
        
        $sql .= " ORDER BY c.id DESC";
        
        error_log("SQL: " . $sql);
        error_log("Params: " . print_r($params, true));
        
        if (!empty($params)) {
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                $error = "Error en preparación: " . $conn->error;
                error_log($error);
                throw new Exception($error);
            }
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $conn->query($sql);
            if (!$result) {
                $error = "Error en consulta: " . $conn->error;
                error_log($error);
                throw new Exception($error);
            }
        }
        
        $contratos = [];
        while($row = $result->fetch_assoc()) {
            $contratos[] = $row;
        }
        
        error_log("Contratos encontrados: " . count($contratos));
        
        // Si se busca por ID, devolver solo el primero
        if (isset($_GET['id']) && !empty($_GET['id'])) {
            echo json_encode(count($contratos) > 0 ? $contratos[0] : null);
        } else {
            echo json_encode($contratos);
        }
        
        if (!empty($params) && isset($stmt)) {
            $stmt->close();
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        error_log("Procesando POST request");
        
        if (isset($_POST['_method']) && $_POST['_method'] === 'DELETE') {
            error_log("Procesando DELETE request");
            $id = $_POST['id'] ?? '';
            
            if ($id) {
                $stmt = $conn->prepare("UPDATE contratos SET estatus = 0 WHERE id = ?");
                if (!$stmt) {
                    $error = "Error en preparación: " . $conn->error;
                    error_log($error);
                    throw new Exception($error);
                }
                $stmt->bind_param("i", $id);
                
                if ($stmt->execute()) {
                    error_log("Contrato eliminado exitosamente");
                    echo json_encode(['success' => true, 'message' => 'Contrato eliminado']);
                } else {
                    $error = "Error al ejecutar: " . $stmt->error;
                    error_log($error);
                    throw new Exception($error);
                }
                
                $stmt->close();
            } else {
                $error = 'Falta el ID para eliminar';
                error_log($error);
                throw new Exception($error);
            }
            
        } else {
            error_log("Procesando CREATE/UPDATE request");
            
            // Crear o actualizar
            $id = $_POST['id'] ?? 0;
            $contrato = $_POST['contrato'] ?? '';
            $contrato_original = $_POST['contrato_original'] ?? $contrato;
            $id_gerencia = $_POST['id_gerencia'] ?? null;
            $id_departamento = $_POST['id_departamento'] ?? null;
            $id_categoria = $_POST['id_categoria'] ?? null;
            $id_concepto = $_POST['id_concepto'] ?? null;
            $precio_unitario = $_POST['precio_unitario'] ?? 0;
            $cantidad_contratada = $_POST['cantidad_contratada'] ?? 0;
            $id_unidad = $_POST['id_unidad'] ?? null;
            $fecha_inicio = $_POST['fecha_inicio'] ?? null;
            $fecha_termino = $_POST['fecha_termino'] ?? null;
            $estatus = $_POST['estatus'] ?? 1;
            
            error_log("Datos recibidos:");
            error_log("ID: $id");
            error_log("Contrato: $contrato");
            error_log("Gerencia: $id_gerencia");
            error_log("Departamento: $id_departamento");
            
            // Validaciones
            if (empty($contrato)) {
                $error = 'El número de contrato es obligatorio';
                error_log($error);
                throw new Exception($error);
            }
            
            if (empty($id_gerencia)) {
                $error = 'La gerencia es obligatoria';
                error_log($error);
                throw new Exception($error);
            }
            
            if (empty($id_departamento)) {
                $error = 'El departamento es obligatorio';
                error_log($error);
                throw new Exception($error);
            }
            
            if (empty($id_categoria)) {
                $error = 'La categoría es obligatoria';
                error_log($error);
                throw new Exception($error);
            }
            
            if (empty($id_concepto)) {
                $error = 'El concepto es obligatorio';
                error_log($error);
                throw new Exception($error);
            }
            
            if (empty($precio_unitario) || floatval($precio_unitario) <= 0) {
                $error = 'El precio unitario debe ser mayor a 0';
                error_log($error);
                throw new Exception($error);
            }
            
            if (empty($cantidad_contratada) || floatval($cantidad_contratada) <= 0) {
                $error = 'La cantidad contratada debe ser mayor a 0';
                error_log($error);
                throw new Exception($error);
            }
            
            // Verificar si el número de contrato ya existe (excepto si es el mismo que se está editando)
            if ($id == 0 || $contrato != $contrato_original) {
                error_log("Verificando duplicado de contrato: $contrato");
                $checkSql = "SELECT COUNT(*) as count FROM contratos WHERE contrato = ? AND estatus = 1";
                $checkStmt = $conn->prepare($checkSql);
                if (!$checkStmt) {
                    $error = "Error en preparación de verificación: " . $conn->error;
                    error_log($error);
                    throw new Exception($error);
                }
                $checkStmt->bind_param("s", $contrato);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();
                $row = $checkResult->fetch_assoc();
                if ($row['count'] > 0) {
                    $error = 'Ya existe un contrato con este número';
                    error_log($error);
                    throw new Exception($error);
                }
                $checkStmt->close();
            }
            
            if ($id > 0) {
                error_log("Actualizando contrato ID: $id");
                // Actualizar registro existente
                $stmt = $conn->prepare("UPDATE contratos SET 
                    contrato = ?, 
                    id_gerencia = ?, 
                    id_departamento = ?, 
                    id_categoria = ?, 
                    id_concepto = ?, 
                    precio_unitario = ?, 
                    cantidad_contratada = ?, 
                    id_unidad = ?, 
                    fecha_inicio = ?, 
                    fecha_termino = ?, 
                    estatus = ?
                    WHERE id = ?");
                
                if (!$stmt) {
                    $error = "Error en preparación UPDATE: " . $conn->error;
                    error_log($error);
                    throw new Exception($error);
                }
                
                // Convertir valores NULL para MySQL
                $id_unidad = empty($id_unidad) ? null : $id_unidad;
                $fecha_inicio = empty($fecha_inicio) ? null : $fecha_inicio;
                $fecha_termino = empty($fecha_termino) ? null : $fecha_termino;
                
                error_log("Bind params: $contrato, $id_gerencia, $id_departamento, $id_categoria, $id_concepto, $precio_unitario, $cantidad_contratada, $id_unidad, $fecha_inicio, $fecha_termino, $estatus, $id");
                
                $stmt->bind_param("siiiiddsssii", 
                    $contrato, 
                    $id_gerencia, 
                    $id_departamento, 
                    $id_categoria, 
                    $id_concepto, 
                    $precio_unitario, 
                    $cantidad_contratada, 
                    $id_unidad, 
                    $fecha_inicio, 
                    $fecha_termino, 
                    $estatus,
                    $id);
            } else {
                error_log("Creando nuevo contrato");
                // Insertar nuevo registro
                $stmt = $conn->prepare("INSERT INTO contratos 
                    (contrato, id_gerencia, id_departamento, id_categoria, id_concepto, 
                     precio_unitario, cantidad_contratada, id_unidad, fecha_inicio, fecha_termino, estatus) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                if (!$stmt) {
                    $error = "Error en preparación INSERT: " . $conn->error;
                    error_log($error);
                    throw new Exception($error);
                }
                
                // Convertir valores NULL para MySQL
                $id_unidad = empty($id_unidad) ? null : $id_unidad;
                $fecha_inicio = empty($fecha_inicio) ? null : $fecha_inicio;
                $fecha_termino = empty($fecha_termino) ? null : $fecha_termino;
                
                error_log("Bind params: $contrato, $id_gerencia, $id_departamento, $id_categoria, $id_concepto, $precio_unitario, $cantidad_contratada, $id_unidad, $fecha_inicio, $fecha_termino, $estatus");
                
                $stmt->bind_param("siiiiddsssi", 
                    $contrato, 
                    $id_gerencia, 
                    $id_departamento, 
                    $id_categoria, 
                    $id_concepto, 
                    $precio_unitario, 
                    $cantidad_contratada, 
                    $id_unidad, 
                    $fecha_inicio, 
                    $fecha_termino, 
                    $estatus);
            }
            
            if ($stmt->execute()) {
                error_log("Contrato guardado exitosamente");
                echo json_encode(['success' => true, 'message' => 'Contrato guardado correctamente']);
            } else {
                $error = "Error al ejecutar: " . $stmt->error;
                error_log($error);
                throw new Exception($error);
            }
            
            $stmt->close();
        }
    }
    
    $conn->close();
    
} catch (Exception $e) {
    http_response_code(500);
    error_log("EXCEPCIÓN: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

error_log("=== FIN DE CONTRATOS.PHP ===");
?>