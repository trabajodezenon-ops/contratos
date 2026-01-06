<?php
session_start();

define('SESSION_TIMEOUT', 1800); // 30 min

function isLoggedIn() {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /contratos/index.php');
        exit;
    }

    if (time() - ($_SESSION['last_activity'] ?? 0) > SESSION_TIMEOUT) {
        session_destroy();
        header('Location: /contratos/index.php?expired=1');
        exit;
    }

    $_SESSION['last_activity'] = time();
}

function requireRole(array $roles) {
    requireLogin();
    if (!in_array($_SESSION['rol'], $roles)) {
        http_response_code(403);
        exit('Acceso denegado');
    }
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;

    return [
        'username'        => $_SESSION['username'],
        'rol'             => $_SESSION['rol'],
        'id_departamento' => $_SESSION['id_departamento'],
        'id_gerencia'     => $_SESSION['id_gerencia']
    ];
}

/* ===== API ===== */
if (isset($_GET['api']) && $_GET['api'] === 'check') {
    header('Content-Type: application/json');

    if (!isLoggedIn()) {
        echo json_encode([
            'success' => false,
            'redirect' => '/contratos/index.php'
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'user' => getCurrentUser()
    ]);
    exit;
}
