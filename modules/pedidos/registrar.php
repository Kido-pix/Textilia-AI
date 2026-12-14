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
$codigo = strtoupper(clean_text((string)($in['codigo'] ?? '')));
$cliente = clean_text((string)($in['cliente'] ?? ''));
$nombreProducto = clean_text((string)($in['nombre_producto'] ?? ''));
$descripcionProducto = clean_text((string)($in['descripcion_producto'] ?? ''));
$ubicacion = clean_text((string)($in['ubicacion'] ?? ''));
$cantidad = max(1, (int)($in['cantidad_productos'] ?? 0));
$fechaInicio = clean_text((string)($in['fecha_inicio'] ?? ''));
$fechaEntrega = clean_text((string)($in['fecha_entrega'] ?? ''));
$rutaIds = is_array($in['ruta_procesos'] ?? null) ? array_values(array_unique(array_map('intval', $in['ruta_procesos']))) : [];
$rutaIds = array_values(array_filter($rutaIds, static function ($v) { return $v > 0; }));

if ($cliente === '' || $nombreProducto === '' || $ubicacion === '') {
    json_response(['ok' => false, 'error' => 'Complete cliente, nombre del producto y ubicación.'], 400);
}
if (empty($rutaIds)) {
    json_response(['ok' => false, 'error' => 'Seleccione al menos una etapa en la ruta de producción.'], 400);
}
if ($fechaInicio !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio)) $fechaInicio = '';
if ($fechaEntrega !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaEntrega)) $fechaEntrega = '';

$pdo = db();
if ($codigo === '') {
    $next = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM pedidos')->fetchColumn();
    $codigo = sprintf('PED-%03d', $next);
} elseif (!preg_match('/^PED-\d{1,6}$/', $codigo)) {
    json_response(['ok' => false, 'error' => 'El código debe tener formato PED-001.'], 400);
}

$chk = $pdo->prepare('SELECT id FROM pedidos WHERE codigo = ? LIMIT 1');
$chk->execute([$codigo]);
if ($chk->fetch()) {
    json_response(['ok' => false, 'error' => "El código {$codigo} ya está registrado."], 409);
}

$placeholders = implode(',', array_fill(0, count($rutaIds), '?'));
$stProcs = $pdo->prepare("SELECT id, nombre FROM procesos WHERE id IN ({$placeholders}) ORDER BY orden ASC");
$stProcs->execute($rutaIds);
$procsRuta = $stProcs->fetchAll();
if (empty($procsRuta)) {
    json_response(['ok' => false, 'error' => 'Ruta de procesos inválida.'], 400);
}

$etapaInicial = $procsRuta[0]['nombre'];

$pdo->beginTransaction();
try {
    $ins = $pdo->prepare('INSERT INTO pedidos (codigo, cliente, nombre_producto, descripcion_producto, etapa, ubicacion, cantidad_productos, avance, estado, fecha_inicio, fecha_entrega, verificado_supervisor, fecha_actualizacion) VALUES (?,?,?,?,?,?,?,?,?,?,?,0,NOW())');
    $ins->execute([
        $codigo,
        $cliente,
        $nombreProducto,
        $descripcionProducto !== '' ? $descripcionProducto : null,
        $etapaInicial,
        $ubicacion,
        $cantidad,
        0,
        'En proceso',
        $fechaInicio !== '' ? $fechaInicio : date('Y-m-d'),
        $fechaEntrega !== '' ? $fechaEntrega : null,
    ]);
    $pedidoId = (int)$pdo->lastInsertId();

    $insRuta = $pdo->prepare('INSERT INTO pedido_ruta (pedido_id, proceso_id, orden_ruta, estado_etapa, cantidad_programada, cantidad_procesada, area_responsable, fecha_inicio_etapa) VALUES (?,?,?,?,?,?,?,?)');
    foreach ($procsRuta as $idx => $pr) {
        $esPrimera = ($idx === 0);
        $insRuta->execute([
            $pedidoId,
            (int)$pr['id'],
            $idx + 1,
            $esPrimera ? 'en_proceso' : 'pendiente',
            $cantidad,
            0,
            $pr['nombre'],
            $esPrimera ? date('Y-m-d H:i:s') : null,
        ]);
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_response(['ok' => false, 'error' => 'No se pudo registrar el pedido.'], 500);
}

json_response([
    'ok' => true,
    'id' => $pedidoId,
    'codigo' => $codigo,
    'mensaje' => "Pedido {$codigo} ({$nombreProducto} · {$cliente}) registrado con " . count($procsRuta) . " etapas.",
]);
