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
$accion = (string)($in['accion'] ?? '');
$id = (int)($in['id'] ?? 0);
if ($id <= 0) {
    json_response(['ok' => false, 'error' => 'ID inválido.'], 400);
}

$pdo = db();
$supProcesoId = 0;
$supProcesoNombre = '';
if ($user['rol'] === 'supervisor') {
    $stSup = $pdo->prepare('SELECT u.proceso_id, p.nombre FROM usuarios u LEFT JOIN procesos p ON p.id = u.proceso_id WHERE u.id = ? LIMIT 1');
    $stSup->execute([$user['id']]);
    $supInfo = $stSup->fetch();
    $supProcesoId = (int)($supInfo['proceso_id'] ?? 0);
    $supProcesoNombre = (string)($supInfo['nombre'] ?? '');
}

if ($accion === 'proceso') {
    if ($user['rol'] === 'supervisor' && $id !== $supProcesoId) {
        json_response(['ok' => false, 'error' => 'No autorizado para editar otro proceso.'], 403);
    }
    $modalidades = clean_text((string)($in['modalidades'] ?? ''));
    $descripcion = clean_text((string)($in['descripcion'] ?? ''));
    if ($descripcion === '') {
        json_response(['ok' => false, 'error' => 'La descripción del proceso es obligatoria.'], 400);
    }
    $st = $pdo->prepare('UPDATE procesos SET modalidades = ?, descripcion = ? WHERE id = ?');
    $st->execute([$modalidades !== '' ? $modalidades : null, $descripcion, $id]);
    json_response(['ok' => true, 'mensaje' => 'Proceso actualizado.']);
}

if ($accion === 'pedido') {
    if ($user['rol'] === 'supervisor') {
        $stChk = $pdo->prepare('SELECT etapa FROM pedidos WHERE id = ? LIMIT 1');
        $stChk->execute([$id]);
        if ((string)$stChk->fetchColumn() !== $supProcesoNombre) {
            json_response(['ok' => false, 'error' => 'Este pedido no se encuentra en tu proceso.'], 403);
        }
    }
    $ubicacion = clean_text((string)($in['ubicacion'] ?? ''));
    $cantidad = max(0, (int)($in['cantidad_productos'] ?? 0));
    $avance = max(0, min(100, (int)($in['avance'] ?? 0)));
    $estado = clean_text((string)($in['estado'] ?? 'En proceso'));
    if (!in_array($estado, ['En proceso', 'Completado', 'Pausado'], true)) {
        $estado = 'En proceso';
    }
    if ($ubicacion === '') {
        json_response(['ok' => false, 'error' => 'La ubicación es obligatoria.'], 400);
    }
    $st = $pdo->prepare('UPDATE pedidos SET ubicacion = ?, cantidad_productos = ?, avance = ?, estado = ?, fecha_actualizacion = NOW() WHERE id = ?');
    $st->execute([$ubicacion, $cantidad, $avance, $estado, $id]);

    $stEt = $pdo->prepare('SELECT p.id FROM pedidos ped INNER JOIN procesos p ON p.nombre = ped.etapa WHERE ped.id = ? LIMIT 1');
    $stEt->execute([$id]);
    $pidEt = (int)$stEt->fetchColumn();
    $stT = $pdo->query('SELECT id FROM turnos_produccion WHERE activo = 1 LIMIT 1');
    $tidAct = (int)$stT->fetchColumn();
    if ($pidEt > 0 && $tidAct > 0) {
        $pdo->prepare('INSERT INTO avance_turno_proceso (fecha, turno_id, proceso_id, avance_pct) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE avance_pct = VALUES(avance_pct)')
            ->execute([date('Y-m-d'), $tidAct, $pidEt, $avance]);
    }
    json_response(['ok' => true, 'mensaje' => 'Pedido actualizado.']);
}

if ($accion === 'operario') {
    $user = require_role_api(['supervisor', 'planeamiento']);
    $pedidoId = array_key_exists('pedido_id', $in) ? (!empty($in['pedido_id']) ? (int)$in['pedido_id'] : null) : null;
    $nombre = clean_text((string)($in['nombre'] ?? ''));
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

    if ($puesto === '') {
        json_response(['ok' => false, 'error' => 'La labor/puesto es obligatoria.'], 400);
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

    $stCur = $pdo->prepare('SELECT * FROM operarios_proceso WHERE id = ? LIMIT 1');
    $stCur->execute([$id]);
    $cur = $stCur->fetch();
    if (!$cur) {
        json_response(['ok' => false, 'error' => 'Operario no encontrado.'], 404);
    }
    if ($user['rol'] === 'supervisor' && (int)$cur['proceso_id'] !== $supProcesoId) {
        json_response(['ok' => false, 'error' => 'No autorizado para editar operarios de otro proceso.'], 403);
    }

    $nombreFinal = $nombre !== '' ? $nombre : $cur['nombre'];
    $codigoFinal = $codigo !== '' ? $codigo : $cur['codigo_operario'];
    if ($codigoFinal !== $cur['codigo_operario']) {
        $chk = $pdo->prepare('SELECT id FROM operarios_proceso WHERE codigo_operario = ? AND id <> ? LIMIT 1');
        $chk->execute([$codigoFinal, $id]);
        if ($chk->fetch()) {
            json_response(['ok' => false, 'error' => "El código {$codigoFinal} ya está en uso."], 409);
        }
    }

    $procesoFinal = (int)$cur['proceso_id'];
    if ($user['rol'] === 'planeamiento' && !empty($in['proceso_id'])) {
        $procesoFinal = (int)$in['proceso_id'];
    }

    $st = $pdo->prepare('UPDATE operarios_proceso SET proceso_id = ?, pedido_id = ?, codigo_operario = ?, nombre = ?, dni = ?, telefono = ?, puesto = ?, maquina_estacion = ?, especialidad = ?, turno = ?, unidades_asignadas = ?, unidades_realizadas = ?, estado = ?, fecha_ingreso = ?, observaciones = ? WHERE id = ?');
    $st->execute([
        $procesoFinal,
        array_key_exists('pedido_id', $in) ? $pedidoId : $cur['pedido_id'],
        $codigoFinal,
        $nombreFinal,
        $dni !== '' ? $dni : null,
        $telefono !== '' ? $telefono : null,
        $puesto,
        $maquina !== '' ? $maquina : null,
        $especialidad !== '' ? $especialidad : null,
        $turno,
        $unidades,
        $realizadas,
        $estado,
        $fechaIngreso !== '' ? $fechaIngreso : null,
        $observaciones !== '' ? $observaciones : null,
        $id,
    ]);
    sincronizar_avance_proceso($pdo, $procesoFinal);
    if ((int)$cur['proceso_id'] !== $procesoFinal) {
        sincronizar_avance_proceso($pdo, (int)$cur['proceso_id']);
    }
    json_response(['ok' => true, 'mensaje' => 'Operario actualizado correctamente.']);
}

json_response(['ok' => false, 'error' => 'Acción no reconocida.'], 400);
