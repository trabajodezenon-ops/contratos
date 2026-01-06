<?php

$host = 'localhost';
$db   = 'contratos';        // 🔴 VERIFICA ESTE NOMBRE
$user = 'root';             // 🔴 VERIFICA USUARIO
$pass = 'zenon';                 // 🔴 VERIFICA PASSWORD
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    // 🔥 MUY IMPORTANTE
    error_log('DB ERROR: ' . $e->getMessage());
    throw new Exception('Error de base de datos');
}
