<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../config/helpers.php';

$uCheck = require_login();
$isOperario = ($uCheck['rol'] === 'operario');
$isSupervisor = ($uCheck['rol'] === 'supervisor');
$isPlaneamiento = ($uCheck['rol'] === 'planeamiento');
$isSingleProcess = ($isOperario || $isSupervisor);
$canManage = ($isSupervisor || $isPlaneamiento);

$title = $isSingleProcess ? 'TEXTILIA AI - Mi Proceso' : 'TEXTILIA AI - Procesos';
$active = 'procesos';
$pageHeading = $isSingleProcess ? 'Mi Proceso Asignado' : 'Procesos Productivos';
$pageSubtitle = $isOperario
    ? 'Información de tu etapa actual y acceso rápido al asistente para incidentes'
    : ($isSupervisor
        ? 'Proceso designado por Planificación: verificación y control operativo'
        : 'Control, edición y designación de supervisores por proceso');
require __DIR__ . '/layout_top.php';

$pdo = db();
sincronizar_turno_por_hora($pdo);
$allProcesos = $pdo->query('SELECT * FROM procesos WHERE activo=1 ORDER BY orden ASC')->fetchAll();
$turnoActual = $pdo->query('SELECT nombre, horario, meta_prendas FROM turnos_produccion WHERE activo=1 LIMIT 1')->fetch();

$proc = null;
if ($isSingleProcess) {
    $stU = $pdo->prepare('SELECT proceso_id FROM usuarios WHERE id = ? LIMIT 1');
    $stU->execute([$user['id']]);
    $miProcesoId = (int)($stU->fetchColumn() ?: ($user['proceso_id'] ?? 0));
    foreach ($allProcesos as $item) {
        if ((int)$item['id'] === $miProcesoId) {
            $proc = $item;
            break;
        }
    }
} else {
    $codigo = clean_text((string)($_GET['codigo'] ?? ''));
    foreach ($allProcesos as $item) {
        if ($item['codigo'] === $codigo) {
            $proc = $item;
            break;
        }
    }
}

$supervisores = [];
if ($isPlaneamiento) {
    $supervisores = $pdo->query("SELECT id, nombre, proceso_id FROM usuarios WHERE rol='supervisor' AND activo=1 ORDER BY nombre ASC")->fetchAll();
}

if (!$proc && !empty($allProcesos)) {
    $proc = $allProcesos[0];
}
if (!$proc) {
    echo '<div class="alert alert-warning">No hay procesos registrados.</div>';
    require __DIR__ . '/layout_bottom.php';
    exit;
}

$stPed = $pdo->prepare('SELECT * FROM pedidos WHERE etapa = ? ORDER BY codigo ASC');
$stPed->execute([$proc['nombre']]);
$pedidos = $stPed->fetchAll();

$pedidosAllSelect = $pdo->query('SELECT id, codigo, etapa FROM pedidos ORDER BY codigo ASC')->fetchAll();

$stOp = $pdo->prepare('SELECT op.*, ped.codigo AS pedido_codigo FROM operarios_proceso op LEFT JOIN pedidos ped ON ped.id = op.pedido_id WHERE op.proceso_id = ? ORDER BY op.codigo_operario ASC');
$stOp->execute([$proc['id']]);
$operarios = $stOp->fetchAll();

$totalProductos = 0;
$pedVerificados = 0;
foreach ($pedidos as $p) {
    $totalProductos += (int)$p['cantidad_productos'];
    if ((int)$p['verificado_supervisor'] === 1) $pedVerificados++;
}

$opEnLabor = 0;
$opVerificados = 0;
foreach ($operarios as $op) {
    if ($op['estado'] === 'En labor') $opEnLabor++;
    if ((int)$op['verificado_supervisor'] === 1) $opVerificados++;
}

$totalVerif = $pedVerificados + $opVerificados;
$totalItems = count($pedidos) + count($operarios);

