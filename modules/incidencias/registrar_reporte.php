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
$incidenciaId = (int)($in['incidencia_id'] ?? 0);
$pedidoId = !empty($in['pedido_id']) ? (int)$in['pedido_id'] : null;
$titulo = clean_text((string)($in['titulo'] ?? ''));
$descripcion = clean_text((string)($in['descripcion'] ?? ''));
$prioridad = (string)($in['prioridad'] ?? 'media');

if ($titulo === '' || mb_strlen($titulo) < 4) {
    json_response(['ok' => false, 'error' => 'Ingrese un título breve del incidente (mínimo 4 caracteres).'], 400);
}
if ($descripcion === '' || mb_strlen($descripcion) < 6) {
    json_response(['ok' => false, 'error' => 'Describa brevemente lo ocurrido (mínimo 6 caracteres).'], 400);
}
if (!in_array($prioridad, ['baja', 'media', 'alta'], true)) {
    $prioridad = 'media';
}

$pdo = db();

$procesoId = null;
if ($user['rol'] === 'operario') {
    $procesoId = !empty($user['proceso_id']) ? (int)$user['proceso_id'] : null;
    if (!$procesoId) {
        $stU = $pdo->prepare('SELECT proceso_id FROM usuarios WHERE id = ? LIMIT 1');
        $stU->execute([$user['id']]);
        $val = $stU->fetchColumn();
        $procesoId = $val ? (int)$val : null;
    }
} elseif (!empty($in['proceso_id'])) {
    $procesoId = (int)$in['proceso_id'];
}

$responsable = null;
$incIdVal = null;
if ($incidenciaId > 0) {
    $stInc = $pdo->prepare('SELECT i.id, r.area, r.rol, r.contacto FROM incidencias i INNER JOIN responsables r ON r.id = i.responsable_id WHERE i.id = ? LIMIT 1');
    $stInc->execute([$incidenciaId]);
    $rowInc = $stInc->fetch();
    if ($rowInc) {
        $incIdVal = (int)$rowInc['id'];
        $responsable = ['area' => $rowInc['area'], 'rol' => $rowInc['rol'], 'contacto' => $rowInc['contacto']];
    }
}

$st = $pdo->prepare('INSERT INTO reportes_incidencias (usuario_id, proceso_id, pedido_id, incidencia_id, titulo, descripcion, prioridad, estado, fecha_reporte) VALUES (?,?,?,?,?,?,?,?,NOW())');
$st->execute([$user['id'], $procesoId, $pedidoId, $incIdVal, $titulo, $descripcion, $prioridad, 'Reportado']);
$reporteId = (int)$pdo->lastInsertId();

// Notificar al supervisor asignado a ese proceso (o supervisores activos si no hay uno específico)
$procNombre = 'Planta';
if ($procesoId) {
    $stP = $pdo->prepare('SELECT nombre FROM procesos WHERE id = ? LIMIT 1');
    $stP->execute([$procesoId]);
    $procNombre = (string)($stP->fetchColumn() ?: 'Planta');
    $stSup = $pdo->prepare("SELECT id FROM usuarios WHERE rol='supervisor' AND activo=1 AND proceso_id = ?");
    $stSup->execute([$procesoId]);
    $sups = $stSup->fetchAll(PDO::FETCH_COLUMN);
} else {
    $sups = [];
}
if (empty($sups)) {
    $sups = $pdo->query("SELECT id FROM usuarios WHERE rol='supervisor' AND activo=1")->fetchAll(PDO::FETCH_COLUMN);
}
if (!empty($sups)) {
    $msgNotif = "Nuevo incidente en {$procNombre}: {$titulo} (Prioridad: {$prioridad})";
    $insNotif = $pdo->prepare('INSERT INTO notificaciones (usuario_destino_id, reporte_id, mensaje, leida, fecha_creacion) VALUES (?,?,?,0,NOW())');
    foreach ($sups as $supId) {
        $insNotif->execute([(int)$supId, $reporteId, mb_strimwidth($msgNotif, 0, 250, '...')]);
    }
}

json_response([
    'ok' => true,
    'id' => $reporteId,
    'responsable' => $responsable,
    'mensaje' => 'Incidente registrado correctamente.',
]);
