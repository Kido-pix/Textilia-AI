<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/auth.php';

header('Content-Type: application/json; charset=utf-8');
$user = require_role_api(['planeamiento']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Método no permitido.'], 405);
}

$in = require_post_json();
$accion = (string)($in['accion'] ?? '');
$pdo = db();

if ($accion === 'editar_meta') {
    $id = (int)($in['id'] ?? 0);
    $meta = (int)($in['meta_prendas'] ?? 0);
    if ($id <= 0 || $meta <= 0) {
        json_response(['ok' => false, 'error' => 'Ingrese una meta válida mayor a 0.'], 400);
    }
    $st = $pdo->prepare('UPDATE turnos_produccion SET meta_prendas = ?, avance_pct = LEAST(100, ROUND((prendas_realizadas / ?) * 100)), actualizado_por = ?, fecha_actualizacion = NOW() WHERE id = ?');
    $st->execute([$meta, $meta, $user['id'], $id]);
    $stDia = $pdo->prepare('UPDATE resumen_turno_dia SET meta_prendas = ?, avance_pct = LEAST(100, ROUND((prendas_realizadas / ?) * 100)) WHERE fecha = CURDATE() AND turno_id = ?');
    $stDia->execute([$meta, $meta, $id]);
    json_response(['ok' => true, 'mensaje' => 'Meta del turno actualizada correctamente.']);
}

if ($accion === 'cambiar_turno') {
    $nombre = (string)($in['nombre'] ?? '');
    $reiniciar = !isset($in['reiniciar']) || (bool)$in['reiniciar'];
    if (!in_array($nombre, ['Mañana', 'Tarde', 'Noche'], true)) {
        json_response(['ok' => false, 'error' => 'Turno inválido.'], 400);
    }

    $pdo->beginTransaction();
    try {
        $pdo->exec('UPDATE turnos_produccion SET activo = 0');
        if ($reiniciar) {
            $st = $pdo->prepare('UPDATE turnos_produccion SET activo = 1, prendas_realizadas = 0, avance_pct = 0, ultimo_reinicio = NOW(), actualizado_por = ?, fecha_actualizacion = NOW() WHERE nombre = ?');
            $st->execute([$user['id'], $nombre]);

            $stId = $pdo->prepare('SELECT id FROM turnos_produccion WHERE nombre = ? LIMIT 1');
            $stId->execute([$nombre]);
            $tid = (int)$stId->fetchColumn();
            if ($tid > 0) {
                $pdo->prepare('UPDATE avance_turno_proceso SET avance_pct = 0 WHERE fecha = CURDATE() AND turno_id = ?')->execute([$tid]);
                $pdo->prepare('UPDATE resumen_turno_dia SET prendas_realizadas = 0, avance_pct = 0 WHERE fecha = CURDATE() AND turno_id = ?')->execute([$tid]);
            }

            $pdo->exec('UPDATE operarios_proceso SET unidades_realizadas = 0');
            $pdo->exec("UPDATE pedidos SET avance = 0, estado = 'En proceso', fecha_actualizacion = NOW() WHERE etapa IN (SELECT nombre FROM procesos WHERE activo = 1)");
        } else {
            $st = $pdo->prepare('UPDATE turnos_produccion SET activo = 1, actualizado_por = ?, fecha_actualizacion = NOW() WHERE nombre = ?');
            $st->execute([$user['id'], $nombre]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_response(['ok' => false, 'error' => 'No se pudo cambiar de turno.'], 500);
    }

    json_response([
        'ok' => true,
        'mensaje' => $reiniciar
            ? "Cambio a turno {$nombre} ejecutado. El avance de productos se reinició a 0%."
            : "Turno activo cambiado a {$nombre}.",
    ]);
}

json_response(['ok' => false, 'error' => 'Acción no reconocida.'], 400);
