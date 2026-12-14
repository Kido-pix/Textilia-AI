<?php
require_once __DIR__ . '/../config/auth.php';
$authUser = require_login();
if ($authUser['rol'] !== 'planeamiento') {
  header('Location: proceso.php');
  exit;
}
$title = 'TEXTILIA AI - Dashboard de Producción';
$active = 'dashboard';
$pageHeading = 'Dashboard de Producción';
$pageSubtitle = 'Control, eficiencia y trazabilidad en cada proceso';
require __DIR__ . '/layout_top.php';
require_once __DIR__ . '/../config/conexion.php';

$pdo = db();
sincronizar_turno_por_hora($pdo);
$hoyDb = date('Y-m-d');
$stStats = $pdo->prepare("SELECT
  (SELECT COUNT(*) FROM base_conocimientos WHERE estado=1) AS conocimientos,
  (SELECT COUNT(*) FROM fuentes) AS fuentes,
  (SELECT COUNT(*) FROM pedidos) AS pedidos,
  (SELECT COUNT(*) FROM pedidos WHERE estado='En proceso') AS pedidos_activos,
  (SELECT COUNT(*) FROM pedidos WHERE estado='Completado') AS pedidos_finalizados,
  (SELECT COUNT(*) FROM pedidos WHERE fecha_entrega < ? AND estado <> 'Completado') AS pedidos_retrasados,
  (SELECT COUNT(DISTINCT ped.id) FROM pedidos ped LEFT JOIN pedido_ruta pr ON pr.pedido_id=ped.id WHERE ped.estado='Pausado' OR pr.estado_etapa='detenido') AS pedidos_detenidos,
  (SELECT COUNT(*) FROM incidencias WHERE estado='Activo') AS incidencias,
  (SELECT COUNT(*) FROM consultas) AS consultas,
  (SELECT COUNT(*) FROM consultas WHERE resultado='encontrado') AS consultas_ok,
  (SELECT COUNT(*) FROM procesos WHERE activo=1) AS procesos");
$stStats->execute([$hoyDb]);
$stats = $stStats->fetch();

$procesos = $pdo->query('SELECT * FROM procesos WHERE activo=1 ORDER BY orden ASC')->fetchAll();

$fechaHoyStr = date('Y-m-d');
$fechaParam = clean_text((string)($_GET['fecha'] ?? ''));
$fechaSel = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaParam) ? $fechaParam : $fechaHoyStr;
if ($fechaSel > $fechaHoyStr) {
  $fechaSel = $fechaHoyStr;
}
$esHoy = ($fechaSel === $fechaHoyStr);
$etiquetaDia = date('d/m/Y', strtotime($fechaSel));

