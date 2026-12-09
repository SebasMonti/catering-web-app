<?php
require_once 'conexion.php';

$accion = trim($_GET['accion'] ?? '');

if ($accion === 'listar') {
    $salida = [
        'lote'              => [],
        'receta'            => [],
        'receta_ingrediente'=> [],
        'menu'              => [],
        'menu_receta'       => [],
        'evento'            => [],
        'calculo_porciones' => [],
        'lista_compras'     => [],
        'movimiento_stock'  => [],
        'sobrante'          => []
    ];

    foreach ($salida as $tabla => $vacio) {
        $res = $conexion->query("SELECT * FROM $tabla");
        while ($fila = $res->fetch_assoc()) {
            $salida[$tabla][] = $fila;
        }
    }

    echo json_encode($salida);
    exit;
}

if ($accion === 'guardar_evento') {
    $id_usuario            = 1;
    $nombre_cliente        = trim($_POST['nombre_cliente'] ?? '');
    $correo_cliente        = trim($_POST['correo_cliente'] ?? '');
    $telefono_cliente      = trim($_POST['telefono_cliente'] ?? '');
    $fecha_evento          = trim($_POST['fecha_evento'] ?? '');
    $hora_evento           = trim($_POST['hora_evento'] ?? '');
    $lugar                 = trim($_POST['lugar'] ?? '');
    $tipo_evento           = trim($_POST['tipo_evento'] ?? '');
    $invitados_confirmados = (int) ($_POST['invitados_confirmados'] ?? 0);
    $id_menu               = (int) ($_POST['id_menu'] ?? 0);
    $estado                = 'cotizado';

    if ($nombre_cliente === '' || $correo_cliente === '' || $telefono_cliente === '' || $fecha_evento === '' || $hora_evento === '' || $lugar === '' || $invitados_confirmados < 1 || $id_menu < 1) {
        echo json_encode(['error' => 'Completa todos los campos del evento.']);
        exit;
    }

    $stmt = $conexion->prepare('INSERT INTO evento (id_usuario, nombre_cliente, correo_cliente, telefono_cliente, fecha_evento, hora_evento, lugar, tipo_evento, invitados_confirmados, id_menu, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('isssssssiis', $id_usuario, $nombre_cliente, $correo_cliente, $telefono_cliente, $fecha_evento, $hora_evento, $lugar, $tipo_evento, $invitados_confirmados, $id_menu, $estado);

    if ($stmt->execute()) {
        echo json_encode(['mensaje' => 'Evento guardado correctamente.']);
    } else {
        echo json_encode(['error' => 'No se pudo guardar el evento.']);
    }
    $stmt->close();
    exit;
}

if ($accion === 'guardar_lote') {
    $id_insumo         = (int) ($_POST['id_insumo'] ?? 0);
    $cantidad          = (float) ($_POST['cantidad'] ?? 0);
    $fecha_ingreso     = trim($_POST['fecha_ingreso'] ?? '');
    $fecha_vencimiento = trim($_POST['fecha_vencimiento'] ?? '');

    if ($id_insumo < 1 || $cantidad <= 0 || $fecha_ingreso === '' || $fecha_vencimiento === '' || $fecha_vencimiento < $fecha_ingreso) {
        echo json_encode(['error' => 'Datos del lote no válidos.']);
        exit;
    }

    $stmt = $conexion->prepare('INSERT INTO lote (id_insumo, cantidad_inicial, cantidad_actual, fecha_ingreso, fecha_vencimiento) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('iddss', $id_insumo, $cantidad, $cantidad, $fecha_ingreso, $fecha_vencimiento);

    if ($stmt->execute()) {
        $id_lote = $conexion->insert_id;
        $stmtMov = $conexion->prepare('INSERT INTO movimiento_stock (id_lote, id_evento, tipo_movimiento, cantidad) VALUES (?, NULL, "entrada", ?)');
        $stmtMov->bind_param('id', $id_lote, $cantidad);
        $stmtMov->execute();
        $stmtMov->close();

        echo json_encode(['mensaje' => 'Entrada de inventario registrada.']);
    } else {
        echo json_encode(['error' => 'No se pudo guardar el lote.']);
    }
    $stmt->close();
    exit;
}

if ($accion === 'guardar_sobrante') {
    $id_evento          = (int) ($_POST['id_evento'] ?? 0);
    $id_insumo          = (int) ($_POST['id_insumo'] ?? 0);
    $cantidad_preparada = (float) ($_POST['cantidad_preparada'] ?? 0);
    $cantidad_sobrante  = (float) ($_POST['cantidad_sobrante'] ?? 0);
    $destino            = trim($_POST['destino'] ?? '');

    if ($id_evento < 1 || $id_insumo < 1 || $cantidad_preparada <= 0 || $cantidad_sobrante < 0 || $cantidad_sobrante > $cantidad_preparada || $destino === '') {
        echo json_encode(['error' => 'Datos del sobrante no válidos.']);
        exit;
    }

    $stmt = $conexion->prepare('INSERT INTO sobrante (id_evento, id_insumo, cantidad_preparada, cantidad_sobrante, destino) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('iidds', $id_evento, $id_insumo, $cantidad_preparada, $cantidad_sobrante, $destino);

    if ($stmt->execute()) {
        if ($destino === 'reutilizacion' && $cantidad_sobrante > 0) {
            $hoy = date('Y-m-d');
            $vence = date('Y-m-d', strtotime('+7 days'));
            $stmtLote = $conexion->prepare('INSERT INTO lote (id_insumo, cantidad_inicial, cantidad_actual, fecha_ingreso, fecha_vencimiento) VALUES (?, ?, ?, ?, ?)');
            $stmtLote->bind_param('iddss', $id_insumo, $cantidad_sobrante, $cantidad_sobrante, $hoy, $vence);
            $stmtLote->execute();
            $id_lote = $conexion->insert_id;
            $stmtLote->close();

            $stmtMov = $conexion->prepare('INSERT INTO movimiento_stock (id_lote, id_evento, tipo_movimiento, cantidad) VALUES (?, ?, "entrada", ?)');
            $stmtMov->bind_param('iid', $id_lote, $id_evento, $cantidad_sobrante);
            $stmtMov->execute();
            $stmtMov->close();
        }

        echo json_encode(['mensaje' => 'Sobrante registrado correctamente.']);
    } else {
        echo json_encode(['error' => 'No se pudo registrar el sobrante.']);
    }
    $stmt->close();
    exit;
}

if ($accion === 'guardar_receta') {
    $nombre                 = trim($_POST['nombre'] ?? '');
    $tamano_porcion         = (float) ($_POST['tamano_porcion'] ?? 0);
    $rendimiento_porcentaje = (float) ($_POST['rendimiento_porcentaje'] ?? 0);

    if ($nombre === '' || $tamano_porcion <= 0 || $rendimiento_porcentaje <= 0 || $rendimiento_porcentaje > 100) {
        echo json_encode(['error' => 'Completa los datos de la receta.']);
        exit;
    }

    $stmt = $conexion->prepare('INSERT INTO receta (nombre, tamano_porcion, unidad_porcion, rendimiento_porcentaje) VALUES (?, ?, "g", ?)');
    $stmt->bind_param('sdd', $nombre, $tamano_porcion, $rendimiento_porcentaje);

    if ($stmt->execute()) {
        echo json_encode(['id_receta' => $conexion->insert_id, 'mensaje' => 'Receta guardada correctamente.']);
    } else {
        echo json_encode(['error' => 'No se pudo guardar la receta.']);
    }
    $stmt->close();
    exit;
}

if ($accion === 'guardar_receta_ingrediente') {
    $id_receta     = (int) ($_POST['id_receta'] ?? 0);
    $id_insumo     = (int) ($_POST['id_insumo'] ?? 0);
    $cantidad_neta = (float) ($_POST['cantidad_neta'] ?? 0);

    if ($id_receta < 1 || $id_insumo < 1 || $cantidad_neta <= 0) {
        echo json_encode(['error' => 'Ingrediente no válido.']);
        exit;
    }

    $stmt = $conexion->prepare('INSERT INTO receta_ingrediente (id_receta, id_insumo, cantidad_neta) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE cantidad_neta = cantidad_neta + VALUES(cantidad_neta)');
    $stmt->bind_param('iid', $id_receta, $id_insumo, $cantidad_neta);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['mensaje' => 'Ingrediente guardado.']);
    exit;
}

if ($accion === 'guardar_menu') {
    $nombre      = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');

    if ($nombre === '' || $descripcion === '') {
        echo json_encode(['error' => 'Completa los datos del menú.']);
        exit;
    }

    $stmt = $conexion->prepare('INSERT INTO menu (nombre, descripcion) VALUES (?, ?)');
    $stmt->bind_param('ss', $nombre, $descripcion);

    if ($stmt->execute()) {
        echo json_encode(['id_menu' => $conexion->insert_id, 'mensaje' => 'Menú guardado correctamente.']);
    } else {
        echo json_encode(['error' => 'No se pudo guardar el menú.']);
    }
    $stmt->close();
    exit;
}

if ($accion === 'guardar_menu_receta') {
    $id_menu   = (int) ($_POST['id_menu'] ?? 0);
    $id_receta = (int) ($_POST['id_receta'] ?? 0);

    if ($id_menu < 1 || $id_receta < 1) {
        echo json_encode(['error' => 'Relación de menú y receta no válida.']);
        exit;
    }

    $stmt = $conexion->prepare('INSERT IGNORE INTO menu_receta (id_menu, id_receta) VALUES (?, ?)');
    $stmt->bind_param('ii', $id_menu, $id_receta);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['mensaje' => 'Receta asociada al menú.']);
    exit;
}

if ($accion === 'limpiar_calculo') {
    $id_evento = (int) ($_POST['id_evento'] ?? 0);
    if ($id_evento > 0) {
        $conexion->query("DELETE FROM calculo_porciones WHERE id_evento = $id_evento");
        $conexion->query("DELETE FROM lista_compras WHERE id_evento = $id_evento");
    }
    echo json_encode(['mensaje' => 'Cálculo anterior limpiado.']);
    exit;
}

if ($accion === 'guardar_calculo_fila') {
    $id_evento       = (int) ($_POST['id_evento'] ?? 0);
    $id_insumo       = (int) ($_POST['id_insumo'] ?? 0);
    $cantidad_bruta  = (float) ($_POST['cantidad_bruta'] ?? 0);
    $costo_estimado  = (float) ($_POST['costo_estimado'] ?? 0);

    $stmt = $conexion->prepare('INSERT INTO calculo_porciones (id_evento, id_insumo, cantidad_bruta, costo_estimado) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('iidd', $id_evento, $id_insumo, $cantidad_bruta, $costo_estimado);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['mensaje' => 'Cálculo guardado.']);
    exit;
}

if ($accion === 'guardar_compra_fila') {
    $id_evento         = (int) ($_POST['id_evento'] ?? 0);
    $id_insumo         = (int) ($_POST['id_insumo'] ?? 0);
    $cantidad_faltante = (float) ($_POST['cantidad_faltante'] ?? 0);
    $costo_total       = (float) ($_POST['costo_total'] ?? 0);

    $stmt = $conexion->prepare('INSERT INTO lista_compras (id_evento, id_insumo, cantidad_faltante, costo_total) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('iidd', $id_evento, $id_insumo, $cantidad_faltante, $costo_total);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['mensaje' => 'Compra guardada.']);
    exit;
}

if ($accion === 'abastecer') {
    $id_compra = (int) ($_POST['id_compra'] ?? 0);
    $id_evento = (int) ($_POST['id_evento'] ?? 0);
    $id_insumo = (int) ($_POST['id_insumo'] ?? 0);
    $cantidad  = (float) ($_POST['cantidad'] ?? 0);
    $hoy       = date('Y-m-d');
    $vence     = date('Y-m-d', strtotime('+15 days'));

    if ($id_compra < 1 || $id_insumo < 1 || $cantidad <= 0) {
        echo json_encode(['error' => 'Datos de abastecimiento no válidos.']);
        exit;
    }

    $stmtLote = $conexion->prepare('INSERT INTO lote (id_insumo, cantidad_inicial, cantidad_actual, fecha_ingreso, fecha_vencimiento) VALUES (?, ?, ?, ?, ?)');
    $stmtLote->bind_param('iddss', $id_insumo, $cantidad, $cantidad, $hoy, $vence);

    if ($stmtLote->execute()) {
        $id_lote = $conexion->insert_id;
        $stmtMov = $conexion->prepare('INSERT INTO movimiento_stock (id_lote, id_evento, tipo_movimiento, cantidad) VALUES (?, ?, "entrada", ?)');
        $stmtMov->bind_param('iid', $id_lote, $id_evento, $cantidad);
        $stmtMov->execute();
        $stmtMov->close();

        $stmtDel = $conexion->prepare('DELETE FROM lista_compras WHERE id_compra = ?');
        $stmtDel->bind_param('i', $id_compra);
        $stmtDel->execute();
        $stmtDel->close();

        echo json_encode(['mensaje' => 'Faltante abastecido en lote #' . $id_lote . '.']);
    } else {
        echo json_encode(['error' => 'No se pudo abastecer el faltante.']);
    }
    $stmtLote->close();
    exit;
}

if ($accion === 'confirmar_evento') {
    $id_evento      = (int) ($_POST['id_evento'] ?? 0);
    $id_lote        = (int) ($_POST['id_lote'] ?? 0);
    $cantidad       = (float) ($_POST['cantidad'] ?? 0);
    $nueva_cantidad = (float) ($_POST['nueva_cantidad'] ?? 0);

    if ($id_lote > 0 && $cantidad > 0) {
        $stmtLote = $conexion->prepare('UPDATE lote SET cantidad_actual = ? WHERE id_lote = ?');
        $stmtLote->bind_param('di', $nueva_cantidad, $id_lote);
        $stmtLote->execute();
        $stmtLote->close();

        $stmtMov = $conexion->prepare('INSERT INTO movimiento_stock (id_lote, id_evento, tipo_movimiento, cantidad) VALUES (?, ?, "salida", ?)');
        $stmtMov->bind_param('iid', $id_lote, $id_evento, $cantidad);
        $stmtMov->execute();
        $stmtMov->close();
    }

    echo json_encode(['mensaje' => 'Salida registrada.']);
    exit;
}

if ($accion === 'marcar_confirmado') {
    $id_evento = (int) ($_POST['id_evento'] ?? 0);
    $stmt = $conexion->prepare('UPDATE evento SET estado = "confirmado" WHERE id_evento = ?');
    $stmt->bind_param('i', $id_evento);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['mensaje' => 'Evento confirmado y existencias descontadas según criterio FEFO.']);
    exit;
}

if ($accion === 'realizar_evento') {
    $id_evento = (int) ($_POST['id_evento'] ?? 0);
    $stmt = $conexion->prepare('UPDATE evento SET estado = "realizado" WHERE id_evento = ?');
    $stmt->bind_param('i', $id_evento);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['mensaje' => 'Estado del evento actualizado a realizado.']);
    exit;
}

echo json_encode(['error' => 'Acción no válida.']);