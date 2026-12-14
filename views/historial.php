<?php
$title = 'TEXTILIA AI - Historial';
$active = 'historial';
$pageHeading = 'Historial y Trazabilidad';
$pageSubtitle = 'Registro de consultas realizadas y derivaciones pendientes';
require __DIR__ . '/layout_top.php';
?>
<div class="d-flex align-items-end justify-content-between mb-3">
  <div>
    <h2 class="h5 mb-1">Historial de consultas</h2>
    <p class="text-muted mb-0">Registro de consultas y derivaciones. <?php echo $user['rol']==='operario' ? 'Mostrando sus consultas.' : 'Mostrando consultas del sistema.'; ?></p>
  </div>
  <button class="btn btn-outline-secondary btn-sm" id="btnReloadHist">Actualizar</button>
</div>

<div class="card mb-4">
  <div class="table-responsive">
    <table class="table table-sm table-striped mb-0 align-middle">
      <thead class="table-light"><tr><th>Fecha</th><th>Usuario</th><th>Tipo</th><th>Consulta</th><th>Resultado</th></tr></thead>
      <tbody id="histBody"><tr><td colspan="5" class="text-muted">Cargando...</td></tr></tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header bg-white fw-semibold">Derivaciones (consultas sin información suficiente)</div>
  <div class="table-responsive">
    <table class="table table-sm mb-0 align-middle">
      <thead class="table-light"><tr><th>Fecha</th><th>Consulta ID</th><th>Motivo</th><th>Responsable</th><th>Estado</th></tr></thead>
      <tbody id="derBody"><tr><td colspan="5" class="text-muted">Cargando...</td></tr></tbody>
    </table>
  </div>
</div>
<script>window.PAGE='historial';</script>
<?php require __DIR__ . '/layout_bottom.php'; ?>
