<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/auth.php';

header('Content-Type: application/json; charset=utf-8');
$user = require_login_api();
$pdo = db();

$soloMios = ($user['rol'] === 'operario');
$where = $soloMios ? 'WHERE r.usuario_id = ?' : '';
$params = $soloMios ? [$user['id']] : [];

$sql = "SELECT r.id, r.titulo, r.descripcion, r.prioridad, r.estado, r.fecha_reporte,
               u.nombre AS usuario, p.nombre AS proceso, ped.codigo AS pedido_codigo, i.tipo AS tipo_incidencia,
               resp.area AS area_responsable, resp.rol AS rol_responsable
        FROM reportes_incidencias r
        INNER JOIN usuarios u ON u.id = r.usuario_id
        LEFT JOIN procesos p ON p.id = r.proceso_id
        LEFT JOIN pedidos ped ON ped.id = r.pedido_id
        LEFT JOIN incidencias i ON i.id = r.incidencia_id
        LEFT JOIN responsables resp ON resp.id = i.responsable_id
        $where
        ORDER BY r.fecha_reporte DESC, r.id DESC
        LIMIT 50";
$st = $pdo->prepare($sql);
$st->execute($params);
$items = $st->fetchAll();

json_response(['ok' => true, 'items' => $items]);
