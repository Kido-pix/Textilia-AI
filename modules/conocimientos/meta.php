<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/auth.php';

header('Content-Type: application/json; charset=utf-8');
require_login_api();
$pdo = db();
$cats = $pdo->query('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll();
$fuentes = $pdo->query('SELECT id, nombre_documento, version FROM fuentes ORDER BY nombre_documento')->fetchAll();
json_response(['ok'=>true,'categorias'=>$cats,'fuentes'=>$fuentes]);