$stTurnos = $pdo->prepare('SELECT tp.id, tp.nombre, tp.horario, tp.activo,
  COALESCE(rtd.meta_prendas, tp.meta_prendas) AS meta_prendas,
  COALESCE(rtd.prendas_realizadas, 0) AS prendas_realizadas,
  COALESCE(rtd.avance_pct, 0) AS avance_pct
  FROM turnos_produccion tp
  LEFT JOIN resumen_turno_dia rtd ON rtd.turno_id = tp.id AND rtd.fecha = ?
  ORDER BY tp.id ASC');
$stTurnos->execute([$fechaSel]);
$turnos = $stTurnos->fetchAll();

$turnoParam = clean_text((string)($_GET['turno'] ?? ''));
$turnoActivo = null;
$turnoVista = null;
foreach ($turnos as $tr) {
  if ((int)$tr['activo'] === 1) $turnoActivo = $tr;
  if ($turnoParam !== '' && $tr['nombre'] === $turnoParam) $turnoVista = $tr;
}
if (!$turnoVista) {
  $turnoVista = $turnoActivo ?: ($turnos[0] ?? null);
}

$pedidosPorEtapa = [];
$pendientesPorEtapa = [];
$allPedidos = $pdo->query('SELECT codigo, etapa, cantidad_productos, avance, estado, fecha_actualizacion FROM pedidos ORDER BY codigo ASC')->fetchAll();
foreach ($allPedidos as $ped) {
  $et = $ped['etapa'];
  $pedidosPorEtapa[$et] = ($pedidosPorEtapa[$et] ?? 0) + 1;
}
$pendRows = $pdo->query("SELECT p.nombre, COUNT(*) AS cant FROM pedido_ruta pr INNER JOIN procesos p ON p.id=pr.proceso_id WHERE pr.estado_etapa='pendiente' GROUP BY p.nombre")->fetchAll();
foreach ($pendRows as $prRow) {
  $pendientesPorEtapa[$prRow['nombre']] = (int)$prRow['cant'];
}

// Avance por proceso propio del día y turno seleccionados
$etapasChart = ['Tejeduría', 'Tintorería', 'Corte', 'Costura', 'Lavandería', 'Acabados'];
$chartData = [];
$stChart = $pdo->prepare('SELECT COALESCE(atp.avance_pct, 0) FROM procesos p LEFT JOIN avance_turno_proceso atp ON atp.proceso_id = p.id AND atp.turno_id = ? AND atp.fecha = ? WHERE p.nombre = ? LIMIT 1');
foreach ($etapasChart as $etapa) {
  $stChart->execute([$turnoVista ? (int)$turnoVista['id'] : 0, $fechaSel, $etapa]);
  $chartData[] = ['label' => $etapa, 'val' => (int)$stChart->fetchColumn()];
}

$actividad = [];
$recentConsultas = $pdo->query('SELECT pregunta, resultado, fecha_hora FROM consultas ORDER BY fecha_hora DESC, id DESC LIMIT 2')->fetchAll();
foreach ($recentConsultas as $c) {
  $actividad[] = [
    'hora' => date('h:i A', strtotime($c['fecha_hora'])),
    'titulo' => mb_strimwidth($c['pregunta'], 0, 38, '...'),
    'badge' => $c['resultado'] === 'encontrado' ? 'Resuelta' : 'Derivada',
    'ok' => $c['resultado'] === 'encontrado',
    'ts' => strtotime($c['fecha_hora']),
  ];
}
$recentPedidos = $pdo->query('SELECT codigo, etapa, avance, estado, fecha_actualizacion FROM pedidos ORDER BY fecha_actualizacion DESC, id DESC LIMIT 4')->fetchAll();
foreach ($recentPedidos as $p) {
  $actividad[] = [
    'hora' => date('h:i A', strtotime($p['fecha_actualizacion'])),
    'titulo' => $p['codigo'] . ' · ' . $p['etapa'],
    'badge' => (int)$p['avance'] . '%',
    'ok' => $p['estado'] === 'Completado',
    'ts' => strtotime($p['fecha_actualizacion']),
  ];
}
usort($actividad, static function ($a, $b) { return $b['ts'] <=> $a['ts']; });
$actividad = array_slice($actividad, 0, 4);

$pctEnProceso = $stats['pedidos'] > 0 ? (int)round(($stats['pedidos_activos'] / $stats['pedidos']) * 100) : 0;
$pctResolucion = $stats['consultas'] > 0 ? (int)round(($stats['consultas_ok'] / $stats['consultas']) * 100) : 100;

$iconosProceso = [
  'PROC-01'  => ['icon' => 'bi-flower1',       'short' => 'Fibras e hilados'],
  'PROC-01B' => ['icon' => 'bi-droplet-half',  'short' => 'Hilo pre-teñido'],
  'PROC-02'  => ['icon' => 'bi-grid-3x3',      'short' => 'Circular y rectilíneo'],
  'PROC-03'  => ['icon' => 'bi-palette-fill',  'short' => 'Teñido de tela'],
  'PROC-03B' => ['icon' => 'bi-printer-fill',  'short' => 'Digital reactivo/subl.'],
  'PROC-04'  => ['icon' => 'bi-scissors',      'short' => 'Tendido y trazo'],
  'PROC-04B' => ['icon' => 'bi-award-fill',    'short' => 'Bordado y transfer'],
  'PROC-04C' => ['icon' => 'bi-brush-fill',    'short' => 'Serigrafía en prenda'],
  'PROC-05'  => ['icon' => 'bi-layers-fill',   'short' => 'Ensamblaje en línea'],
  'PROC-05B' => ['icon' => 'bi-water',         'short' => 'Tinte, Core y Nitrógeno'],
  'PROC-06'  => ['icon' => 'bi-check2-circle', 'short' => 'Vaporizado y empaque'],
];
?>

<!-- Control de Turnos y Filtro por Días (arriba del todo para Planificación) -->
<section class="tx-card mb-3">
  <div class="tx-card-head mb-2 flex-wrap">
    <div class="tx-card-title flex-wrap">
      <span class="tx-head-icon"><i class="bi bi-clock-fill"></i></span>
      <span>Control de Turnos y Meta de Prendas</span>
      <?php if ($turnoVista): ?>
        <span class="badge tx-badge-soft ms-1"><?php echo e($etiquetaDia); ?> · Turno <?php echo e($turnoVista['nombre']); ?> (<?php echo (int)$turnoVista['avance_pct']; ?>%)</span>
      <?php endif; ?>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
      <form method="get" action="dashboard.php" class="d-inline-flex align-items-center gap-2">
        <input type="hidden" name="turno" value="<?php echo e($turnoVista['nombre'] ?? ''); ?>">
        <label for="filterFecha" class="small fw-semibold text-muted mb-0">Fecha:</label>
        <input type="date" id="filterFecha" name="fecha" class="form-control form-control-sm" style="width:auto;" max="<?php echo e($fechaHoyStr); ?>" value="<?php echo e($fechaSel); ?>" onchange="this.form.submit()">
      </form>
      <a href="manual.php?tipo=sistema" class="btn btn-sm app-btn" title="Ver y exportar Manual Completo del Sistema en PDF">
        <i class="bi bi-file-earmark-pdf-fill me-1"></i>Manual del Sistema (PDF)
      </a>
    </div>
  </div>
  <div class="row g-2">
    <?php foreach ($turnos as $tr):
      $esActivo = ($esHoy && (int)$tr['activo'] === 1);
      $esVisto = ($turnoVista && (int)$turnoVista['id'] === (int)$tr['id']);
      $pctTr = (int)$tr['avance_pct'];
    ?>
      <div class="col-md-4">
        <div class="p-3 rounded-3 border h-100 <?php echo $esVisto ? 'border-warning bg-light' : 'bg-white'; ?>">
          <div class="d-flex align-items-center justify-content-between mb-1">
            <strong>Turno <?php echo e($tr['nombre']); ?></strong>
            <div class="d-flex align-items-center gap-1">
              <?php if ($esActivo): ?>
                <span class="badge bg-success text-white">En curso</span>
              <?php elseif (!$esHoy): ?>
                <span class="badge text-bg-secondary">Histórico</span>
              <?php endif; ?>
              <span class="badge <?php echo $esVisto ? 'bg-dark text-white' : 'tx-badge-soft'; ?>"><?php echo $pctTr; ?>%</span>
            </div>
          </div>
          <div class="small text-muted mb-1"><i class="bi bi-alarm me-1"></i><?php echo e($tr['horario']); ?></div>
          <div class="small mb-2">
            Realizado: <strong><?php echo number_format((int)$tr['prendas_realizadas']); ?></strong> / Meta: <strong><?php echo number_format((int)$tr['meta_prendas']); ?></strong>
          </div>
          <div class="d-flex flex-wrap gap-1">
            <a href="dashboard.php?fecha=<?php echo urlencode($fechaSel); ?>&turno=<?php echo urlencode($tr['nombre']); ?>"
               class="btn btn-sm <?php echo $esVisto ? 'btn-dark' : 'app-btn-outline'; ?> py-0 px-2">
              <i class="bi bi-bar-chart me-1"></i><?php echo $esVisto ? 'Viendo' : 'Ver turno'; ?>
            </a>
            <?php if ($esHoy): ?>
              <button type="button" class="btn btn-sm app-btn-outline py-0 px-2 btn-edit-meta"
                      data-id="<?php echo (int)$tr['id']; ?>"
                      data-nombre="<?php echo e($tr['nombre']); ?>"
                      data-meta="<?php echo (int)$tr['meta_prendas']; ?>">
                <i class="bi bi-pencil me-1"></i>Editar meta
              </button>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="tx-kpi-grid tx-kpi-grid-5 mb-3">
  <a href="pedidos.php" class="tx-kpi-card text-decoration-none">
    <div class="tx-kpi-icon tx-kpi-orange"><i class="bi bi-box-seam-fill"></i></div>
    <div>
      <div class="tx-kpi-label">Pedidos activos</div>
      <div class="tx-kpi-value"><?php echo (int)$stats['pedidos_activos']; ?></div>
      <div class="tx-kpi-delta"><span class="tx-up">De <?php echo (int)$stats['pedidos']; ?> en planta</span></div>
    </div>
  </a>

  <a href="pedidos.php" class="tx-kpi-card text-decoration-none">
    <div class="tx-kpi-icon tx-kpi-dark-green"><i class="bi bi-check-circle-fill"></i></div>
    <div>
      <div class="tx-kpi-label">Finalizados</div>
      <div class="tx-kpi-value"><?php echo (int)$stats['pedidos_finalizados']; ?></div>
      <div class="tx-kpi-delta"><span class="tx-up">100% completados</span></div>
    </div>
  </a>

  <a href="pedidos.php" class="tx-kpi-card text-decoration-none">
    <div class="tx-kpi-icon tx-kpi-dark-orange"><i class="bi bi-alarm-fill"></i></div>
    <div>
      <div class="tx-kpi-label">Retrasados</div>
      <div class="tx-kpi-value"><?php echo (int)$stats['pedidos_retrasados']; ?></div>
      <div class="tx-kpi-delta">Fecha entrega vencida</div>
    </div>
  </a>

  <a href="incidencias.php" class="tx-kpi-card text-decoration-none">
    <div class="tx-kpi-icon tx-kpi-dark-orange"><i class="bi bi-pause-circle-fill"></i></div>
    <div>
      <div class="tx-kpi-label">Detenidos</div>
      <div class="tx-kpi-value"><?php echo (int)$stats['pedidos_detenidos']; ?></div>
      <div class="tx-kpi-delta">Con pausa o incidencia</div>
    </div>
  </a>

  <a href="proceso.php" class="tx-kpi-card text-decoration-none">
    <div class="tx-kpi-icon tx-kpi-orange"><i class="bi bi-graph-up-arrow"></i></div>
    <div>
      <div class="tx-kpi-label">Producción · <?php echo e($turnoVista['nombre'] ?? ''); ?></div>
      <div class="tx-kpi-value"><?php echo (int)($turnoVista['avance_pct'] ?? 0); ?>%</div>
      <div class="tx-kpi-delta"><?php echo number_format((int)($turnoVista['prendas_realizadas'] ?? 0)); ?> / <?php echo number_format((int)($turnoVista['meta_prendas'] ?? 0)); ?></div>
    </div>
  </a>
</section>

<section class="tx-card tx-flow-card mb-3">
  <div class="tx-card-head">
    <div class="tx-card-title">
      <span class="tx-head-icon"><i class="bi bi-gear-fill"></i></span>
      <span>Proceso Productivo</span>
    </div>
    <span class="tx-status-pill"><span class="tx-dot"></span> En operación</span>
  </div>

  <div class="tx-flow-scroll">
    <?php foreach ($procesos as $idx => $proc):
      $meta = $iconosProceso[$proc['codigo']] ?? ['icon' => 'bi-circle', 'short' => $proc['tipo']];
      $cantPedidos = $pedidosPorEtapa[$proc['nombre']] ?? 0;
      $cantPend = $pendientesPorEtapa[$proc['nombre']] ?? 0;
    ?>
      <?php if ($idx > 0): ?>
        <div class="tx-flow-arrow" aria-hidden="true"><i class="bi bi-arrow-right"></i></div>
      <?php endif; ?>
      <a href="proceso.php?codigo=<?php echo urlencode($proc['codigo']); ?>"
         class="tx-flow-node text-decoration-none <?php echo $proc['tipo'] === 'subproceso' ? 'is-sub' : ''; ?>"
         title="<?php echo e($proc['nombre'] . ': ' . $cantPedidos . ' en etapa · ' . $cantPend . ' pendientes de ingresar'); ?>">
        <span class="tx-proc-ring">
          <i class="bi <?php echo e($meta['icon']); ?>"></i>
          <?php if ($cantPedidos > 0): ?>
            <span class="tx-proc-count"><?php echo $cantPedidos; ?></span>
          <?php endif; ?>
        </span>
        <span class="tx-proc-name"><?php echo e($proc['nombre']); ?></span>
        <span class="tx-proc-sub"><?php echo e($cantPedidos . ' act · ' . $cantPend . ' pend.'); ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="tx-bottom-grid">
  <div class="tx-card">
    <div class="tx-card-head mb-2">
      <div class="tx-card-title">
        <span class="tx-head-icon tx-head-leaf"><i class="bi bi-shield-check"></i></span>
        <span>Operación en Números</span>
      </div>
    </div>

    <div class="tx-numbers-grid">
      <div class="tx-num-tile">
        <div class="tx-ring-wrap">
          <svg viewBox="0 0 64 64" class="tx-ring-svg">
            <circle cx="32" cy="32" r="26" class="tx-ring-bg" />
            <circle cx="32" cy="32" r="26" class="tx-ring-fg" style="stroke-dasharray: <?php echo round(163.36 * $pctEnProceso / 100, 1); ?> 163.36" />
          </svg>
          <span class="tx-ring-txt"><?php echo $pctEnProceso; ?>%</span>
        </div>
        <div class="tx-num-meta">
          <strong>Pedidos activos</strong>
          <span><?php echo $stats['pedidos_activos']; ?> de <?php echo $stats['pedidos']; ?> en planta</span>
        </div>
      </div>

      <div class="tx-num-tile">
        <div class="tx-ring-wrap">
          <svg viewBox="0 0 64 64" class="tx-ring-svg">
            <circle cx="32" cy="32" r="26" class="tx-ring-bg" />
            <circle cx="32" cy="32" r="26" class="tx-ring-fg" style="stroke-dasharray: <?php echo round(163.36 * $pctResolucion / 100, 1); ?> 163.36" />
          </svg>
          <span class="tx-ring-txt"><?php echo $pctResolucion; ?>%</span>
        </div>
        <div class="tx-num-meta">
          <strong>Respaldo verificado</strong>
          <span><?php echo $stats['consultas'] > 0 ? "{$stats['consultas_ok']}/{$stats['consultas']} consultas" : 'Con fuente oficial'; ?></span>
        </div>
      </div>

      <div class="tx-num-tile">
        <div class="tx-mini-badge tx-mini-orange"><i class="bi bi-book-half"></i></div>
        <div class="tx-num-meta">
          <strong><?php echo $stats['fuentes']; ?> fuentes</strong>
          <span>Manuales vigentes</span>
        </div>
      </div>

      <div class="tx-num-tile">
        <div class="tx-mini-badge tx-mini-green"><i class="bi bi-person-badge-fill"></i></div>
        <div class="tx-num-meta">
          <strong><?php echo $stats['incidencias']; ?> incidencias</strong>
          <span>Con responsable</span>
        </div>
      </div>
    </div>
  </div>

  <div class="tx-card tx-dark-card">
    <div class="tx-card-head mb-2">
      <div class="tx-card-title text-white">
        <span class="tx-head-icon"><i class="bi bi-bar-chart-line-fill"></i></span>
        <span>Avance por Proceso · <?php echo e($etiquetaDia); ?> · <?php echo e($turnoVista['nombre'] ?? ''); ?></span>
      </div>
    </div>

    <div class="tx-bar-chart">
      <div class="tx-y-axis">
        <span>100%</span>
        <span>75%</span>
        <span>50%</span>
        <span>25%</span>
        <span>0%</span>
      </div>
      <div class="tx-bars-wrap">
        <?php foreach ($chartData as $bar): ?>
          <div class="tx-bar-col">
            <span class="tx-bar-val"><?php echo $bar['val']; ?>%</span>
            <div class="tx-bar-track">
              <div class="tx-bar-fill" style="height: <?php echo max(6, $bar['val']); ?>%;"></div>
            </div>
            <span class="tx-bar-lbl"><?php echo e($bar['label']); ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="tx-card">
    <div class="tx-card-head mb-2">
      <div class="tx-card-title">
        <span class="tx-head-icon"><i class="bi bi-clock-history"></i></span>
        <span>Actividad Reciente</span>
      </div>
      <a href="historial.php" class="small text-decoration-none fw-semibold" style="color:#d96b08;">Ver todo</a>
    </div>

    <div class="tx-timeline">
      <?php foreach ($actividad as $item): ?>
        <div class="tx-tl-item">
          <span class="tx-tl-dot"></span>
          <span class="tx-tl-time"><?php echo e($item['hora']); ?></span>
          <div class="tx-tl-content">
            <span><?php echo e($item['titulo']); ?></span>
            <span class="tx-tl-badge <?php echo $item['ok'] ? 'is-ok' : ''; ?>"><?php echo e($item['badge']); ?></span>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<div class="modal fade" id="turnoMetaModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <form class="modal-content" id="turnoMetaForm">
      <div class="modal-header">
        <h6 class="modal-title fw-bold" id="tmTitle">Editar meta de turno</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="tmId">
        <label class="form-label small fw-bold">Meta de prendas a realizar</label>
        <input type="number" min="1" id="tmMeta" class="form-control form-control-sm" required>
        <div id="tmMsg" class="small mt-2"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn app-btn btn-sm">Guardar meta</button>
      </div>
    </form>
  </div>
</div>

<script>window.PAGE = 'dashboard';</script>
<?php require __DIR__ . '/layout_bottom.php'; ?>