$modalidades = array_values(array_filter(array_map('trim', explode(',', (string)$proc['modalidades']))));
$subRelacionados = [];
if ($isPlaneamiento) {
    $relMap = [
        'PROC-01' => ['PROC-01B'],
        'PROC-03' => ['PROC-03B'],
        'PROC-04' => ['PROC-04B', 'PROC-04C'],
        'PROC-05' => ['PROC-05B'],
    ];
    if (!empty($relMap[$proc['codigo']])) {
        foreach ($allProcesos as $cand) {
            if (in_array($cand['codigo'], $relMap[$proc['codigo']], true)) {
                $subRelacionados[] = $cand;
            }
        }
    }
}
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 no-print">
  <?php if ($isPlaneamiento): ?>
    <div class="d-flex flex-wrap align-items-center gap-2">
      <a href="dashboard.php" class="btn btn-sm app-btn-outline"><i class="bi bi-arrow-left me-1"></i>Dashboard</a>
      <?php if (!empty($supervisores)): ?>
        <div class="d-flex align-items-center gap-1">
          <select id="assignSupSelect" class="form-select form-select-sm" style="width:auto;">
            <?php foreach ($supervisores as $sup): ?>
              <option value="<?php echo (int)$sup['id']; ?>" <?php echo ((int)$sup['proceso_id'] === (int)$proc['id']) ? 'selected' : ''; ?>>
                <?php echo e($sup['nombre']); ?><?php echo ((int)$sup['proceso_id'] === (int)$proc['id']) ? ' (Asignado)' : ''; ?>
              </option>
            <?php endforeach; ?>
          </select>
          <button type="button" class="btn btn-sm app-btn-outline" id="assignSupBtn" data-proceso-id="<?php echo (int)$proc['id']; ?>">
            <i class="bi bi-person-check me-1"></i>Designar supervisor
          </button>
          <span id="assignSupMsg" class="small"></span>
        </div>
      <?php endif; ?>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
      <form method="get" action="proceso.php" class="d-flex align-items-center gap-2">
        <label for="selectProceso" class="small fw-semibold text-muted mb-0">Proceso:</label>
        <select id="selectProceso" name="codigo" class="form-select form-select-sm" style="min-width:200px;" onchange="this.form.submit()">
          <?php foreach ($allProcesos as $item): ?>
            <option value="<?php echo e($item['codigo']); ?>" <?php echo $item['codigo'] === $proc['codigo'] ? 'selected' : ''; ?>>
              <?php echo e($item['nombre']); ?> (<?php echo $item['tipo'] === 'principal' ? 'Principal' : 'Subproceso'; ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </form>
      <button type="button" class="btn btn-sm app-btn-outline" onclick="window.print()"><i class="bi bi-file-earmark-pdf-fill me-1"></i>PDF</button>
      <a href="../modules/procesos/exportar_excel.php?codigo=<?php echo urlencode($proc['codigo']); ?>" class="btn btn-sm app-btn"><i class="bi bi-file-earmark-excel-fill me-1"></i>Excel</a>
    </div>
  <?php elseif ($isSupervisor): ?>
    <span class="badge tx-badge-soft px-3 py-2"><i class="bi bi-patch-check-fill me-1"></i>Proceso designado: <?php echo e($proc['nombre']); ?></span>
    <div class="d-flex flex-wrap align-items-center gap-2">
      <button type="button" class="btn btn-sm app-btn-outline" onclick="window.print()"><i class="bi bi-file-earmark-pdf-fill me-1"></i>Exportar PDF</button>
      <a href="../modules/procesos/exportar_excel.php?codigo=<?php echo urlencode($proc['codigo']); ?>" class="btn btn-sm app-btn-outline"><i class="bi bi-file-earmark-excel-fill me-1"></i>Exportar Excel</a>
      <a href="notificaciones.php" class="btn btn-sm app-btn"><i class="bi bi-bell-fill me-1"></i>Notificaciones</a>
    </div>
  <?php else: ?>
    <span class="badge tx-badge-soft px-3 py-2"><i class="bi bi-lock-fill me-1"></i>Acceso asignado únicamente a tu proceso: <?php echo e($proc['nombre']); ?></span>
    <div class="d-flex flex-wrap gap-2">
      <a href="incidencias.php#reportar" class="btn btn-sm app-btn-outline"><i class="bi bi-exclamation-octagon me-1"></i>Reportar incidente</a>
      <button type="button" class="btn btn-sm app-btn btn-ask-proc" data-question="<?php echo e('¿Cómo reporto una incidencia en ' . $proc['nombre'] . '?'); ?>">
        <i class="bi bi-robot me-1"></i>Consultar al bot
      </button>
    </div>
  <?php endif; ?>
</div>

<div class="tx-print-header d-none d-print-block mb-3 pb-2 border-bottom">
  <div class="d-flex justify-content-between align-items-center">
    <div class="d-flex align-items-center gap-3">
      <img src="../logo.png" alt="Logo Textil del Valle" style="height:48px;width:auto;object-fit:contain;">
      <div>
        <h2 class="h4 fw-bold mb-0">TEXTILIA AI · Reporte de Proceso: <?php echo e($proc['nombre']); ?></h2>
        <div class="small text-muted">Textil del Valle · Responsable: <?php echo e($user['nombre']); ?> (<?php echo e(ucfirst($user['rol'])); ?>)</div>
      </div>
    </div>
    <div class="small text-muted">Fecha: <?php echo date('d/m/Y H:i'); ?></div>
  </div>
</div>

<section class="tx-card mb-3">
  <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
    <div style="max-width:720px;">
      <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
        <span class="badge bg-dark text-white"><?php echo e($proc['codigo']); ?></span>
        <span class="badge tx-badge-soft"><?php echo $proc['tipo'] === 'principal' ? 'Etapa principal' : 'Subproceso'; ?></span>
        <span class="small text-muted"><?php echo e($proc['etapa_anterior'] ?: 'Inicio'); ?> → <?php echo e($proc['etapa_siguiente'] ?: 'Despacho'); ?></span>
      </div>
      <h2 class="h4 fw-bold mb-1 text-dark"><?php echo e($proc['nombre']); ?></h2>
      <p class="text-muted small mb-2"><?php echo e($proc['descripcion']); ?></p>

      <?php if (!empty($modalidades)): ?>
        <div class="d-flex flex-wrap align-items-center gap-1 mb-2">
          <?php foreach ($modalidades as $mod): ?>
            <span class="pill"><?php echo e($mod); ?></span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($subRelacionados)): ?>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <span class="small text-muted">Subprocesos:</span>
          <?php foreach ($subRelacionados as $sub): ?>
            <a href="proceso.php?codigo=<?php echo urlencode($sub['codigo']); ?>" class="btn btn-sm app-btn-outline py-0 px-2">
              <?php echo e($sub['nombre']); ?>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="d-flex flex-column align-items-md-end gap-2">
      <div class="d-flex flex-wrap gap-2">
        <span class="tx-stat-chip"><i class="bi bi-boxes"></i> <strong><?php echo number_format($totalProductos); ?></strong> productos</span>
        <span class="tx-stat-chip"><i class="bi bi-people-fill"></i> <strong><?php echo $opEnLabor; ?></strong> operarios</span>
        <span class="tx-stat-chip"><i class="bi bi-patch-check-fill"></i> <strong><?php echo $totalVerif; ?>/<?php echo $totalItems; ?></strong> verificados</span>
        <?php if ($turnoActual): ?>
          <span class="tx-stat-chip"><i class="bi bi-clock-fill"></i> Turno <strong><?php echo e($turnoActual['nombre']); ?></strong> · Meta proceso: <?php echo number_format($totalProductos); ?> u. (Planta: <?php echo number_format((int)$turnoActual['meta_prendas']); ?> u.)</span>
        <?php endif; ?>
      </div>
      <?php if ($canManage): ?>
        <button type="button" class="btn btn-sm app-btn-outline btn-edit-item"
                data-accion="proceso"
                data-item="<?php echo e(json_encode(['id' => (int)$proc['id'], 'nombre' => $proc['nombre'], 'modalidades' => $proc['modalidades'] ?? '', 'descripcion' => $proc['descripcion']], JSON_UNESCAPED_UNICODE)); ?>">
          <i class="bi bi-pencil-square me-1"></i>Editar datos del proceso
        </button>
      <?php endif; ?>
    </div>
  </div>
