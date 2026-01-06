<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once '../config.php';

// Establecer headers ANTES de cualquier salida
header('Content-Type: application/json; charset=utf-8');

// Función para respuestas JSON consistentes
function jsonResponse($success, $message = '', $data = []) {
    $response = [
        'success' => $success,
        'message' => $message,
        'data' => $data
    ];
    
    if (!$success) {
        $response['error'] = $message;
    }
    
    echo json_encode($response);
    exit;
}

try {
    $conn = getConnection();
    
    // Determinar método HTTP
    $method = $_SERVER['REQUEST_METHOD'];
    
    // Manejar DELETE desde JavaScript (POST con _method)
    if ($method === 'POST' && isset($_POST['_method'])) {
        $method = strtoupper($_POST['_method']);
    }
    
    switch ($method) {
        case 'GET':
            // Consulta ajustada para tu estructura - AHORA incluye el id
            $sql = "SELECT e.id, e.*,
                           c.precio_unitario,
                           (c.precio_unitario * e.cantidad_ejercida) as total,
                           g.nombre as gerencia_nombre,
                           d.nombre as departamento_nombre,
                           cat.nombre as categoria_nombre,
                           con.nombre as concepto_nombre
                    FROM ejercido e
                    LEFT JOIN contratos c ON e.contrato = c.contrato
                    LEFT JOIN gerencias g ON c.id_gerencia = g.id_gerencia
                    LEFT JOIN departamentos d ON c.id_departamento = d.id_departamento
                    LEFT JOIN categorias cat ON c.id_categoria = cat.id_categoria
                    LEFT JOIN conceptos con ON c.id_concepto = con.id_concepto
                    WHERE e.estatus = 1";
            
            // Aplicar filtros si existen
            $params = [];
            $types = '';
            
            // Agregar filtro por ID si se especifica
            if (isset($_GET['id']) && !empty($_GET['id']) && is_numeric($_GET['id'])) {
                $sql .= " AND e.id = ?";
                $params[] = $_GET['id'];
                $types .= 'i';
            }
            
            if (isset($_GET['contrato']) && !empty($_GET['contrato'])) {
                $sql .= " AND e.contrato = ?";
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
            
            if (isset($_GET['fecha']) && !empty($_GET['fecha'])) {
                $sql .= " AND DATE_FORMAT(e.fecha_remision, '%Y-%m') = ?";
                $params[] = $_GET['fecha'];
                $types .= 's';
            }
            
            $sql .= " ORDER BY e.fecha_remision DESC";
            
            if (!empty($params)) {
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    throw new Exception("Error preparando consulta: " . $conn->error);
                }
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            } else {
                $result = $conn->query($sql);
                if (!$result) {
                    throw new Exception("Error en la consulta: " . $conn->error);
                }
            }
            
            $ejercidos = [];
            while($row = $result->fetch_assoc()) {
                // Calcular el total si no viene calculado
                if (!isset($row['total']) || $row['total'] === null) {
                    $precio = floatval($row['precio_unitario'] ?? 0);
                    $cantidad = floatval($row['cantidad_ejercida'] ?? 0);
                    $row['total'] = $precio * $cantidad;
                }
                $ejercidos[] = $row;
            }
            
            // Si se buscó por ID, devolver el registro específico
            if (isset($_GET['id']) && !empty($_GET['id'])) {
                if (count($ejercidos) > 0) {
                    echo json_encode($ejercidos[0]);
                } else {
                    echo json_encode([]);
                }
            } else {
                echo json_encode($ejercidos);
            }
            
            if (!empty($params) && isset($stmt)) {
                $stmt->close();
            }
            
            break;
            
        case 'DELETE':
            // Ahora usamos el id para eliminar específicamente
            $id = $_POST['id'] ?? 0;
            
            if (empty($id) || !is_numeric($id)) {
                jsonResponse(false, 'ID inválido o faltante para eliminar');
            }
            
            $stmt = $conn->prepare("UPDATE ejercido SET estatus = 0 WHERE id = ?");
            if (!$stmt) {
                throw new Exception("Error preparando consulta: " . $conn->error);
            }
            
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    jsonResponse(true, 'Registro eliminado exitosamente');
                } else {
                    jsonResponse(false, 'No se encontró el registro con ID: ' . $id);
                }
            } else {
                throw new Exception("Error al eliminar: " . $stmt->error);
            }
            
            $stmt->close();
            break;
            
        case 'POST':
            // Crear o actualizar ejercicio
            $id = $_POST['id'] ?? 0;
            $contrato = $_POST['contrato'] ?? '';
            $remision = $_POST['remision'] ?? '';
            $remision_original = $_POST['remision_original'] ?? ''; // Para edición
            $fecha_remision = $_POST['fecha_remision'] ?? null;
            $cantidad_ejercida = $_POST['cantidad_ejercida'] ?? 0;
            $factura = $_POST['factura'] ?? null;
            $fecha_factura = $_POST['fecha_factura'] ?? null;
            
            // Log para debugging
            error_log("Datos recibidos POST: id=$id, contrato=$contrato, remision=$remision, remision_original=$remision_original");
            
            // Validaciones básicas
            if (empty($contrato)) {
                jsonResponse(false, 'El contrato es obligatorio');
            }
            
            if (empty($remision)) {
                jsonResponse(false, 'La remisión es obligatoria');
            }
            
            if (empty($cantidad_ejercida) || floatval($cantidad_ejercida) <= 0) {
                jsonResponse(false, 'La cantidad ejercida debe ser mayor a 0');
            }
            
            // Convertir cadenas vacías a NULL
            $factura = (trim($factura ?? '') === '') ? null : trim($factura);
            $fecha_factura = (trim($fecha_factura ?? '') === '') ? null : trim($fecha_factura);
            $fecha_remision = (trim($fecha_remision ?? '') === '') ? null : trim($fecha_remision);
            
            // Verificar que el contrato existe y está activo
            $checkContratoSql = "SELECT precio_unitario, cantidad_contratada FROM contratos WHERE contrato = ? AND estatus = 1";
            $checkContratoStmt = $conn->prepare($checkContratoSql);
            if (!$checkContratoStmt) {
                throw new Exception("Error preparando consulta de contrato: " . $conn->error);
            }
            
            $checkContratoStmt->bind_param("s", $contrato);
            $checkContratoStmt->execute();
            $contratoResult = $checkContratoStmt->get_result();
            
            if ($contratoResult->num_rows === 0) {
                $checkContratoStmt->close();
                jsonResponse(false, 'El contrato no existe o está inactivo');
            }
            
            $contratoData = $contratoResult->fetch_assoc();
            $precio_unitario = floatval($contratoData['precio_unitario'] ?? 0);
            $cantidad_contratada = floatval($contratoData['cantidad_contratada'] ?? 0);
            $checkContratoStmt->close();
            
            // Calcular el total
            $total = $precio_unitario * floatval($cantidad_ejercida);
            
            // Verificar si estamos editando un registro existente (tiene ID)
            if (!empty($id) && $id > 0) {
                // ES UNA EDICIÓN - Verificar que el ID existe
                $checkOriginalSql = "SELECT COUNT(*) as existe, remision FROM ejercido WHERE id = ? AND estatus = 1";
                $checkOriginalStmt = $conn->prepare($checkOriginalSql);
                if (!$checkOriginalStmt) {
                    throw new Exception("Error preparando consulta de verificación: " . $conn->error);
                }
                
                $checkOriginalStmt->bind_param("i", $id);
                $checkOriginalStmt->execute();
                $originalResult = $checkOriginalStmt->get_result();
                $originalRow = $originalResult->fetch_assoc();
                $checkOriginalStmt->close();
                
                if ($originalRow['existe'] == 0) {
                    jsonResponse(false, 'No se encontró el registro con ID: ' . $id);
                }
                
                $remision_actual = $originalRow['remision'] ?? '';
                
                // Si la remisión cambió, verificar que la nueva no exista
                if ($remision !== $remision_actual) {
                    $checkNewSql = "SELECT COUNT(*) as existe FROM ejercido WHERE contrato = ? AND remision = ? AND estatus = 1 AND id != ?";
                    $checkNewStmt = $conn->prepare($checkNewSql);
                    if (!$checkNewStmt) {
                        throw new Exception("Error preparando consulta de verificación: " . $conn->error);
                    }
                    
                    $checkNewStmt->bind_param("ssi", $contrato, $remision, $id);
                    $checkNewStmt->execute();
                    $newResult = $checkNewStmt->get_result();
                    $newRow = $newResult->fetch_assoc();
                    $checkNewStmt->close();
                    
                    if ($newRow['existe'] > 0) {
                        jsonResponse(false, 'Ya existe otro registro con esta remisión para este contrato');
                    }
                }
                
                // Calcular el total ejercido actual para este contrato (excluyendo el registro que se está editando)
                $totalEjercidoSql = "SELECT SUM(c.precio_unitario * e.cantidad_ejercida) as total_ejercido 
                                    FROM ejercido e
                                    JOIN contratos c ON e.contrato = c.contrato
                                    WHERE e.contrato = ? AND e.estatus = 1 AND e.id != ?";
                $totalEjercidoStmt = $conn->prepare($totalEjercidoSql);
                if (!$totalEjercidoStmt) {
                    throw new Exception("Error preparando consulta de total ejercido: " . $conn->error);
                }
                
                $totalEjercidoStmt->bind_param("si", $contrato, $id);
                $totalEjercidoStmt->execute();
                $totalEjercidoResult = $totalEjercidoStmt->get_result();
                $totalEjercidoRow = $totalEjercidoResult->fetch_assoc();
                $totalEjercidoStmt->close();
                
                $total_actual_ejercido = floatval($totalEjercidoRow['total_ejercido'] ?? 0);
                $nuevo_total_ejercido = $total_actual_ejercido + $total;
                $total_contratado = $precio_unitario * $cantidad_contratada;
                
                // Verificar que no exceda el total contratado
                if ($nuevo_total_ejercido > $total_contratado) {
                    $saldo_disponible = $total_contratado - $total_actual_ejercido;
                    jsonResponse(false, 'La cantidad ejercida excede el total contratado. Saldo disponible: $' . 
                        number_format($saldo_disponible, 2));
                }
                
                // Actualizar el registro usando el ID
                $sql = "UPDATE ejercido SET 
                        remision = ?,
                        fecha_remision = ?,
                        cantidad_ejercida = ?,
                        factura = ?,
                        fecha_factura = ?
                        WHERE id = ? AND estatus = 1";
                
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    throw new Exception("Error preparando consulta de actualización: " . $conn->error);
                }
                
                $stmt->bind_param("ssissi", 
                    $remision,
                    $fecha_remision,
                    $cantidad_ejercida,
                    $factura,
                    $fecha_factura,
                    $id
                );
                
                if ($stmt->execute()) {
                    $stmt->close();
                    jsonResponse(true, 'Ejercicio actualizado exitosamente');
                } else {
                    $error = $stmt->error;
                    $stmt->close();
                    throw new Exception("Error al actualizar: " . $error);
                }
                
            } else {
                // ES UN NUEVO REGISTRO
                // Verificar si ya existe una remisión con ese número para el contrato
                $checkSql = "SELECT COUNT(*) as existe FROM ejercido WHERE contrato = ? AND remision = ? AND estatus = 1";
                $checkStmt = $conn->prepare($checkSql);
                if (!$checkStmt) {
                    throw new Exception("Error preparando consulta de verificación: " . $conn->error);
                }
                
                $checkStmt->bind_param("ss", $contrato, $remision);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();
                $checkRow = $checkResult->fetch_assoc();
                $checkStmt->close();
                
                if ($checkRow['existe'] > 0) {
                    jsonResponse(false, 'Ya existe un registro con esta remisión para este contrato');
                }
                
                // Calcular el total ejercido actual para este contrato
                $totalEjercidoSql = "SELECT SUM(c.precio_unitario * e.cantidad_ejercida) as total_ejercido 
                                    FROM ejercido e
                                    JOIN contratos c ON e.contrato = c.contrato
                                    WHERE e.contrato = ? AND e.estatus = 1";
                $totalEjercidoStmt = $conn->prepare($totalEjercidoSql);
                if (!$totalEjercidoStmt) {
                    throw new Exception("Error preparando consulta de total ejercido: " . $conn->error);
                }
                
                $totalEjercidoStmt->bind_param("s", $contrato);
                $totalEjercidoStmt->execute();
                $totalEjercidoResult = $totalEjercidoStmt->get_result();
                $totalEjercidoRow = $totalEjercidoResult->fetch_assoc();
                $totalEjercidoStmt->close();
                
                $total_actual_ejercido = floatval($totalEjercidoRow['total_ejercido'] ?? 0);
                $nuevo_total_ejercido = $total_actual_ejercido + $total;
                $total_contratado = $precio_unitario * $cantidad_contratada;
                
                // Verificar que no exceda el total contratado
                if ($nuevo_total_ejercido > $total_contratado) {
                    $saldo_disponible = $total_contratado - $total_actual_ejercido;
                    jsonResponse(false, 'La cantidad ejercida excede el total contratado. Saldo disponible: $' . 
                        number_format($saldo_disponible, 2));
                }
                
                // Insertar nuevo registro
                $sql = "INSERT INTO ejercido 
                       (contrato, remision, fecha_remision, cantidad_ejercida, 
                        factura, fecha_factura, estatus)
                       VALUES (?, ?, ?, ?, ?, ?, 1)";
                
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    throw new Exception("Error preparando consulta de inserción: " . $conn->error);
                }
                
                $stmt->bind_param("sssiss", 
                    $contrato, 
                    $remision, 
                    $fecha_remision, 
                    $cantidad_ejercida, 
                    $factura, 
                    $fecha_factura
                );
                
                if ($stmt->execute()) {
                    $stmt->close();
                    jsonResponse(true, 'Ejercicio creado exitosamente');
                } else {
                    $error = $stmt->error;
                    $stmt->close();
                    throw new Exception("Error al crear: " . $error);
                }
            }
            break;
            
        default:
            jsonResponse(false, 'Método no permitido');
    }
    
    $conn->close();
    
} catch (Exception $e) {
    // Asegurar que no se haya enviado nada antes
    if (!headers_sent()) {
        http_response_code(500);
    }
    jsonResponse(false, 'Error: ' . $e->getMessage());
}