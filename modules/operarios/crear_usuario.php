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
$nombre = clean_text((string)($in['nombre'] ?? ''));
$usuario = strtolower(clean_text((string)($in['usuario'] ?? '')));
$password = (string)($in['password'] ?? '');
$rol = (string)($in['rol'] ?? 'operario');
$procesoId = (int)($in['proceso_id'] ?? 0);

if ($nombre === '' || $usuario === '' || mb_strlen($password) < 6) {
    json_response(['ok' => false, 'error' => 'Complete nombre, usuario y contraseña (mínimo 6 caracteres).'], 400);
}
if (!in_array($rol, ['operario', 'supervisor'], true)) {
    json_response(['ok' => false, 'error' => 'Rol inválido.'], 400);
}
if ($procesoId <= 0) {
    json_response(['ok' => false, 'error' => 'Seleccione el proceso asignado.'], 400);
}

$pdo = db();
$chk = $pdo->prepare('SELECT id FROM usuarios WHERE usuario = ? LIMIT 1');
$chk->execute([$usuario]);
if ($chk->fetch()) {
    json_response(['ok' => false, 'error' => "El usuario '{$usuario}' ya existe."], 409);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$ins = $pdo->prepare('INSERT INTO usuarios (nombre, usuario, password_hash, rol, proceso_id, activo) VALUES (?,?,?,?,?,1)');
$ins->execute([$nombre, $usuario, $hash, $rol, $procesoId]);

json_response([
    'ok' => true,
    'id' => (int)$pdo->lastInsertId(),
    'mensaje' => ucfirst($rol) . " '{$nombre}' creado correctamente.",
]);
