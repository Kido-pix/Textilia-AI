<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/auth.php';

header('Content-Type: application/json; charset=utf-8');
require_role_api(['planeamiento']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Método no permitido.'], 405);
}

$in = require_post_json();
$usuarioId = (int)($in['usuario_id'] ?? 0);
$procesoId = (int)($in['proceso_id'] ?? 0);

if ($usuarioId <= 0 || $procesoId <= 0) {
    json_response(['ok' => false, 'error' => 'Seleccione supervisor y proceso válidos.'], 400);
}

$pdo = db();
$stU = $pdo->prepare("SELECT id FROM usuarios WHERE id = ? AND rol = 'supervisor' AND activo = 1 LIMIT 1");
$stU->execute([$usuarioId]);
if (!$stU->fetch()) {
    json_response(['ok' => false, 'error' => 'Supervisor no encontrado.'], 404);
}

$stP = $pdo->prepare('SELECT id, nombre FROM procesos WHERE id = ? AND activo = 1 LIMIT 1');
$stP->execute([$procesoId]);
$proc = $stP->fetch();
if (!$proc) {
    json_response(['ok' => false, 'error' => 'Proceso no encontrado.'], 404);
}

$upd = $pdo->prepare('UPDATE usuarios SET proceso_id = ? WHERE id = ?');
$upd->execute([$procesoId, $usuarioId]);

json_response([
    'ok' => true,
    'mensaje' => "Supervisor asignado a {$proc['nombre']}.",
    'proceso_nombre' => $proc['nombre'],
]);
