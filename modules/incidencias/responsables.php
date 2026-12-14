<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/auth.php';

header('Content-Type: application/json; charset=utf-8');
$user = require_login_api();
$pdo = db();

$tipo = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = require_post_json();
    $tipo = clean_text((string)($input['tipo'] ?? ''));
} else {
    $tipo = clean_text((string)($_GET['tipo'] ?? ''));
}

if ($tipo === '' || $tipo === 'listar') {
    $rows = $pdo->query("SELECT i.id, i.tipo, i.descripcion, i.prioridad, r.area, r.rol, r.contacto
        FROM incidencias i INNER JOIN responsables r ON r.id = i.responsable_id
        WHERE i.estado = 'Activo' ORDER BY FIELD(i.tipo, 'Fallas en maquinaria y calibración', 'Problemas con materia prima', 'Reprocesos y cuellos de botella', 'Lesiones ergonómicas', 'Accidentes mecánicos leves', 'Condiciones ambientales', 'Presión por metas y eficiencia', 'Falta de orden y abastecimiento', 'Canales de reporte'), i.tipo")->fetchAll();
    json_response(['ok' => true, 'items' => $rows]);
}

$rows = $pdo->query("SELECT i.id, i.tipo, i.descripcion, i.palabras_clave, i.prioridad, r.area, r.rol, r.contacto
    FROM incidencias i INNER JOIN responsables r ON r.id = i.responsable_id
    WHERE i.estado='Activo'")->fetchAll();

$normalizar = static function (string $s): string {
    $s = strtr($s, ['Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U','Ñ'=>'N','Ü'=>'U','á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n','ü'=>'u']);
    return strtolower($s);
};
$q = $normalizar($tipo);
$palabras = preg_split('/\s+/', $q) ?: [];
$palabras = array_values(array_filter($palabras, static function (string $w): bool {
    return strlen($w) >= 3 && !in_array($w, ['de','la','el','en','y','o','un','una','por','con','para','al','se','del','los','las'], true);
}));

$row = null;
$mejor = 0;
foreach ($rows as $candidate) {
    $texto = $normalizar($candidate['tipo'] . ' ' . $candidate['descripcion'] . ' ' . (string)$candidate['palabras_clave']);
    $score = ($q !== '' && strpos($texto, $q) !== false) ? 100 : 0;
    foreach ($palabras as $w) {
        if (strpos($texto, $w) !== false) { $score += 10; }
    }
    if ($score > $mejor) { $mejor = $score; $row = $candidate; }
}

if ($row && $mejor > 0) {
    $respuesta = "Incidencia '{$row['tipo']}': responsable {$row['rol']} ({$row['area']}). Contacto: {$row['contacto']}.";
    $ins = $pdo->prepare('INSERT INTO consultas (usuario_id,pregunta,tipo,resultado,respuesta_mostrada) VALUES (?,?,?,?,?)');
    $ins->execute([$user['id'], $tipo, 'incidencia', 'encontrado', $respuesta]);
    json_response(['ok' => true, 'resultado' => 'encontrado', 'incidencia' => $row, 'respuesta' => $respuesta]);
}

$ins = $pdo->prepare('INSERT INTO consultas (usuario_id,pregunta,tipo,resultado,respuesta_mostrada) VALUES (?,?,?,?,?)');
$msg = 'No se encontró un responsable para ese tipo de incidencia. Se sugiere contactar al Supervisor de Línea.';
$ins->execute([$user['id'], $tipo, 'incidencia', 'no_encontrado', $msg]);
json_response(['ok' => true, 'resultado' => 'no_encontrado', 'mensaje' => $msg, 'derivar_a' => ['area'=>'Producción','rol'=>'Supervisor de Línea']]);
