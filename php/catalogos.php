<?php
$esApi = true;
require_once 'sesion.php';
require_once 'conexion.php';

$accion = trim($_GET['accion'] ?? '');
if ($accion != 'listar' && $_SESSION['rol'] != 'Administrador') {
    http_response_code(403); echo json_encode(['error'=>'No tiene permisos para realizar esta operación.']); exit;
}
if ($accion != 'listar' && $_SERVER['REQUEST_METHOD'] != 'POST') {
    http_response_code(405); echo json_encode(['error'=>'Método no válido.']); exit;
}

if ($accion === 'listar') {
    $salida = [
        'categoria' => [],
        'unidad'    => [],
        'rol'       => [],
        'usuario'   => [],
        'insumo'    => []
    ];

    $res = $conexion->query('SELECT * FROM categoria');
    while ($fila = $res->fetch_assoc()) {
        $salida['categoria'][] = $fila;
    }

    $res = $conexion->query('SELECT * FROM unidad');
    while ($fila = $res->fetch_assoc()) {
        $salida['unidad'][] = $fila;
    }

    $res = $conexion->query('SELECT * FROM rol');
    while ($fila = $res->fetch_assoc()) {
        $salida['rol'][] = $fila;
    }

    if ($_SESSION['rol'] == 'Administrador') {
    $res = $conexion->query('SELECT id_usuario, nombre, correo, id_rol FROM usuario');
    while ($fila = $res->fetch_assoc()) {
        $salida['usuario'][] = $fila;
    }

    }
    $res = $conexion->query('SELECT * FROM insumo');
    while ($fila = $res->fetch_assoc()) {
        $salida['insumo'][] = $fila;
    }

    echo json_encode($salida);
    exit;
}

if ($accion === 'guardar_insumo') {
    $nombre          = trim($_POST['nombre'] ?? '');
    $id_categoria    = (int) ($_POST['id_categoria'] ?? 0);
    $id_unidad       = (int) ($_POST['id_unidad'] ?? 0);
    $precio_unitario = (float) ($_POST['precio_unitario'] ?? 0);
    $stock_minimo    = (float) ($_POST['stock_minimo'] ?? 0);

    if ($nombre === '' || $id_categoria < 1 || $id_unidad < 1 || $precio_unitario <= 0 || $stock_minimo < 0) {
        echo json_encode(['error' => 'Completa los datos del insumo.']);
        exit;
    }

    $stmt = $conexion->prepare('INSERT INTO insumo (nombre, id_categoria, id_unidad, precio_unitario, stock_minimo) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('siidd', $nombre, $id_categoria, $id_unidad, $precio_unitario, $stock_minimo);

    if ($stmt->execute()) {
        echo json_encode(['mensaje' => 'Insumo guardado correctamente.']);
    } else {
        echo json_encode(['error' => 'No se pudo guardar el insumo.']);
    }
    $stmt->close();
    exit;
}

if ($accion === 'guardar_usuario') {
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $clave  = trim($_POST['clave'] ?? '');
    $id_rol = (int) ($_POST['id_rol'] ?? 0);

    if ($nombre === '' || $correo === '' || strlen($clave) < 6 || $id_rol < 1) {
        echo json_encode(['error' => 'Completa los datos del usuario.']);
        exit;
    }

    $hash = password_hash($clave, PASSWORD_DEFAULT);
    $stmt = $conexion->prepare('INSERT INTO usuario (nombre, correo, password_hash, id_rol) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('sssi', $nombre, $correo, $hash, $id_rol);

    if ($stmt->execute()) {
        echo json_encode(['mensaje' => 'Usuario guardado correctamente.']);
    } else {
        echo json_encode(['error' => 'No se pudo guardar el usuario.']);
    }
    $stmt->close();
    exit;
}

if ($accion === 'guardar_categoria') {
    $nombre = trim($_POST['nombre'] ?? '');

    if ($nombre === '') {
        echo json_encode(['error' => 'Escribe el nombre de la categoría.']);
        exit;
    }

    $stmt = $conexion->prepare('INSERT INTO categoria (nombre) VALUES (?)');
    $stmt->bind_param('s', $nombre);

    if ($stmt->execute()) {
        echo json_encode(['mensaje' => 'Categoría guardada correctamente.']);
    } else {
        echo json_encode(['error' => 'No se pudo guardar la categoría.']);
    }
    $stmt->close();
    exit;
}

if ($accion === 'guardar_unidad') {
    $nombre      = trim($_POST['nombre'] ?? '');
    $abreviatura = trim($_POST['abreviatura'] ?? '');

    if ($nombre === '' || $abreviatura === '') {
        echo json_encode(['error' => 'Completa nombre y abreviatura.']);
        exit;
    }

    $stmt = $conexion->prepare('INSERT INTO unidad (nombre, abreviatura) VALUES (?, ?)');
    $stmt->bind_param('ss', $nombre, $abreviatura);

    if ($stmt->execute()) {
        echo json_encode(['mensaje' => 'Unidad guardada correctamente.']);
    } else {
        echo json_encode(['error' => 'No se pudo guardar la unidad.']);
    }
    $stmt->close();
    exit;
}

echo json_encode(['error' => 'Acción no válida.']);