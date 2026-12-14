<?php
$title = 'TEXTILIA AI - Incidencias';
$active = 'incidencias';
$pageHeading = 'Incidencias y Responsables';
$pageSubtitle = 'Registra incidentes de tu proceso o identifica al responsable de atención';
require __DIR__ . '/layout_top.php';
require_once __DIR__ . '/../config/conexion.php';

$pdo = db();
$tiposInc = $pdo->query("SELECT id, tipo, prioridad FROM incidencias WHERE estado='Activo' ORDER BY tipo ASC")->fetchAll();
$procesosList = $pdo->query("SELECT id, nombre FROM procesos WHERE activo=1 ORDER BY orden ASC")->fetchAll();
$pedidosList = $pdo->query("SELECT id, codigo, etapa FROM pedidos ORDER BY codigo ASC")->fetchAll();
$isOperario = ($user['rol'] === 'operario');
?>
<div class="row g-3 mb-3">
  <!-- Registrar nuevo incidente -->
  <div class="col-lg-5" id="reportar">
    <div class="tx-card h-100">
      <div class="tx-card-head mb-2">
        <div class="tx-card-title">
          <span class="tx-head-icon"><i class="bi bi-exclamation-octagon-fill"></i></span>
          <span>Registrar incidente</span>
        </div>
        <span class="badge tx-badge-soft">Nuevo reporte</span>
      </div>
      <form id="reporteForm">
        <div class="mb-2">
          <label class="form-label small fw-bold">Tipo de incidencia</label>
          <select id="repIncidenciaId" class="form-select form-select-sm">
            <option value="">-- General / Otro --</option>
            <?php foreach ($tiposInc as $t): ?>
              <option value="<?php echo (int)$t['id']; ?>" data-prio="<?php echo e($t['prioridad']); ?>"><?php echo e($t['tipo']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php if (!$isOperario): ?>
        <div class="mb-2">
          <label class="form-label small fw-bold">Proceso afectado</label>
          <select id="repProcesoId" class="form-select form-select-sm">
            <option value="">-- Seleccionar --</option>
            <?php foreach ($procesosList as $pr): ?>
              <option value="<?php echo (int)$pr['id']; ?>"><?php echo e($pr['nombre']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>
        <div class="mb-2">
          <label class="form-label small fw-bold">Pedido afectado (opcional)</label>
          <select id="repPedidoId" class="form-select form-select-sm">
            <option value="">-- Ninguno / General --</option>
            <?php foreach ($pedidosList as $pl): ?>
              <option value="<?php echo (int)$pl['id']; ?>"><?php echo e($pl['codigo'] . ' (' . $pl['etapa'] . ')'); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label small fw-bold">Título breve</label>
          <input id="repTitulo" class="form-control form-control-sm" maxlength="150" placeholder="Ej: Cuchilla trabada en mesa 2" required>
        </div>
        <div class="mb-2">
          <label class="form-label small fw-bold">Descripción</label>
          <textarea id="repDescripcion" class="form-control form-control-sm" rows="2" placeholder="Indica máquina, lote o detalle ocurrido..." required></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-bold">Prioridad</label>
          <select id="repPrioridad" class="form-select form-select-sm">
            <option value="baja">Baja</option>
            <option value="media" selected>Media</option>
            <option value="alta">Alta</option>
          </select>
        </div>
        <button class="btn app-btn btn-sm w-100" type="submit"><i class="bi bi-send-fill me-1"></i>Registrar incidente</button>
        <div id="repMsg" class="small mt-2"></div>
      </form>
    </div>
  </div>

  <!-- Reportes registrados -->
  <div class="col-lg-7">
    <div class="tx-card h-100">
      <div class="tx-card-head mb-2">
        <div class="tx-card-title">
          <span class="tx-head-icon tx-head-leaf"><i class="bi bi-clipboard2-pulse-fill"></i></span>
          <span><?php echo $isOperario ? 'Mis incidentes reportados' : 'Reportes de incidentes en planta'; ?></span>
        </div>
      </div>
      <div class="table-responsive">
        <table class="table table-sm mb-0 align-middle">
          <thead class="table-light">
            <tr><th>Incidente</th><th>Proceso</th><th>Prioridad</th><th>Estado</th></tr>
          </thead>
          <tbody id="repTableBody">
            <tr><td colspan="4" class="text-muted">Cargando...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-5">
    <div class="tx-card">
      <div class="tx-card-head mb-2">
        <div class="tx-card-title">
          <span class="tx-head-icon"><i class="bi bi-search"></i></span>
          <span>Identificar responsable</span>
        </div>
        <span class="pill">RF03</span>
      </div>
      <form id="incForm" class="d-flex gap-2 mb-3">
        <input id="tipoInc" class="form-control form-control-sm" list="tiposInc" placeholder="Ej: Rotura de hilos, pinchazo con aguja" required>
        <datalist id="tiposInc">
          <?php foreach ($tiposInc as $t): ?>
            <option value="<?php echo e($t['tipo']); ?>"></option>
          <?php endforeach; ?>
        </datalist>
        <button class="btn app-btn-outline btn-sm" type="submit">Consultar</button>
      </form>
      <div id="incResult" class="result-box text-muted small">Sin consulta aún.</div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="tx-card">
      <div class="tx-card-head mb-2">
        <div class="tx-card-title">
          <span class="tx-head-icon"><i class="bi bi-diagram-2-fill"></i></span>
          <span>Matriz de responsables</span>
        </div>
      </div>
      <div class="table-responsive" style="max-height:260px;overflow-y:auto;">
        <table class="table table-sm mb-0 align-middle">
          <thead class="table-light"><tr><th>Tipo</th><th>Responsable</th><th>Área</th><th>Prioridad</th></tr></thead>
          <tbody id="incTableBody">
            <tr><td colspan="4" class="text-muted">Cargando...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<script>window.PAGE='incidencias';</script>
<?php require __DIR__ . '/layout_bottom.php'; ?>
