<?php
$esApi = true;
require_once 'sesion.php';
require_once 'conexion.php';

$accion = trim($_GET['accion'] ?? '');
if ($accion != 'listar' && $_SERVER['REQUEST_METHOD'] != 'POST') {
    http_response_code(405); echo json_encode(['error'=>'Método no válido.']); exit;
}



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
    $id_usuario            = (int) $_SESSION["id_usuario"];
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
    
    if (!fechaValida($fecha_evento) || $fecha_evento < date('Y-m-d')) {
        echo json_encode(['error' => 'La fecha del evento no puede ser anterior a hoy.']);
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


mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function ejecutar($sql, $tipos, ...$valores) {
    global $conexion;
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param($tipos, ...$valores);
    $stmt->execute();
    $stmt->close();
}
function fila($sql) {
    global $conexion;
    return $conexion->query($sql)->fetch_assoc();
}
function validar($condicion, $mensaje) {
    if (!$condicion) throw new Exception($mensaje);
}
function fechaValida($fecha) {
    $partes = explode('-', $fecha);
    return count($partes)==3 && preg_match('/^\d{4}-\d{2}-\d{2}$/D',$fecha) && checkdate((int)$partes[1],(int)$partes[2],(int)$partes[0]);
}
function registrarLote($insumo,$cantidad,$ingreso,$vence,$evento=null) {
    global $conexion;
    validar($insumo>0 && $cantidad>0 && fechaValida($ingreso) && fechaValida($vence) && $vence >= $ingreso,'Datos del lote no válidos.');
    ejecutar('INSERT INTO lote (id_insumo,cantidad_inicial,cantidad_actual,fecha_ingreso,fecha_vencimiento) VALUES (?,?,?,?,?)','iddss',$insumo,$cantidad,$cantidad,$ingreso,$vence);
    $id=$conexion->insert_id;
    ejecutar("INSERT INTO movimiento_stock (id_lote,id_evento,tipo_movimiento,cantidad) VALUES (?,?,'entrada',?)",'iid',$id,$evento,$cantidad);
}
function calcular($id) {
    global $conexion;
    $evento=fila("SELECT * FROM evento WHERE id_evento=$id FOR UPDATE");
    validar($evento && $evento['estado']=='cotizado','Solo se pueden calcular eventos cotizados.');
    $menu=(int)$evento['id_menu'];
    $invitados=(int)$evento['invitados_confirmados'];
    $fecha=$evento['fecha_evento'];
    $fecha=max($fecha,date('Y-m-d'));
    $resultado=$conexion->query("SELECT ri.id_insumo, SUM($invitados * ri.cantidad_neta / (r.rendimiento_porcentaje/100)) AS cantidad, i.precio_unitario FROM menu_receta mr JOIN receta r ON r.id_receta=mr.id_receta JOIN receta_ingrediente ri ON ri.id_receta=r.id_receta JOIN insumo i ON i.id_insumo=ri.id_insumo WHERE mr.id_menu=$menu GROUP BY ri.id_insumo,i.precio_unitario");
    validar($resultado->num_rows>0,'El menú no tiene ingredientes.');
    $conexion->query("DELETE FROM calculo_porciones WHERE id_evento=$id");
    $conexion->query("DELETE FROM lista_compras WHERE id_evento=$id");
    while($r=$resultado->fetch_assoc()) {
        $insumo=(int)$r['id_insumo']; $cantidad=round((float)$r['cantidad'],2); $precio=(float)$r['precio_unitario'];
        $stock=fila("SELECT COALESCE(SUM(cantidad_actual),0) AS total FROM lote WHERE id_insumo=$insumo AND fecha_ingreso<=CURDATE() AND fecha_vencimiento>='$fecha'");
        $falta=round(max(0,$cantidad-(float)$stock['total']),2);
        ejecutar('INSERT INTO calculo_porciones (id_evento,id_insumo,cantidad_bruta,costo_estimado) VALUES (?,?,?,?)','iidd',$id,$insumo,$cantidad,round($cantidad*$precio,2));
        if($falta>0) ejecutar('INSERT INTO lista_compras (id_evento,id_insumo,cantidad_faltante,costo_total) VALUES (?,?,?,?)','iidd',$id,$insumo,$falta,round($falta*$precio,2));
    }
    return $fecha;
}
try {
    $conexion->begin_transaction();
    $mensaje='Operación guardada.';
    switch ($accion) {
        case 'guardar_lote':
            registrarLote((int)($_POST['id_insumo']??0),(float)($_POST['cantidad']??0),$_POST['fecha_ingreso']??'',$_POST['fecha_vencimiento']??'');
            $mensaje='Entrada de inventario registrada.';
            break;
        case 'guardar_sobrante':
            $id=(int)($_POST['id_evento']??0); $insumo=(int)($_POST['id_insumo']??0);
            $prep=(float)($_POST['cantidad_preparada']??0); $sob=(float)($_POST['cantidad_sobrante']??-1); $destino=$_POST['destino']??'';
            validar($id>0 && $insumo>0 && $prep>0 && $sob>=0 && $sob<=$prep && in_array($destino,['donacion','reutilizacion','desecho']),'Datos del sobrante no válidos.');
            ejecutar('INSERT INTO sobrante (id_evento,id_insumo,cantidad_preparada,cantidad_sobrante,destino) VALUES (?,?,?,?,?)','iidds',$id,$insumo,$prep,$sob,$destino);
            $mensaje='Sobrante registrado. La reutilización no agrega existencias automáticamente.';
            break;
        case 'guardar_receta':
            $nombre=trim($_POST['nombre']??''); $tam=(float)($_POST['tamano_porcion']??0); $rend=(float)($_POST['rendimiento_porcentaje']??0);
            $ingredientes=json_decode($_POST['ingredientes']??'[]',true);
            validar($nombre!='' && $tam>0 && $rend>0 && $rend<=100 && is_array($ingredientes) && count($ingredientes)>0,'Completa los datos de la receta.');
            ejecutar("INSERT INTO receta (nombre,tamano_porcion,unidad_porcion,rendimiento_porcentaje) VALUES (?,?,'g',?)",'sdd',$nombre,$tam,$rend);
            $id=$conexion->insert_id;
            foreach($ingredientes as $ing) {
                $insumo=(int)($ing['id_insumo']??0); $cantidad=(float)($ing['cantidad_neta']??0);
                validar($insumo>0 && $cantidad>0,'Ingrediente no válido.');
                ejecutar('INSERT INTO receta_ingrediente (id_receta,id_insumo,cantidad_neta) VALUES (?,?,?) ON DUPLICATE KEY UPDATE cantidad_neta=cantidad_neta+VALUES(cantidad_neta)','iid',$id,$insumo,$cantidad);
            }
            $mensaje='Receta guardada correctamente.';
            break;
        case 'guardar_menu':
            $nombre=trim($_POST['nombre']??''); $desc=trim($_POST['descripcion']??''); $recetas=json_decode($_POST['recetas']??'[]',true);
            validar($nombre!='' && $desc!='' && is_array($recetas) && count($recetas)>0,'Completa los datos del menú.');
            ejecutar('INSERT INTO menu (nombre,descripcion) VALUES (?,?)','ss',$nombre,$desc); $id=$conexion->insert_id;
            foreach(array_unique($recetas) as $receta) ejecutar('INSERT INTO menu_receta (id_menu,id_receta) VALUES (?,?)','ii',$id,(int)$receta);
            $mensaje='Menú guardado correctamente.';
            break;
        case 'calcular_evento':
            calcular((int)($_POST['id_evento']??0)); $mensaje='Cálculo guardado correctamente.'; break;
        case 'abastecer':
            $id=(int)($_POST['id_compra']??0); $compra=fila("SELECT * FROM lista_compras WHERE id_compra=$id FOR UPDATE");
            validar($compra,'La compra ya no existe.');
            $vence=$_POST['fecha_vencimiento']??'';
            registrarLote((int)$compra['id_insumo'],(float)$compra['cantidad_faltante'],date('Y-m-d'),$vence,(int)$compra['id_evento']);
            $conexion->query("DELETE FROM lista_compras WHERE id_compra=$id");
            $mensaje='Faltante abastecido.'; break;
        case 'confirmar_evento':
            $id=(int)($_POST['id_evento']??0); $fecha=calcular($id);
            $calculos=$conexion->query("SELECT * FROM calculo_porciones WHERE id_evento=$id ORDER BY id_insumo");
            while($c=$calculos->fetch_assoc()) {
                $insumo=(int)$c['id_insumo']; $restante=(float)$c['cantidad_bruta'];
                $lotes=$conexion->query("SELECT * FROM lote WHERE id_insumo=$insumo AND cantidad_actual>0 AND fecha_ingreso<=CURDATE() AND fecha_vencimiento>='$fecha' ORDER BY fecha_vencimiento,id_lote FOR UPDATE");
                while($restante>0 && ($l=$lotes->fetch_assoc())) {
                    $lote=(int)$l['id_lote']; $tomar=min($restante,(float)$l['cantidad_actual']);
                    ejecutar('UPDATE lote SET cantidad_actual=cantidad_actual-? WHERE id_lote=?','di',$tomar,$lote);
                    ejecutar("INSERT INTO movimiento_stock (id_lote,id_evento,tipo_movimiento,cantidad) VALUES (?,?,'salida',?)",'iid',$lote,$id,$tomar);
                    $restante=round($restante-$tomar,2);
                }
                validar($restante<=0,'Existencias insuficientes. Calcula y abastece los faltantes antes de confirmar.');
            }
            $conexion->query("UPDATE evento SET estado='confirmado' WHERE id_evento=$id");
            $mensaje='Evento confirmado y existencias descontadas según FEFO.'; break;
        case 'realizar_evento':
            $id=(int)($_POST['id_evento']??0); $evento=fila("SELECT estado FROM evento WHERE id_evento=$id FOR UPDATE");
            validar($evento && $evento['estado']=='confirmado','Solo se pueden finalizar eventos confirmados.');
            $conexion->query("UPDATE evento SET estado='realizado' WHERE id_evento=$id");
            $mensaje='Evento realizado.'; break;
        default: throw new Exception('Acción no válida.');
    }
    $conexion->commit();
    echo json_encode(['mensaje'=>$mensaje]);
} catch (mysqli_sql_exception $e) {
    $conexion->rollback();
    echo json_encode(['error'=>'No se pudo guardar la operación en MySQL. Verifique los datos.']);
} catch (Exception $e) {
    $conexion->rollback();
    echo json_encode(['error'=>$e->getMessage()]);
}
