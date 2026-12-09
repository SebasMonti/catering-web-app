<?php
header('Content-Type: application/json; charset=utf-8');

$servidor = 'localhost';
$usuario = 'root';
$clave = 'Nacho1234';
$bd = 'catering_sc502';

mysqli_report(MYSQLI_REPORT_OFF);

$conexion = new mysqli($servidor, $usuario, $clave, $bd);

if ($conexion->connect_error) {
    http_response_code(500);
    echo json_encode([
        'error' => 'No se pudo conectar a la base de datos.'
    ]);
    exit;
}

$conexion->set_charset('utf8mb4');