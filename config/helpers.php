<?php
declare(strict_types=1);
date_default_timezone_set('America/Lima');

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function require_post_json(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    if (!is_array($data)) {
        $data = $_POST;
    }
    return is_array($data) ? $data : [];
}

function clean_text(string $text): string
{
    $text = trim($text);
    $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
    return $text;
}

function normalizar(string $texto): string
{
    $texto = mb_strtolower(trim($texto), 'UTF-8');
    $replace = [
        'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n'
    ];
    $texto = strtr($texto, $replace);
    $texto = preg_replace('/[^a-z0-9\s]/u', ' ', $texto) ?? $texto;
    $texto = preg_replace('/\s+/u', ' ', $texto) ?? $texto;
    return trim($texto);
}

function tokenizar(string $texto): array
{
    $norm = normalizar($texto);
    if ($norm === '') return [];
    $stop = ['que','como','cual','cuales','donde','cuando','quien','de','del','la','el','los','las','un','una','unos','unas','por','para','con','sin','mi','su','se','al','lo','en','y','o','a','es','esta','estan','hay','hacer','debo','tengo','puedo','me','que','si','no'];
    $parts = explode(' ', $norm);
    $tokens = [];
    foreach ($parts as $p) {
        if ($p === '' || strlen($p) < 2) continue;
        if (in_array($p, $stop, true)) continue;
        $tokens[$p] = true;
    }
    return array_keys($tokens);
}

function cumplimiento_operario(int $realizadas, int $asignadas): array
{
    $extras = max(0, $realizadas - $asignadas);
    $pct = $asignadas > 0 ? (int)round(($realizadas / $asignadas) * 100) : ($realizadas > 0 ? 100 : 0);
    if ($asignadas > 0 && $realizadas === $asignadas) {
        return ['pct' => 100, 'extras' => 0, 'label' => 'Meta cumplida', 'class' => 'bg-success text-white'];
    }
    if ($realizadas > $asignadas) {
        return ['pct' => $pct, 'extras' => $extras, 'label' => '+' . number_format($extras) . ' extras', 'class' => 'bg-primary text-white'];
    }
    return ['pct' => $pct, 'extras' => 0, 'label' => $pct . '% avance', 'class' => 'tx-badge-soft'];
}

function sincronizar_avance_proceso(PDO $pdo, int $procesoId): void
{
    $stP = $pdo->prepare('SELECT nombre FROM procesos WHERE id = ? LIMIT 1');
    $stP->execute([$procesoId]);
    $etapa = $stP->fetchColumn();
    if (!$etapa) return;

    $stSum = $pdo->prepare('SELECT COALESCE(SUM(unidades_realizadas), 0) AS real_tot, COALESCE(SUM(unidades_asignadas), 0) AS asig_tot FROM operarios_proceso WHERE proceso_id = ?');
    $stSum->execute([$procesoId]);
    $tot = $stSum->fetch();
    $realTot = (int)($tot['real_tot'] ?? 0);

    $stPed = $pdo->prepare('SELECT id, cantidad_productos FROM pedidos WHERE etapa = ? ORDER BY id ASC');
    $stPed->execute([$etapa]);
    $pedidos = $stPed->fetchAll();
    if (empty($pedidos)) return;

    $totalProdPedidos = 0;
    foreach ($pedidos as $ped) {
        $totalProdPedidos += (int)$ped['cantidad_productos'];
    }
    if ($totalProdPedidos <= 0) return;

    $nuevoAvance = min(100, (int)round(($realTot / $totalProdPedidos) * 100));
    $nuevoEstado = $nuevoAvance >= 100 ? 'Completado' : 'En proceso';
    $upd = $pdo->prepare('UPDATE pedidos SET avance = ?, estado = ?, fecha_actualizacion = NOW() WHERE etapa = ?');
    $upd->execute([$nuevoAvance, $nuevoEstado, $etapa]);

    // Sincronizar pedido_ruta con las unidades realizadas por pedido en este proceso
    $stPr = $pdo->prepare('SELECT COALESCE(pedido_id, 0) AS pid, COALESCE(SUM(unidades_realizadas), 0) AS real_u FROM operarios_proceso WHERE proceso_id = ? GROUP BY pedido_id');
    $stPr->execute([$procesoId]);
    foreach ($stPr->fetchAll() as $rowPr) {
        if ((int)$rowPr['pid'] > 0) {
            $uReal = (int)$rowPr['real_u'];
            $pdo->prepare("UPDATE pedido_ruta SET cantidad_procesada = ?, estado_etapa = IF(? >= cantidad_programada AND cantidad_programada > 0, 'terminado', IF(estado_etapa='detenido','detenido','en_proceso')), fecha_fin_etapa = IF(? >= cantidad_programada AND cantidad_programada > 0, COALESCE(fecha_fin_etapa, NOW()), NULL) WHERE pedido_id = ? AND proceso_id = ?")
                ->execute([$uReal, $uReal, $uReal, (int)$rowPr['pid'], $procesoId]);
        }
    }

    // Sincronizar también con el turno activo de hoy en Dashboard
    $stT = $pdo->query('SELECT id, meta_prendas FROM turnos_produccion WHERE activo = 1 LIMIT 1');
    $turnoAct = $stT->fetch();
    if ($turnoAct) {
        $tid = (int)$turnoAct['id'];
        $hoy = date('Y-m-d');
        $pdo->prepare('INSERT INTO avance_turno_proceso (fecha, turno_id, proceso_id, avance_pct) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE avance_pct = VALUES(avance_pct)')
            ->execute([$hoy, $tid, $procesoId, $nuevoAvance]);

        $totalPlanta = (int)$pdo->query('SELECT COALESCE(SUM(unidades_realizadas), 0) FROM operarios_proceso')->fetchColumn();
        $meta = max(1, (int)$turnoAct['meta_prendas']);
        $pctPlanta = min(100, (int)round(($totalPlanta / $meta) * 100));

        $pdo->prepare('UPDATE turnos_produccion SET prendas_realizadas = ?, avance_pct = ?, fecha_actualizacion = NOW() WHERE id = ?')
            ->execute([$totalPlanta, $pctPlanta, $tid]);
        $pdo->prepare('INSERT INTO resumen_turno_dia (fecha, turno_id, meta_prendas, prendas_realizadas, avance_pct) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE prendas_realizadas = VALUES(prendas_realizadas), avance_pct = VALUES(avance_pct)')
            ->execute([$hoy, $tid, $meta, $totalPlanta, $pctPlanta]);
    }
}

