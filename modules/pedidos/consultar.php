<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/auth.php';

header('Content-Type: application/json; charset=utf-8');
$user = require_login_api();

$q = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = require_post_json();
    $q = clean_text((string)($input['codigo'] ?? $input['q'] ?? ''));
} else {
    $q = clean_text((string)($_GET['codigo'] ?? $_GET['q'] ?? ''));
}

if ($q === '' || mb_strlen($q) < 2) {
    json_response(['ok' => false, 'error' => 'Ingrese un código (ej: PED-001), producto, cliente o proceso.'], 400);
}

$pdo = db();
$upper = strtoupper($q);
$isExactCode = (bool)preg_match('/^PED-\d{1,6}$/', $upper);

$baseSql = "SELECT ped.*, pr.id AS proceso_id, pr.codigo AS proceso_codigo, pr.tipo AS proceso_tipo,
                   pr.modalidades, pr.etapa_anterior, pr.etapa_siguiente, pr.descripcion AS proceso_descripcion
            FROM pedidos ped
            LEFT JOIN procesos pr ON pr.nombre = ped.etapa";

$coincidencias = [];
if ($isExactCode) {
    $st = $pdo->prepare($baseSql . ' WHERE ped.codigo = ? LIMIT 1');
    $st->execute([$upper]);
    $pedido = $st->fetch();
} else {
    $like = '%' . $q . '%';
    $st = $pdo->prepare($baseSql . ' WHERE ped.codigo LIKE ? OR ped.cliente LIKE ? OR ped.nombre_producto LIKE ? OR ped.etapa LIKE ? OR ped.ubicacion LIKE ? OR ped.estado LIKE ? ORDER BY ped.codigo ASC LIMIT 8');
    $st->execute([$like, $like, $like, $like, $like, $like]);
    $coincidencias = $st->fetchAll();
    $pedido = $coincidencias[0] ?? null;
}

