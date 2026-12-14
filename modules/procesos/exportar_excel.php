<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/auth.php';

$user = require_role(['supervisor', 'planeamiento']);
$pdo = db();

$proc = null;
if ($user['rol'] === 'supervisor') {
    $stU = $pdo->prepare('SELECT proceso_id FROM usuarios WHERE id = ? LIMIT 1');
    $stU->execute([$user['id']]);
    $pid = (int)($stU->fetchColumn() ?: ($user['proceso_id'] ?? 0));
    $stP = $pdo->prepare('SELECT * FROM procesos WHERE id = ? LIMIT 1');
    $stP->execute([$pid]);
    $proc = $stP->fetch();
} else {
    $codigo = clean_text((string)($_GET['codigo'] ?? ''));
    if ($codigo !== '') {
        $stP = $pdo->prepare('SELECT * FROM procesos WHERE codigo = ? LIMIT 1');
        $stP->execute([$codigo]);
        $proc = $stP->fetch();
    }
    if (!$proc) {
        $proc = $pdo->query('SELECT * FROM procesos WHERE activo=1 ORDER BY orden ASC LIMIT 1')->fetch();
    }
}

if (!$proc) {
    http_response_code(404);
    exit('Proceso no encontrado.');
}

$stPed = $pdo->prepare('SELECT * FROM pedidos WHERE etapa = ? ORDER BY codigo ASC');
$stPed->execute([$proc['nombre']]);
$pedidos = $stPed->fetchAll();

$stOp = $pdo->prepare('SELECT op.*, ped.codigo AS pedido_codigo FROM operarios_proceso op LEFT JOIN pedidos ped ON ped.id = op.pedido_id WHERE op.proceso_id = ? ORDER BY op.codigo_operario ASC');
$stOp->execute([$proc['id']]);
$operarios = $stOp->fetchAll();

$turnoAct = $pdo->query('SELECT nombre, meta_prendas FROM turnos_produccion WHERE activo=1 LIMIT 1')->fetch();

$filename = 'reporte_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $proc['codigo']) . '_' . date('Ymd_Hi') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'wb');
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, ['TEXTILIA AI - REPORTE DE PROCESO'], ';');
fputcsv($out, ['Proceso', $proc['nombre'] . ' (' . $proc['codigo'] . ')', 'Generado por', $user['nombre'] . ' (' . $user['rol'] . ')'], ';');
fputcsv($out, ['Fecha', date('d/m/Y H:i'), 'Turno', $turnoAct ? $turnoAct['nombre'] : 'N/D'], ';');
fputcsv($out, [], ';');

fputcsv($out, ['PEDIDOS EN PROCESO'], ';');
fputcsv($out, ['Codigo', 'Cliente', 'Producto', 'Ubicacion', 'Cantidad', 'Avance %', 'Estado', 'Verificado'], ';');
foreach ($pedidos as $p) {
    fputcsv($out, [
        $p['codigo'],
        $p['cliente'] ?? '',
        $p['nombre_producto'] ?? '',
        $p['ubicacion'],
        (int)$p['cantidad_productos'],
        (int)$p['avance'] . '%',
        $p['estado'],
        ((int)$p['verificado_supervisor'] === 1) ? 'Si' : 'Pendiente',
    ], ';');
}

fputcsv($out, [], ';');
fputcsv($out, ['OPERARIOS Y AVANCE POR PEDIDO'], ';');
fputcsv($out, ['Codigo', 'Nombre', 'DNI', 'Labor', 'Maquina/Estacion', 'Pedido', 'Turno', 'Asignadas', 'Realizadas', 'Cumplimiento', 'Estado', 'Verificado'], ';');
foreach ($operarios as $op) {
    $cump = cumplimiento_operario((int)$op['unidades_realizadas'], (int)$op['unidades_asignadas']);
    fputcsv($out, [
        $op['codigo_operario'],
        $op['nombre'],
        $op['dni'] ?? '',
        $op['puesto'],
        $op['maquina_estacion'] ?? '',
        $op['pedido_codigo'] ?? 'Sin asignar',
        $op['turno'],
        (int)$op['unidades_asignadas'],
        (int)$op['unidades_realizadas'],
        $cump['label'],
        $op['estado'],
        ((int)$op['verificado_supervisor'] === 1) ? 'Si' : 'Pendiente',
    ], ';');
}

fclose($out);
exit;
