<?php
function getConnection() {
    $servername = "localhost";
    $username = "root"; // Cambia según tu configuración
    $password = "zenon"; // Cambia según tu configuración
    $database = "Contratos"; // Cambia según tu base de datos
    
    error_log("Intentando conectar a MySQL: $servername, $username, $database");
    
    // Crear conexión
    $conn = new mysqli($servername, $username, $password, $database);
    
    // Verificar conexión
    if ($conn->connect_error) {
        $error = "Error de conexión a BD: " . $conn->connect_error;
        error_log($error);
        throw new Exception("Error de conexión a la base de datos");
    }
    
    error_log("Conexión a MySQL exitosa");
    
    // Establecer charset
    $conn->set_charset("utf8mb4");
    
    return $conn;
}
?>