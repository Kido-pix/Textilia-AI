<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/normalizar.php';
require_once __DIR__ . '/puntuacion.php';

header('Content-Type: application/json; charset=utf-8');
$user = require_login_api();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Método no permitido.'], 405);
}
$input = require_post_json();
$pregunta = clean_text((string)($input['pregunta'] ?? ''));
if ($pregunta === '' || mb_strlen($pregunta) < 3) {
    json_response(['ok' => false, 'error' => 'Ingrese una consulta válida (mínimo 3 caracteres).'], 400);
}
if (mb_strlen($pregunta) > 500) {
    json_response(['ok' => false, 'error' => 'La consulta es demasiado larga.'], 400);
}

$norm = normalizar($pregunta);
$tokens = tokenizar($pregunta);
$categoriaDetectada = detectar_categoria($norm);
$codigoPedido = extraer_codigo_pedido($pregunta);

$pdo = db();

// Si detecta código de pedido, priorizar consulta de pedido
if ($codigoPedido) {
    $st = $pdo->prepare('SELECT * FROM pedidos WHERE codigo = ? LIMIT 1');
    $st->execute([$codigoPedido]);
    $pedido = $st->fetch();
    if ($pedido) {
        $stR = $pdo->prepare("SELECT cantidad_programada, cantidad_procesada FROM pedido_ruta pr INNER JOIN procesos p ON p.id = pr.proceso_id WHERE pr.pedido_id = ? AND p.nombre = ? LIMIT 1");
        $stR->execute([$pedido['id'], $pedido['etapa']]);
        $rEtapa = $stR->fetch();
        $prog = $rEtapa ? (int)$rEtapa['cantidad_programada'] : (int)$pedido['cantidad_productos'];
        $procCant = $rEtapa ? (int)$rEtapa['cantidad_procesada'] : (int)round($prog * ((int)$pedido['avance'] / 100));
        $faltan = max(0, $prog - $procCant);
        $retrasoTxt = (!empty($pedido['fecha_entrega']) && $pedido['fecha_entrega'] < date('Y-m-d') && $pedido['estado'] !== 'Completado') ? ' · RETRASADO (entrega: ' . $pedido['fecha_entrega'] . ')' : '';

        $respuesta = "Pedido {$pedido['codigo']} ({$pedido['nombre_producto']} · {$pedido['cliente']}): etapa {$pedido['etapa']}, ubicación {$pedido['ubicacion']}, avance {$pedido['avance']}% ({$procCant}/{$prog} prendas; faltan {$faltan}), estado {$pedido['estado']}{$retrasoTxt}.";
        $ins = $pdo->prepare('INSERT INTO consultas (usuario_id,pregunta,tipo,resultado,conocimiento_id,pedido_id,respuesta_mostrada) VALUES (?,?,?,?,NULL,?,?)');
        $ins->execute([$user['id'], $pregunta, 'pedido', 'encontrado', $pedido['id'], $respuesta]);
        json_response([
            'ok' => true,
            'tipo' => 'pedido',
            'resultado' => 'encontrado',
            'respuesta' => $respuesta,
            'pedido' => [
                'codigo' => $pedido['codigo'],
                'etapa' => $pedido['etapa'],
                'ubicacion' => $pedido['ubicacion'],
                'avance' => (int)$pedido['avance'],
                'estado' => $pedido['estado'],
                'fecha_actualizacion' => $pedido['fecha_actualizacion'],
            ],
            'fuente' => ['documento' => 'Plan de Producción Textil', 'version' => 'v1.0', 'fecha' => $pedido['fecha_actualizacion']],
        ]);
    } else {
        $ins = $pdo->prepare('INSERT INTO consultas (usuario_id,pregunta,tipo,resultado,respuesta_mostrada) VALUES (?,?,?,?,?)');
        $msg = "No se encontró el pedido {$codigoPedido} en los registros. Verifique el código o consulte con Planeamiento.";
        $ins->execute([$user['id'], $pregunta, 'pedido', 'no_encontrado', $msg]);
        $consultaId = (int)$pdo->lastInsertId();
        $resp = $pdo->query("SELECT id FROM responsables WHERE area='Planeamiento' AND activo=1 LIMIT 1")->fetch();
        if ($resp) {
            $der = $pdo->prepare('INSERT INTO derivaciones (consulta_id,responsable_id,motivo,estado) VALUES (?,?,?,?)');
            $der->execute([$consultaId, $resp['id'], 'Pedido no encontrado: ' . $codigoPedido, 'Pendiente']);
        }
        json_response([
            'ok' => true,
            'tipo' => 'pedido',
            'resultado' => 'no_encontrado',
            'respuesta' => $msg,
            'derivar_a' => $resp ? ['area' => 'Planeamiento', 'rol' => 'Analista de Planeamiento'] : null,
        ]);
    }
}

