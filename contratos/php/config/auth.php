<?php
// php/config/auth.php
session_start();
header('Content-Type: application/json; charset=utf-8');

// 🔒 Verificar sesión
if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

// ==========================
// FUNCIONES GLOBALES
// ==========================
function usuario() {
    return $_SESSION['usuario'];
}

function usuarioId() {
    return $_SESSION['usuario']['id'];
}

function rol() {
    return $_SESSION['usuario']['rol'];
}

function esAdmin() {
    return rol() === 'admin';
}

function esEditor() {
    return rol() === 'editor';
}

function esConsulta() {
    return rol() === 'consulta';
}

// 🔐 Exigir rol
function exigirRol(array $rolesPermitidos) {
    if (!in_array(rol(), $rolesPermitidos)) {
        http_response_code(403);
        echo json_encode(['error' => 'Acceso denegado']);
        exit;
    }
}
