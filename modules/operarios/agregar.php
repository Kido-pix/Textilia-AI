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

$in = require_post_json();
$nombre = clean_text((string)($in['nombre'] ?? ''));
$pedidoId = !empty($in['pedido_id']) ? (int)$in['pedido_id'] : null;
$codigo = strtoupper(clean_text((string)($in['codigo_operario'] ?? '')));
$dni = clean_text((string)($in['dni'] ?? ''));
$telefono = clean_text((string)($in['telefono'] ?? ''));
$puesto = clean_text((string)($in['puesto'] ?? ''));
$maquina = clean_text((string)($in['maquina_estacion'] ?? ''));
$especialidad = clean_text((string)($in['especialidad'] ?? ''));
$turno = (string)($in['turno'] ?? 'Mañana');
$unidades = max(0, (int)($in['unidades_asignadas'] ?? 0));
$realizadas = max(0, (int)($in['unidades_realizadas'] ?? 0));
$estado = (string)($in['estado'] ?? 'En labor');
$fechaIngreso = clean_text((string)($in['fecha_ingreso'] ?? ''));
$observaciones = clean_text((string)($in['observaciones'] ?? ''));

if ($nombre === '' || $puesto === '') {
    json_response(['ok' => false, 'error' => 'Ingrese el nombre y la labor/puesto del operario.'], 400);
}
if ($dni !== '' && !preg_match('/^\d{8}$/', $dni)) {
    json_response(['ok' => false, 'error' => 'El DNI debe tener exactamente 8 dígitos numéricos.'], 400);
}
if ($telefono !== '' && !preg_match('/^\d{9}$/', $telefono)) {
    json_response(['ok' => false, 'error' => 'El celular/teléfono debe tener exactamente 9 dígitos numéricos.'], 400);
}
if (!in_array($turno, ['Mañana', 'Tarde', 'Noche'], true)) {
    $turno = 'Mañana';
}
if (!in_array($estado, ['En labor', 'Pausa', 'Finalizado'], true)) {
    $estado = 'En labor';
}
if ($fechaIngreso !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaIngreso)) {
    $fechaIngreso = '';
}

$pdo = db();

if ($user['rol'] === 'supervisor') {
    $stU = $pdo->prepare('SELECT proceso_id FROM usuarios WHERE id = ? LIMIT 1');
    $stU->execute([$user['id']]);
    $procesoId = (int)($stU->fetchColumn() ?: 0);
} else {
    $procesoId = (int)($in['proceso_id'] ?? 0);
}

if ($procesoId <= 0) {
    json_response(['ok' => false, 'error' => 'Proceso inválido o no asignado.'], 400);
}

$stP = $pdo->prepare('SELECT id, nombre FROM procesos WHERE id = ? AND activo = 1 LIMIT 1');
$stP->execute([$procesoId]);
$proc = $stP->fetch();
if (!$proc) {
    json_response(['ok' => false, 'error' => 'El proceso seleccionado no existe.'], 404);
}

if ($codigo === '') {
    $maxId = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) + 101 FROM operarios_proceso')->fetchColumn();
    $codigo = 'OP-' . $maxId;
}

$chk = $pdo->prepare('SELECT id FROM operarios_proceso WHERE codigo_operario = ? LIMIT 1');
$chk->execute([$codigo]);
if ($chk->fetch()) {
    json_response(['ok' => false, 'error' => "El código {$codigo} ya existe."], 409);
}

$verif = $user['rol'] === 'supervisor' ? 1 : 0;
$fechaVerif = $verif ? date('Y-m-d H:i:s') : null;

$ins = $pdo->prepare('INSERT INTO operarios_proceso (proceso_id, pedido_id, codigo_operario, nombre, dni, telefono, puesto, maquina_estacion, especialidad, turno, unidades_asignadas, unidades_realizadas, estado, fecha_ingreso, observaciones, verificado_supervisor, fecha_verificacion) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
$ins->execute([
    $procesoId,
    $pedidoId,
    $codigo,
    $nombre,
    $dni !== '' ? $dni : null,
    $telefono !== '' ? $telefono : null,
    $puesto,
    $maquina !== '' ? $maquina : null,
    $especialidad !== '' ? $especialidad : null,
    $turno,
    $unidades,
    $realizadas,
    $estado,
    $fechaIngreso !== '' ? $fechaIngreso : date('Y-m-d'),
    $observaciones !== '' ? $observaciones : null,
    $verif,
    $fechaVerif,
]);
sincronizar_avance_proceso($pdo, $procesoId);

json_response([
    'ok' => true,
    'id' => (int)$pdo->lastInsertId(),
    'codigo_operario' => $codigo,
    'mensaje' => "Operario agregado a {$proc['nombre']}.",
]);
