<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/auth.php';

header('Content-Type: application/json; charset=utf-8');
$user = require_role_api(['supervisor', 'planeamiento']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Método no permitido.'], 405);
}

$input = require_post_json();
$tipo = (string)($input['tipo'] ?? '');
$id = (int)($input['id'] ?? 0);

if (!in_array($tipo, ['pedido', 'operario'], true) || $id <= 0) {
    json_response(['ok' => false, 'error' => 'Datos de verificación inválidos.'], 400);
}

$pdo = db();
$table = $tipo === 'pedido' ? 'pedidos' : 'operarios_proceso';
$dateCol = $tipo === 'pedido' ? 'ultima_verificacion' : 'fecha_verificacion';

$st = $pdo->prepare("SELECT * FROM {$table} WHERE id = ? LIMIT 1");
$st->execute([$id]);
$row = $st->fetch();
if (!$row) {
    json_response(['ok' => false, 'error' => 'Registro no encontrado.'], 404);
}

if ($user['rol'] === 'supervisor') {
    $stSup = $pdo->prepare('SELECT u.proceso_id, p.nombre AS proceso_nombre FROM usuarios u LEFT JOIN procesos p ON p.id = u.proceso_id WHERE u.id = ? LIMIT 1');
    $stSup->execute([$user['id']]);
    $sup = $stSup->fetch();
    if ($tipo === 'operario' && (int)$row['proceso_id'] !== (int)($sup['proceso_id'] ?? 0)) {
        json_response(['ok' => false, 'error' => 'No autorizado fuera de tu proceso asignado.'], 403);
    }
    if ($tipo === 'pedido' && $row['etapa'] !== ($sup['proceso_nombre'] ?? '')) {
        json_response(['ok' => false, 'error' => 'Este pedido no está pasando por tu proceso asignado.'], 403);
    }
}

$nuevo = ((int)$row['verificado_supervisor']) === 1 ? 0 : 1;
$now = date('Y-m-d H:i:s');
$upd = $pdo->prepare("UPDATE {$table} SET verificado_supervisor = ?, {$dateCol} = ? WHERE id = ?");
$upd->execute([$nuevo, $nuevo ? $now : null, $id]);

json_response([
    'ok' => true,
    'tipo' => $tipo,
    'id' => $id,
    'verificado' => $nuevo,
    'fecha' => $nuevo ? $now : null,
]);