</section>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="tx-card h-100">
      <div class="tx-card-head mb-2">
        <div class="tx-card-title">
          <span class="tx-head-icon"><i class="bi bi-box-seam-fill"></i></span>
          <span>Pedidos pasando por <?php echo e($proc['nombre']); ?></span>
        </div>
        <span class="pill"><?php echo number_format($totalProductos); ?> unid.</span>
      </div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light">
            <tr><th>Pedido</th><th>Cantidad</th><th>Avance</th><th><?php echo $canManage ? 'Control' : 'Estado'; ?></th></tr>
          </thead>
          <tbody>
            <?php if (empty($pedidos)): ?>
              <tr><td colspan="4" class="text-muted text-center py-3">Sin productos en esta etapa.</td></tr>
            <?php else: foreach ($pedidos as $p): $ok = ((int)$p['verificado_supervisor'] === 1); ?>
              <tr>
                <td>
                  <div class="fw-bold"><?php echo e($p['codigo']); ?></div>
                  <div class="text-muted" style="font-size:.74rem;"><?php echo e($p['ubicacion']); ?></div>
                </td>
                <td class="fw-semibold"><?php echo number_format((int)$p['cantidad_productos']); ?></td>
                <td><span class="badge tx-badge-soft"><?php echo (int)$p['avance']; ?>%</span></td>
                <td>
                  <?php if ($canManage): ?>
                    <div class="d-flex align-items-center gap-1">
                      <button type="button" class="btn btn-sm tx-verify-btn <?php echo $ok ? 'is-verified' : ''; ?>"
                              data-tipo="pedido" data-id="<?php echo (int)$p['id']; ?>">
                        <i class="bi <?php echo $ok ? 'bi-check-circle-fill' : 'bi-circle'; ?> me-1"></i>
                        <span><?php echo $ok ? 'Verificado' : 'Verificar'; ?></span>
                      </button>
                      <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 btn-edit-item" title="Editar pedido"
                              data-accion="pedido"
                              data-item="<?php echo e(json_encode(['id' => (int)$p['id'], 'codigo' => $p['codigo'], 'ubicacion' => $p['ubicacion'], 'cantidad_productos' => (int)$p['cantidad_productos'], 'avance' => (int)$p['avance'], 'estado' => $p['estado']], JSON_UNESCAPED_UNICODE)); ?>">
                        <i class="bi bi-pencil"></i>
                      </button>
                      <button type="button" class="btn btn-sm app-btn-outline py-0 px-2 btn-avanzar-pedido" title="Finalizar etapa y pasar al siguiente proceso"
                              data-id="<?php echo (int)$p['id']; ?>" data-codigo="<?php echo e($p['codigo']); ?>">
                        <i class="bi bi-arrow-right-circle me-1"></i>Siguiente
                      </button>
                    </div>
                  <?php else: ?>
                    <span class="tx-tl-badge <?php echo $ok ? 'is-ok' : ''; ?>"><?php echo $ok ? 'Verificado' : 'Pendiente'; ?></span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="tx-card h-100">
      <div class="tx-card-head mb-2">
        <div class="tx-card-title">
          <span class="tx-head-icon tx-head-leaf"><i class="bi bi-person-workspace"></i></span>
          <span>Operarios en labor</span>
        </div>
        <div class="d-flex align-items-center gap-2">
          <span class="pill"><?php echo $opEnLabor; ?> activos</span>
          <?php if ($canManage): ?>
            <a href="operarios.php" class="btn btn-sm app-btn-outline py-0 px-2"><i class="bi bi-person-plus me-1"></i>Agregar</a>
          <?php endif; ?>
        </div>
      </div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light">
            <tr><th>Operario</th><th>Labor</th><th>Turno</th><th><?php echo $canManage ? 'Control' : 'Estado'; ?></th></tr>
          </thead>
          <tbody>
            <?php if (empty($operarios)): ?>
              <tr><td colspan="4" class="text-muted text-center py-3">Sin operarios asignados.</td></tr>
            <?php else: foreach ($operarios as $op):
              $ok = ((int)$op['verificado_supervisor'] === 1);
              $cump = cumplimiento_operario((int)$op['unidades_realizadas'], (int)$op['unidades_asignadas']);
            ?>
              <tr>
                <td>
                  <div class="fw-bold small"><?php echo e($op['nombre']); ?></div>
                  <div class="text-muted" style="font-size:.72rem;">
                    <?php echo e($op['codigo_operario']); ?> · <?php echo number_format((int)$op['unidades_realizadas']); ?>/<?php echo number_format((int)$op['unidades_asignadas']); ?> u.
                    <?php if (!empty($op['pedido_codigo'])): ?> · <span class="badge bg-dark text-white" style="font-size:.64rem;"><?php echo e($op['pedido_codigo']); ?></span><?php endif; ?>
                  </div>
                </td>
                <td class="small">
                  <div><?php echo e($op['puesto']); ?></div>
                  <span class="badge <?php echo e($cump['class']); ?>" style="font-size:.66rem;"><?php echo e($cump['label']); ?></span>
                </td>
                <td class="small"><?php echo e($op['turno']); ?></td>
                <td>
                  <?php if ($canManage): ?>
                    <div class="d-flex align-items-center gap-1">
                      <button type="button" class="btn btn-sm tx-verify-btn <?php echo $ok ? 'is-verified' : ''; ?>"
                              data-tipo="operario" data-id="<?php echo (int)$op['id']; ?>">
                        <i class="bi <?php echo $ok ? 'bi-check-circle-fill' : 'bi-circle'; ?> me-1"></i>
                        <span><?php echo $ok ? 'Verificado' : 'Verificar'; ?></span>
                      </button>
                      <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 btn-edit-item" title="Editar operario"
                              data-accion="operario"
                              data-item="<?php echo e(json_encode(['id' => (int)$op['id'], 'pedido_id' => $op['pedido_id'] ? (int)$op['pedido_id'] : '', 'codigo_operario' => $op['codigo_operario'], 'nombre' => $op['nombre'], 'dni' => $op['dni'] ?? '', 'telefono' => $op['telefono'] ?? '', 'puesto' => $op['puesto'], 'maquina_estacion' => $op['maquina_estacion'] ?? '', 'especialidad' => $op['especialidad'] ?? '', 'turno' => $op['turno'], 'unidades_asignadas' => (int)$op['unidades_asignadas'], 'unidades_realizadas' => (int)$op['unidades_realizadas'], 'estado' => $op['estado'], 'fecha_ingreso' => $op['fecha_ingreso'] ?? '', 'observaciones' => $op['observaciones'] ?? ''], JSON_UNESCAPED_UNICODE)); ?>">
                        <i class="bi bi-pencil"></i>
                      </button>
                    </div>
                  <?php else: ?>
                    <div class="d-flex flex-wrap align-items-center gap-1">
                      <span class="tx-tl-badge <?php echo $ok ? 'is-ok' : ''; ?>"><?php echo $ok ? 'Verificado' : 'Pendiente'; ?></span>
                      <?php if (mb_strtolower($op['nombre']) === mb_strtolower($user['nombre'])): ?>
                        <button type="button" class="btn btn-sm app-btn-outline py-0 px-2 btn-reg-avance"
                                data-id="<?php echo (int)$op['id']; ?>"
                                data-realizadas="<?php echo (int)$op['unidades_realizadas']; ?>"
                                data-asignadas="<?php echo (int)$op['unidades_asignadas']; ?>">
                          Registrar avance
                        </button>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php if ($canManage): ?>
<div class="modal fade" id="txEditModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" id="txEditForm">
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="txEditTitle">Editar</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body" id="txEditFields"></div>
      <div class="modal-footer">
        <div id="txEditMsg" class="small me-auto"></div>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn app-btn btn-sm">Guardar cambios</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
window.PAGE = 'proceso';
window.PEDIDOS_SELECT = <?php echo json_encode($pedidosAllSelect, JSON_UNESCAPED_UNICODE); ?>;
</script>
<?php require __DIR__ . '/layout_bottom.php'; ?>