function sincronizar_turno_por_hora(PDO $pdo): void
{
    $hora = (int)date('G');
    $turnoActual = 'Noche';
    if ($hora >= 6 && $hora < 14) {
        $turnoActual = 'Mañana';
    } elseif ($hora >= 14 && $hora < 22) {
        $turnoActual = 'Tarde';
    }

    $st = $pdo->query("SELECT id, nombre, meta_prendas, ultimo_reinicio FROM turnos_produccion WHERE activo = 1 LIMIT 1");
    $activo = $st->fetch();
    $hoyFecha = date('Y-m-d');
    $fechaReinicio = ($activo && !empty($activo['ultimo_reinicio'])) ? date('Y-m-d', strtotime($activo['ultimo_reinicio'])) : '';
    $mismoDia = ($fechaReinicio === $hoyFecha) || ($turnoActual === 'Noche' && $hora < 6 && $fechaReinicio === date('Y-m-d', strtotime('-1 day')));
    if ($activo && $activo['nombre'] === $turnoActual && $mismoDia) {
        return;
    }

    $pdo->beginTransaction();
    try {
        $pdo->exec('UPDATE turnos_produccion SET activo = 0');
        $upd = $pdo->prepare('UPDATE turnos_produccion SET activo = 1, prendas_realizadas = 0, avance_pct = 0, ultimo_reinicio = NOW(), fecha_actualizacion = NOW() WHERE nombre = ?');
        $upd->execute([$turnoActual]);

        $stT = $pdo->prepare('SELECT id, meta_prendas FROM turnos_produccion WHERE nombre = ? LIMIT 1');
        $stT->execute([$turnoActual]);
        $tRow = $stT->fetch();
        if ($tRow) {
            $tid = (int)$tRow['id'];
            $hoy = date('Y-m-d');
            $pdo->prepare('INSERT INTO resumen_turno_dia (fecha, turno_id, meta_prendas, prendas_realizadas, avance_pct) VALUES (?,?,?,0,0) ON DUPLICATE KEY UPDATE prendas_realizadas = 0, avance_pct = 0')
                ->execute([$hoy, $tid, (int)$tRow['meta_prendas']]);
            $pdo->prepare('UPDATE avance_turno_proceso SET avance_pct = 0 WHERE fecha = ? AND turno_id = ?')
                ->execute([$hoy, $tid]);
        }

        $pdo->exec('UPDATE operarios_proceso SET unidades_realizadas = 0');
        $pdo->exec("UPDATE pedidos SET avance = 0, estado = 'En proceso', fecha_actualizacion = NOW() WHERE etapa IN (SELECT nombre FROM procesos WHERE activo = 1)");
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
    }
}

function tiempo_transcurrido_texto(?string $inicio, ?string $fin = null): string
{
    if (!$inicio) return 'Sin iniciar';
    $tsIni = strtotime($inicio);
    $tsFin = $fin ? strtotime($fin) : time();
    if (!$tsIni || !$tsFin || $tsFin < $tsIni) return '0h';
    $diff = $tsFin - $tsIni;
    $dias = (int)floor($diff / 86400);
    $horas = (int)floor(($diff % 86400) / 3600);
    $mins = (int)floor(($diff % 3600) / 60);
    if ($dias > 0) return "{$dias}d {$horas}h";
    if ($horas > 0) return "{$horas}h {$mins}m";
    return "{$mins}m";
}
