<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/auth.php';

header('Content-Type: application/json; charset=utf-8');
$user = require_login_api();
$pdo = db();

$soloMias = ($user['rol'] === 'operario');
$where = $soloMias ? 'WHERE c.usuario_id = ?' : '';
$params = $soloMias ? [$user['id']] : [];

$sql = "SELECT c.id, c.pregunta, c.tipo, c.resultado, c.fecha_hora, c.respuesta_mostrada, u.nombre AS usuario, u.rol
        FROM consultas c INNER JOIN usuarios u ON u.id = c.usuario_id
        $where ORDER BY c.fecha_hora DESC LIMIT 100";
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$der = $pdo->query("SELECT d.id, d.consulta_id, d.motivo, d.estado, d.fecha_hora, r.area, r.rol
    FROM derivaciones d INNER JOIN responsables r ON r.id=d.responsable_id
    ORDER BY d.fecha_hora DESC LIMIT 50")->fetchAll();

json_response(['ok'=>true,'consultas'=>$rows,'derivaciones'=>$der,'rol'=>$user['rol']]);
