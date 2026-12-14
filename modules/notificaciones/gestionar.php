<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/auth.php';

header('Content-Type: application/json; charset=utf-8');
$user = require_role_api(['supervisor']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Método no permitido.'], 405);
}

$in = require_post_json();
$accion = (string)($in['accion'] ?? '');
$pdo = db();

if ($accion === 'leer_todas') {
    $st = $pdo->prepare('UPDATE notificaciones SET leida = 1 WHERE usuario_destino_id = ?');
    $st->execute([$user['id']]);
    json_response(['ok' => true]);
}

if ($accion === 'leer') {
    $id = (int)($in['id'] ?? 0);
    if ($id <= 0) json_response(['ok' => false, 'error' => 'ID inválido.'], 400);
    $st = $pdo->prepare('UPDATE notificaciones SET leida = 1 WHERE id = ? AND usuario_destino_id = ?');
    $st->execute([$id, $user['id']]);
    json_response(['ok' => true]);
}

if ($accion === 'estado_reporte') {
    $notifId = (int)($in['notif_id'] ?? 0);
    $reporteId = (int)($in['reporte_id'] ?? 0);
    $estado = (string)($in['estado'] ?? '');
    if ($reporteId <= 0 || !in_array($estado, ['Reportado', 'En atención', 'Resuelto'], true)) {
        json_response(['ok' => false, 'error' => 'Datos inválidos.'], 400);
    }
    $upd = $pdo->prepare('UPDATE reportes_incidencias SET estado = ? WHERE id = ?');
    $upd->execute([$estado, $reporteId]);
    if ($notifId > 0) {
        $st = $pdo->prepare('UPDATE notificaciones SET leida = 1 WHERE id = ? AND usuario_destino_id = ?');
        $st->execute([$notifId, $user['id']]);
    }
    json_response(['ok' => true]);
}

json_response(['ok' => false, 'error' => 'Acción no reconocida.'], 400);
