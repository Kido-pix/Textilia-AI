<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/helpers.php';

function score_conocimiento(array $row, string $consultaNorm, array $tokens, ?string $categoriaDetectada): array
{
    $score = 0;
    $razones = [];
    $preg = normalizar((string)$row['pregunta']);
    $keys = normalizar((string)$row['palabras_clave']);
    $sin = normalizar((string)($row['sinonimos'] ?? ''));
    $catNombre = normalizar((string)($row['categoria_nombre'] ?? ''));

    // Coincidencia con pregunta principal (max 40)
    $pregScore = 0;
    if ($consultaNorm !== '' && ($preg === $consultaNorm || strpos($preg, $consultaNorm) !== false || strpos($consultaNorm, $preg) !== false)) {
        $pregScore = 40;
    } else {
        $matches = 0;
        $pregTokens = tokenizar($preg);
        foreach ($pregTokens as $t) {
            if (in_array($t, $tokens, true)) $matches++;
        }
        if (count($pregTokens) > 0) {
            $pregScore = (int)round(min(1, $matches / max(1, min(count($pregTokens), count($tokens)))) * 40);
        }
        // boost por tokens de consulta encontrados en pregunta
        $hit = 0;
        foreach ($tokens as $t) { if (strpos($preg, $t) !== false) $hit++; }
        if (count($tokens) > 0) $pregScore = max($pregScore, (int)round(($hit / count($tokens)) * 40));
    }
    if ($pregScore > 0) $razones[] = "pregunta +{$pregScore}";
    $score += $pregScore;

    // Palabras clave (max 30)
    $keyScore = 0;
    $keyParts = array_filter(array_map('trim', explode(',', $keys)));
    $keyHits = 0;
    foreach ($keyParts as $k) {
        if ($k !== '' && (in_array($k, $tokens, true) || strpos($consultaNorm, $k) !== false)) $keyHits++;
    }
    foreach ($tokens as $t) { if ($t !== '' && strpos($keys, $t) !== false) $keyHits++; }
    if (count($tokens) > 0) {
        $keyScore = min(30, (int)round(($keyHits / max(1, count($tokens))) * 30));
    }
    if ($keyScore > 0) $razones[] = "claves +{$keyScore}";
    $score += $keyScore;

    // Sinonimos (max 20)
    $sinScore = 0;
    $sinParts = array_filter(array_map('trim', explode(',', $sin)));
    $sinHits = 0;
    foreach ($sinParts as $s) {
        if ($s !== '' && (in_array($s, $tokens, true) || strpos($consultaNorm, $s) !== false)) $sinHits++;
    }
    foreach ($tokens as $t) { if ($t !== '' && $sin !== '' && strpos($sin, $t) !== false) $sinHits++; }
    if ($sinHits > 0) $sinScore = min(20, 10 + $sinHits * 5);
    if ($sinScore > 0) $razones[] = "sinonimos +{$sinScore}";
    $score += $sinScore;

    // Categoria (max 10)
    $catScore = 0;
    if ($categoriaDetectada) {
        $map = [
            'mantenimiento' => ['mantenimiento'],
            'calidad' => ['calidad'],
            'seguridad' => ['seguridad'],
            'pedido' => ['procedimientos operativos'],
        ];
        $targets = $map[$categoriaDetectada] ?? [];
        foreach ($targets as $tg) {
            if ($tg !== '' && strpos($catNombre, $tg) !== false) { $catScore = 10; break; }
        }
    }
    if ($catScore > 0) $razones[] = "categoria +{$catScore}";
    $score += $catScore;

    $coincidencias = 0;
    foreach ($tokens as $t) {
        if (strpos($preg, $t) !== false || strpos($keys, $t) !== false || ($sin !== '' && strpos($sin, $t) !== false)) $coincidencias++;
    }

    return ['score' => min(100, $score), 'razones' => $razones, 'coincidencias' => $coincidencias];
}
