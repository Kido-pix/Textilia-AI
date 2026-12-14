<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/auth.php';

header('Content-Type: application/json; charset=utf-8');
$user = require_login_api();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Método no permitido.'], 405);
}

$in = require_post_json();
$id = (int)($in['id'] ?? 0);
$realizadas = max(0, (int)($in['unidades_realizadas'] ?? 0));
$pedidoId = !empty($in['pedido_id']) ? (int)$in['pedido_id'] : null;

if ($id <= 0) {
    json_response(['ok' => false, 'error' => 'Operario inválido.'], 400);
}

$pdo = db();
$st = $pdo->prepare('SELECT id, proceso_id, nombre, unidades_asignadas FROM operarios_proceso WHERE id = ? LIMIT 1');
$st->execute([$id]);
$op = $st->fetch();
if (!$op) {
    json_response(['ok' => false, 'error' => 'Operario no encontrado.'], 404);
}

if ($user['rol'] === 'operario') {
    $stU = $pdo->prepare('SELECT proceso_id FROM usuarios WHERE id = ? LIMIT 1');
    $stU->execute([$user['id']]);
    $miPid = (int)($stU->fetchColumn() ?: 0);
    if ((int)$op['proceso_id'] !== $miPid) {
        json_response(['ok' => false, 'error' => 'No autorizado fuera de tu proceso.'], 403);
    }
} elseif (!in_array($user['rol'], ['supervisor', 'planeamiento'], true)) {
    json_response(['ok' => false, 'error' => 'No autorizado.'], 403);
}

if ($pedidoId !== null) {
    $upd = $pdo->prepare('UPDATE operarios_proceso SET unidades_realizadas = ?, pedido_id = ? WHERE id = ?');
    $upd->execute([$realizadas, $pedidoId, $id]);
} else {
    $upd = $pdo->prepare('UPDATE operarios_proceso SET unidades_realizadas = ? WHERE id = ?');
    $upd->execute([$realizadas, $id]);
}
sincronizar_avance_proceso($pdo, (int)$op['proceso_id']);

$asignadas = (int)$op['unidades_asignadas'];
$extras = max(0, $realizadas - $asignadas);
$estadoMeta = 'En progreso';
if ($asignadas > 0 && $realizadas === $asignadas) {
    $estadoMeta = 'Meta cumplida';
} elseif ($realizadas > $asignadas) {
    $estadoMeta = 'Con extras';
}

json_response([
    'ok' => true,
    'unidades_realizadas' => $realizadas,
    'unidades_asignadas' => $asignadas,
    'extras' => $extras,
    'estado_meta' => $estadoMeta,
]);
