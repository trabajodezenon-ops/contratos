<?php
session_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

function jsonResponse($success, $message) {
    echo json_encode([
        'success' => $success,
        'message' => $message
    ]);
    exit;
}

try {

    require_once __DIR__ . '/../config_service.php';

    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        jsonResponse(false, 'Usuario y contraseña requeridos');
    }

    /**
     * ⚠️ PRUEBA CONTROLADA
     * Comenta TODO lo demás y prueba solo esto
     */
    if ($username !== 'admin' || $password !== '1234') {
        jsonResponse(false, 'Credenciales inválidas (modo prueba)');
    }

    session_regenerate_id(true);
    $_SESSION['logged_in'] = true;
    $_SESSION['username'] = $username;
    $_SESSION['rol'] = 'admin';
    $_SESSION['last_activity'] = time();

    jsonResponse(true, 'Login exitoso');

} catch (Throwable $e) {

    error_log($e->getMessage());

    echo json_encode([
        'success' => false,
        'message' => 'Error interno del servidor',
        'debug' => $e->getMessage() // <-- BORRAR EN PRODUCCIÓN
    ]);
    exit;
}
