<?php
$title = 'TEXTILIA AI - Banco de conocimientos';
$active = 'conocimientos';
$pageHeading = 'Banco de Conocimientos';
$pageSubtitle = 'Gestión de preguntas, palabras clave, sinónimos y fuentes';
require __DIR__ . '/layout_top.php';
if ($user['rol'] !== 'supervisor') {
    http_response_code(403);
    echo '<div class="alert alert-danger">Acceso denegado. Solo supervisores pueden gestionar el banco de conocimientos.</div>';
    require __DIR__ . '/layout_bottom.php';
    exit;
}
?>
<div class="d-flex align-items-end justify-content-between mb-3">
  <div>
    <h2 class="h5 mb-1">Banco de conocimientos</h2>
    <p class="text-muted mb-0">Registre y mantenga preguntas/respuestas con fuente y versión. (Acceso: supervisor)</p>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-5">
    <div class="card shadow-sm">
      <div class="card-header bg-white fw-semibold">Nuevo / Editar conocimiento</div>
      <div class="card-body">
        <form id="kcForm">
          <input type="hidden" id="kcId">
          <div class="mb-2">
            <label class="form-label">Pregunta</label>
            <textarea id="kcPregunta" class="form-control" rows="2" required></textarea>
          </div>
          <div class="mb-2">
            <label class="form-label">Respuesta</label>
            <textarea id="kcRespuesta" class="form-control" rows="3" required></textarea>
          </div>
          <div class="mb-2">
            <label class="form-label">Palabras clave (coma)</label>
            <input id="kcClaves" class="form-control" placeholder="falla,maquina,reporte" required>
          </div>
          <div class="mb-2">
            <label class="form-label">Sinónimos (coma)</label>
            <input id="kcSinonimos" class="form-control" placeholder="malograda,dañada">
          </div>
          <div class="row g-2 mb-2">
            <div class="col-6">
              <label class="form-label">Categoría</label>
              <select id="kcCategoria" class="form-select" required></select>
            </div>
            <div class="col-6">
              <label class="form-label">Fuente</label>
              <select id="kcFuente" class="form-select" required></select>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Versión</label>
            <input id="kcVersion" class="form-control" value="v1.0" required>
          </div>
          <div class="d-flex gap-2">
            <button class="btn btn-primary" type="submit" id="kcSaveBtn">Guardar</button>
            <button class="btn btn-outline-secondary" type="button" id="kcResetBtn">Limpiar</button>
          </div>
          <div id="kcMsg" class="small mt-2"></div>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header bg-white fw-semibold">Conocimientos registrados</div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light"><tr><th>ID</th><th>Pregunta</th><th>Categoría</th><th>Fuente</th><th>Estado</th><th></th></tr></thead>
          <tbody id="kcBody"><tr><td colspan="6" class="text-muted">Cargando...</td></tr></tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<script>window.PAGE='conocimientos';</script>
<?php require __DIR__ . '/layout_bottom.php'; ?>
