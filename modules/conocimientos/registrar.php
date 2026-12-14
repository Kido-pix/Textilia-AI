<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/auth.php';

header('Content-Type: application/json; charset=utf-8');
require_role_api(['supervisor']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['ok'=>false,'error'=>'Método no permitido.'],405);
$in = require_post_json();

$pregunta = clean_text((string)($in['pregunta'] ?? ''));
$respuesta = clean_text((string)($in['respuesta'] ?? ''));
$palabras = clean_text((string)($in['palabras_clave'] ?? ''));
$sinonimos = clean_text((string)($in['sinonimos'] ?? ''));
$categoria_id = (int)($in['categoria_id'] ?? 0);
$fuente_id = (int)($in['fuente_id'] ?? 0);
$version = clean_text((string)($in['version'] ?? 'v1.0'));

if ($pregunta==='' || $respuesta==='' || $palabras==='' || $categoria_id<=0 || $fuente_id<=0) {
    json_response(['ok'=>false,'error'=>'Complete los campos obligatorios (pregunta, respuesta, palabras clave, categoría, fuente).'],400);
}
$pdo = db();
$st = $pdo->prepare('INSERT INTO base_conocimientos (categoria_id,pregunta,respuesta,palabras_clave,sinonimos,fuente_id,version,fecha_actualizacion,estado) VALUES (?,?,?,?,?,?,?,NOW(),1)');
$st->execute([$categoria_id,$pregunta,$respuesta,$palabras,$sinonimos,$fuente_id,$version]);
json_response(['ok'=>true,'id'=>(int)$pdo->lastInsertId()]);