// Consultas operativas en vivo sobre pedidos, rutas, áreas e incidencias (Planeamiento)
$opRespuesta = null;
$hoyStr = date('Y-m-d');

if (strpos($norm, 'retrasad') !== false || strpos($norm, 'atrasad') !== false) {
    $st = $pdo->prepare("SELECT codigo, cliente, nombre_producto, etapa, fecha_entrega, DATEDIFF(?, fecha_entrega) AS dias FROM pedidos WHERE fecha_entrega < ? AND estado <> 'Completado' ORDER BY fecha_entrega ASC");
    $st->execute([$hoyStr, $hoyStr]);
    $list = $st->fetchAll();
    if ($list) {
        $items = array_map(static function ($r) {
            return "{$r['codigo']} ({$r['cliente']} · {$r['nombre_producto']}) en {$r['etapa']} — {$r['dias']} día(s) de retraso (entrega {$r['fecha_entrega']})";
        }, $list);
        $opRespuesta = 'Pedidos retrasados (' . count($list) . '): ' . implode('; ', $items) . '.';
    } else {
        $opRespuesta = 'No hay pedidos retrasados registrados en la base de datos.';
    }
} elseif ((strpos($norm, 'area') !== false || strpos($norm, 'areas') !== false) && (strpos($norm, 'mayor') !== false || strpos($norm, 'mas') !== false) && strpos($norm, 'pendiente') !== false) {
    $list = $pdo->query("SELECT p.nombre, COUNT(*) AS cant FROM pedido_ruta pr INNER JOIN procesos p ON p.id = pr.proceso_id WHERE pr.estado_etapa = 'pendiente' GROUP BY p.id, p.nombre ORDER BY cant DESC, p.orden ASC LIMIT 5")->fetchAll();
    if ($list) {
        $items = array_map(static function ($r) { return "{$r['nombre']} ({$r['cant']} pendientes)"; }, $list);
        $opRespuesta = 'Áreas con mayor cantidad de pedidos pendientes: ' . implode(', ', $items) . '.';
    } else {
        $opRespuesta = 'No existen etapas pendientes en las rutas registradas.';
    }
} elseif ((strpos($norm, 'pedido') !== false || strpos($norm, 'cual') !== false || strpos($norm, 'que') !== false) && (strpos($norm, 'incidencia') !== false || strpos($norm, 'detenid') !== false || strpos($norm, 'problema') !== false) && strpos($norm, 'reporto') === false) {
    $list = $pdo->query("SELECT DISTINCT ped.codigo, ped.etapa, ped.estado, ri.titulo, p.nombre AS area FROM reportes_incidencias ri INNER JOIN pedidos ped ON ped.id = ri.pedido_id LEFT JOIN procesos p ON p.id = ri.proceso_id WHERE ri.estado <> 'Resuelto' ORDER BY ri.fecha_reporte DESC")->fetchAll();
    if ($list) {
        $items = array_map(static function ($r) { return "{$r['codigo']} ({$r['etapa']} · {$r['estado']}): {$r['titulo']}"; }, $list);
        $opRespuesta = 'Pedidos con incidencias activas (' . count($list) . '): ' . implode('; ', $items) . '.';
    } else {
        $opRespuesta = 'No hay pedidos con incidencias activas en este momento.';
    }
} elseif (strpos($norm, 'pendiente') !== false) {
    $procsAll = $pdo->query('SELECT id, nombre FROM procesos WHERE activo = 1')->fetchAll();
    $matchedProc = null;
    foreach ($procsAll as $pr) {
        $prNorm = normalizar($pr['nombre']);
        if (strpos($norm, $prNorm) !== false || ($prNorm === 'lavanderia' && strpos($norm, 'lavado') !== false) || ($prNorm === 'acabados' && strpos($norm, 'acabado') !== false)) {
            $matchedProc = $pr;
            break;
        }
    }
    if ($matchedProc) {
        $st = $pdo->prepare("SELECT ped.codigo, ped.cliente, ped.etapa, ped.cantidad_productos FROM pedido_ruta pr INNER JOIN pedidos ped ON ped.id = pr.pedido_id WHERE pr.proceso_id = ? AND pr.estado_etapa = 'pendiente' ORDER BY ped.codigo ASC");
        $st->execute([(int)$matchedProc['id']]);
        $list = $st->fetchAll();
        if ($list) {
            $items = array_map(static function ($r) { return "{$r['codigo']} ({$r['cliente']}, actualmente en {$r['etapa']}, {$r['cantidad_productos']} u.)"; }, $list);
            $opRespuesta = "Pedidos pendientes de ingresar a {$matchedProc['nombre']} (" . count($list) . "): " . implode('; ', $items) . '.';
        } else {
            $opRespuesta = "No hay pedidos pendientes de ingresar a {$matchedProc['nombre']}.";
        }
    }
}

