<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/helpers.php';

function detectar_categoria(string $textoNormalizado): ?string
{
    $map = [
        'mantenimiento' => ['maquina','falla','averia','reparar','mantenimiento','parada','detiene'],
        'calidad' => ['calidad','defecto','prenda','lote','inspeccion','no conforme'],
        'seguridad' => ['accidente','seguridad','lesion','caida','herido','emergencia','riesgo'],
        'pedido' => ['pedido','orden','avance','ubicacion','etapa','codigo'],
    ];
    foreach ($map as $cat => $words) {
        foreach ($words as $w) {
            if (strpos($textoNormalizado, $w) !== false) return $cat;
        }
    }
    return null;
}

function extraer_codigo_pedido(string $texto): ?string
{
    if (preg_match('/\b(PED[-\s]?\d{1,6})\b/i', $texto, $m)) {
        $code = strtoupper(str_replace(' ', '-', $m[1]));
        if (strpos($code, 'PED-') !== 0) {
            $code = 'PED-' . preg_replace('/\D/', '', $code);
        }
        return $code;
    }
    return null;
}
