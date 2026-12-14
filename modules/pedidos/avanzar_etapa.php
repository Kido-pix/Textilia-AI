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
$pedidoId = (int)($in['pedido_id'] ?? 0);
if ($pedidoId <= 0) {
    json_response(['ok' => false, 'error' => 'Pedido inválido.'], 400);
}

$pdo = db();
$stPed = $pdo->prepare('SELECT * FROM pedidos WHERE id = ? LIMIT 1');
$stPed->execute([$pedidoId]);
$pedido = $stPed->fetch();
if (!$pedido) {
    json_response(['ok' => false, 'error' => 'Pedido no encontrado.'], 404);
}

if ($user['rol'] === 'supervisor') {
    $stU = $pdo->prepare('SELECT p.nombre FROM usuarios u INNER JOIN procesos p ON p.id = u.proceso_id WHERE u.id = ? LIMIT 1');
    $stU->execute([$user['id']]);
    $miEtapa = (string)($stU->fetchColumn() ?: '');
    if ($miEtapa !== $pedido['etapa']) {
        json_response(['ok' => false, 'error' => 'Este pedido no se encuentra actualmente en tu proceso.'], 403);
    }
}

$stRuta = $pdo->prepare("SELECT pr.*, p.nombre AS proceso_nombre
    FROM pedido_ruta pr
    INNER JOIN procesos p ON p.id = pr.proceso_id
    WHERE pr.pedido_id = ?
    ORDER BY pr.orden_ruta ASC");
$stRuta->execute([$pedidoId]);
$ruta = $stRuta->fetchAll();

$pdo->beginTransaction();
try {
    $siguiente = null;
    $encontradaActual = false;

    foreach ($ruta as $et) {
        if ($et['proceso_nombre'] === $pedido['etapa']) {
            $encontradaActual = true;
            $pdo->prepare("UPDATE pedido_ruta SET estado_etapa = 'terminado', cantidad_procesada = cantidad_programada, fecha_fin_etapa = COALESCE(fecha_fin_etapa, NOW()) WHERE id = ?")
                ->execute([(int)$et['id']]);
            continue;
        }
        if ($encontradaActual && $et['estado_etapa'] !== 'terminado') {
            $siguiente = $et;
            break;
        }
    }

    // Si no tenía ruta registrada o no encontró coincidencia, buscar siguiente proceso general
    if (!$siguiente && empty($ruta)) {
        $stNext = $pdo->prepare('SELECT id, nombre FROM procesos WHERE orden > (SELECT COALESCE(orden, 0) FROM procesos WHERE nombre = ? LIMIT 1) AND activo = 1 ORDER BY orden ASC LIMIT 1');
        $stNext->execute([$pedido['etapa']]);
        $np = $stNext->fetch();
        if ($np) {
            $siguiente = ['id' => null, 'proceso_nombre' => $np['nombre']];
        }
    }

    if ($siguiente) {
        if (!empty($siguiente['id'])) {
            $pdo->prepare("UPDATE pedido_ruta SET estado_etapa = 'en_proceso', fecha_inicio_etapa = COALESCE(fecha_inicio_etapa, NOW()) WHERE id = ?")
                ->execute([(int)$siguiente['id']]);
        }
        $pdo->prepare("UPDATE pedidos SET etapa = ?, avance = 0, estado = 'En proceso', verificado_supervisor = 0, ultima_verificacion = NULL, fecha_actualizacion = NOW() WHERE id = ?")
            ->execute([$siguiente['proceso_nombre'], $pedidoId]);

        $msg = "Pedido {$pedido['codigo']} finalizó {$pedido['etapa']} y pasó a {$siguiente['proceso_nombre']}.";
    } else {
        $pdo->prepare("UPDATE pedidos SET avance = 100, estado = 'Completado', fecha_actualizacion = NOW() WHERE id = ?")
            ->execute([$pedidoId]);
        $msg = "Pedido {$pedido['codigo']} completó su ruta de producción.";
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_response(['ok' => false, 'error' => 'No se pudo avanzar el pedido.'], 500);
}

json_response(['ok' => true, 'mensaje' => $msg]);