if ($opRespuesta !== null) {
    $ins = $pdo->prepare('INSERT INTO consultas (usuario_id,pregunta,tipo,resultado,respuesta_mostrada) VALUES (?,?,?,?,?)');
    $ins->execute([$user['id'], $pregunta, 'operativa', 'encontrado', $opRespuesta]);
    json_response([
        'ok' => true,
        'tipo' => 'operativa',
        'resultado' => 'encontrado',
        'respuesta' => $opRespuesta,
        'fuente' => ['documento' => 'Base de Datos de Producción (MySQL)', 'version' => 'Tiempo real', 'fecha' => date('Y-m-d H:i:s')],
    ]);
}

// Buscar en conocimientos
$sql = "SELECT bc.*, c.nombre AS categoria_nombre, f.nombre_documento, f.referencia, f.fecha AS fuente_fecha, f.version AS fuente_version
        FROM base_conocimientos bc
        INNER JOIN categorias c ON c.id = bc.categoria_id
        INNER JOIN fuentes f ON f.id = bc.fuente_id
        WHERE bc.estado = 1";
$rows = $pdo->query($sql)->fetchAll();

$scored = [];
foreach ($rows as $row) {
    $s = score_conocimiento($row, $norm, $tokens, $categoriaDetectada);
    $row['_score'] = $s['score'];
    $row['_coincidencias'] = $s['coincidencias'];
    $row['_razones'] = $s['razones'];
    $scored[] = $row;
}
usort($scored, function ($a, $b) { return $b['_score'] <=> $a['_score']; });
$best = $scored[0] ?? null;
$second = $scored[1] ?? null;

$umbralResponder = 40; // ajustado para consultas cortas; requiere respaldo + especificidad
$umbralAclarar = 20;
$esEspecifico = $best && $best['_coincidencias'] >= 2;
$empateAmbiguo = $best && $second && ($best['_score'] - $second['_score'] < 5) && $best['_score'] < 70;