if ($pedido) {
    $operarios = [];
    if (!empty($pedido['proceso_id'])) {
        $stOp = $pdo->prepare('SELECT codigo_operario, nombre, puesto, maquina_estacion, turno, unidades_asignadas, unidades_realizadas, estado FROM operarios_proceso WHERE proceso_id = ? ORDER BY codigo_operario ASC');
        $stOp->execute([(int)$pedido['proceso_id']]);
        $operarios = $stOp->fetchAll();
    }

    // Ruta personalizada del pedido
    $stRuta = $pdo->prepare("SELECT pr.*, p.nombre AS proceso_nombre, p.codigo AS proceso_codigo
        FROM pedido_ruta pr
        INNER JOIN procesos p ON p.id = pr.proceso_id
        WHERE pr.pedido_id = ?
        ORDER BY pr.orden_ruta ASC");
    $stRuta->execute([(int)$pedido['id']]);
    $rutaRaw = $stRuta->fetchAll();

    $ruta = [];
    $sumProg = 0;
    $sumProc = 0;
    foreach ($rutaRaw as $r) {
        $prog = (int)$r['cantidad_programada'];
        $proc = (int)$r['cantidad_procesada'];
        $sumProg += $prog;
        $sumProc += $proc;
        $ruta[] = [
            'orden_ruta' => (int)$r['orden_ruta'],
            'proceso_codigo' => $r['proceso_codigo'],
            'proceso_nombre' => $r['proceso_nombre'],
            'estado_etapa' => $r['estado_etapa'],
            'cantidad_programada' => $prog,
            'cantidad_procesada' => $proc,
            'cantidad_pendiente' => max(0, $prog - $proc),
            'area_responsable' => $r['area_responsable'] ?: $r['proceso_nombre'],
            'tiempo_transcurrido' => tiempo_transcurrido_texto($r['fecha_inicio_etapa'], $r['fecha_fin_etapa']),
            'observacion' => $r['observacion'],
        ];
    }

    // Incidencias del pedido
    $stInc = $pdo->prepare("SELECT r.titulo, r.descripcion, r.prioridad, r.estado, r.fecha_reporte, p.nombre AS area
        FROM reportes_incidencias r
        LEFT JOIN procesos p ON p.id = r.proceso_id
        WHERE r.pedido_id = ?
        ORDER BY r.fecha_reporte DESC");
    $stInc->execute([(int)$pedido['id']]);
    $incidencias = $stInc->fetchAll();

    $hoy = date('Y-m-d');
    $retrasado = (!empty($pedido['fecha_entrega']) && $pedido['fecha_entrega'] < $hoy && $pedido['estado'] !== 'Completado');
    $diasRetraso = $retrasado ? (int)floor((strtotime($hoy) - strtotime($pedido['fecha_entrega'])) / 86400) : 0;

    $avanceCalculado = $sumProg > 0 ? min(100, (int)round(($sumProc / $sumProg) * 100)) : (int)$pedido['avance'];
    $cantTotal = (int)$pedido['cantidad_productos'];
    $cantProcEtapa = 0;
    foreach ($ruta as $rt) {
        if ($rt['estado_etapa'] === 'en_proceso' || $rt['estado_etapa'] === 'detenido') {
            $cantProcEtapa = $rt['cantidad_procesada'];
            break;
        }
    }
    if ($cantProcEtapa === 0 && $pedido['estado'] === 'Completado') $cantProcEtapa = $cantTotal;

    $respuesta = "Pedido {$pedido['codigo']} ({$pedido['nombre_producto']}): etapa {$pedido['etapa']}, avance {$avanceCalculado}%, estado {$pedido['estado']}.";
    $ins = $pdo->prepare('INSERT INTO consultas (usuario_id,pregunta,tipo,resultado,pedido_id,respuesta_mostrada) VALUES (?,?,?,?,?,?)');
    $ins->execute([$user['id'], $q, 'pedido', 'encontrado', $pedido['id'], $respuesta]);

    json_response([
        'ok' => true,
        'resultado' => 'encontrado',
        'pedido' => [
            'codigo' => $pedido['codigo'],
            'cliente' => $pedido['cliente'] ?? '',
            'nombre_producto' => $pedido['nombre_producto'] ?? '',
            'descripcion_producto' => $pedido['descripcion_producto'] ?? '',
            'etapa' => $pedido['etapa'],
            'ubicacion' => $pedido['ubicacion'],
            'cantidad_productos' => $cantTotal,
            'cantidad_procesada_etapa' => $cantProcEtapa,
            'cantidad_pendiente_etapa' => max(0, $cantTotal - $cantProcEtapa),
            'avance' => (int)$pedido['avance'],
            'avance_ruta' => $avanceCalculado,
            'criterio_avance' => $sumProg > 0 ? "Calculado sobre ruta: {$sumProc} / {$sumProg} unidades procesadas en etapas" : 'Avance directo de etapa',
            'estado' => $pedido['estado'],
            'fecha_inicio' => $pedido['fecha_inicio'],
            'fecha_entrega' => $pedido['fecha_entrega'],
            'retrasado' => $retrasado,
            'dias_retraso' => $diasRetraso,
            'verificado_supervisor' => (int)$pedido['verificado_supervisor'],
            'ultima_verificacion' => $pedido['ultima_verificacion'],
            'fecha_actualizacion' => $pedido['fecha_actualizacion'],
            'proceso_codigo' => $pedido['proceso_codigo'],
            'proceso_tipo' => $pedido['proceso_tipo'],
            'modalidades' => $pedido['modalidades'],
            'etapa_anterior' => $pedido['etapa_anterior'],
            'etapa_siguiente' => $pedido['etapa_siguiente'],
            'proceso_descripcion' => $pedido['proceso_descripcion'],
        ],
        'ruta' => $ruta,
        'incidencias' => $incidencias,
        'operarios' => $operarios,
        'coincidencias' => array_map(static function ($c) {
            return ['codigo' => $c['codigo'], 'etapa' => $c['etapa'], 'avance' => (int)$c['avance']];
        }, $coincidencias),
    ]);
}

$msg = "No se encontró el producto o pedido '{$q}'. Verifique el código o consulte con Planeamiento.";
$ins = $pdo->prepare('INSERT INTO consultas (usuario_id,pregunta,tipo,resultado,respuesta_mostrada) VALUES (?,?,?,?,?)');
$ins->execute([$user['id'], $q, 'pedido', 'no_encontrado', $msg]);
$consultaId = (int)$pdo->lastInsertId();
$resp = $pdo->query("SELECT id, area, rol FROM responsables WHERE area='Planeamiento' AND activo=1 LIMIT 1")->fetch();
if ($resp) {
    $der = $pdo->prepare('INSERT INTO derivaciones (consulta_id,responsable_id,motivo,estado) VALUES (?,?,?,?)');
    $der->execute([$consultaId, $resp['id'], 'Producto/pedido no encontrado: ' . $q, 'Pendiente']);
}
json_response(['ok' => true, 'resultado' => 'no_encontrado', 'mensaje' => $msg, 'derivar_a' => $resp ? ['area'=>$resp['area'],'rol'=>$resp['rol']] : null]);
