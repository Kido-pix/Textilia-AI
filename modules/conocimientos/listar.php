<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/auth.php';

header('Content-Type: application/json; charset=utf-8');
require_login_api();
$pdo = db();
$rows = $pdo->query("SELECT bc.id, bc.pregunta, bc.respuesta, bc.palabras_clave, bc.sinonimos, bc.version, bc.fecha_actualizacion, bc.estado,
    c.nombre AS categoria, f.nombre_documento AS fuente, f.referencia
    FROM base_conocimientos bc
    INNER JOIN categorias c ON c.id = bc.categoria_id
    INNER JOIN fuentes f ON f.id = bc.fuente_id
    ORDER BY bc.id DESC")->fetchAll();
json_response(['ok' => true, 'items' => $rows]);