if ($best && $best['_score'] >= $umbralResponder && $esEspecifico && !$empateAmbiguo) {
    $respuesta = $best['respuesta'];
    $ins = $pdo->prepare('INSERT INTO consultas (usuario_id,pregunta,tipo,resultado,conocimiento_id,respuesta_mostrada) VALUES (?,?,?,?,?,?)');
    $ins->execute([$user['id'], $pregunta, 'procedimiento', 'resuelto', $best['id'], $respuesta]);
    json_response([
        'ok' => true,
        'tipo' => 'procedimiento',
        'resultado' => 'resuelto',
        'respuesta' => $respuesta,
        'fuente' => [
            'documento' => $best['nombre_documento'],
            'referencia' => $best['referencia'],
            'version' => $best['version'] ?: $best['fuente_version'],
            'fecha' => $best['fecha_actualizacion'],
        ],
        'confianza' => $best['_score'],
    ]);
}

// Ambiguo: sugerir opciones
if ($best && $best['_score'] >= $umbralAclarar) {
    $opciones = [];
    foreach (array_slice($scored, 0, 3) as $c) {
        if ($c['_score'] >= $umbralAclarar) {
            $opciones[] = ['id' => $c['id'], 'pregunta' => $c['pregunta'], 'score' => $c['_score']];
        }
    }
    $ins = $pdo->prepare('INSERT INTO consultas (usuario_id,pregunta,tipo,resultado,respuesta_mostrada) VALUES (?,?,?,?,?)');
    $msg = 'No hay una coincidencia suficientemente clara. Seleccione una opción o reformule la consulta con más detalle.';
    $ins->execute([$user['id'], $pregunta, 'procedimiento', 'aclaracion', $msg]);
    json_response([
        'ok' => true,
        'tipo' => 'procedimiento',
        'resultado' => 'aclaracion',
        'respuesta' => $msg,
        'opciones' => $opciones,
        'confianza' => $best['_score'],
    ]);
}

// No encontrado: registrar y derivar
$ins = $pdo->prepare('INSERT INTO consultas (usuario_id,pregunta,tipo,resultado,respuesta_mostrada) VALUES (?,?,?,?,?)');
$msg = 'No cuento con información suficiente para responder con respaldo. Su consulta fue registrada para revisión. Por favor contacte al responsable correspondiente.';
$ins->execute([$user['id'], $pregunta, 'procedimiento', 'no_encontrado', $msg]);
$consultaId = (int)$pdo->lastInsertId();

// derivar según categoría detectada o supervisor por defecto
$area = 'Producción';
if ($categoriaDetectada === 'mantenimiento') $area = 'Mantenimiento';
elseif ($categoriaDetectada === 'calidad') $area = 'Calidad';
elseif ($categoriaDetectada === 'seguridad') $area = 'Seguridad';
elseif ($categoriaDetectada === 'pedido') $area = 'Planeamiento';
$stR = $pdo->prepare('SELECT id, area, rol FROM responsables WHERE area = ? AND activo=1 LIMIT 1');
$stR->execute([$area]);
$resp = $stR->fetch();
if (!$resp) $resp = $pdo->query("SELECT id, area, rol FROM responsables WHERE area='Producción' AND activo=1 LIMIT 1")->fetch();
if ($resp) {
    $der = $pdo->prepare('INSERT INTO derivaciones (consulta_id,responsable_id,motivo,estado) VALUES (?,?,?,?)');
    $der->execute([$consultaId, $resp['id'], 'Consulta sin coincidencia suficiente', 'Pendiente']);
}

json_response([
    'ok' => true,
    'tipo' => 'procedimiento',
    'resultado' => 'no_encontrado',
    'respuesta' => $msg,
    'derivar_a' => $resp ? ['area' => $resp['area'], 'rol' => $resp['rol']] : null,
    'confianza' => $best ? $best['_score'] : 0,
]);


