<?php
require_once __DIR__ . '/../config/auth.php';
$uRole = require_role(['supervisor']);
$title = 'TEXTILIA AI - Notificaciones';
$active = 'notificaciones';
$pageHeading = 'Notificaciones';
$pageSubtitle = 'Alertas de incidentes reportados por los operarios en tu proceso';
require __DIR__ . '/layout_top.php';
require_once __DIR__ . '/../config/conexion.php';

$pdo = db();
$st = $pdo->prepare("SELECT n.id, n.reporte_id, n.mensaje, n.leida, n.fecha_creacion,
    r.titulo, r.descripcion, r.prioridad, r.estado AS reporte_estado, r.fecha_reporte,
    u.nombre AS reportado_por, u.usuario AS usuario_reporta, p.nombre AS proceso,
    i.tipo AS tipo_incidencia, resp.area AS area_responsable, resp.rol AS rol_responsable, resp.contacto AS contacto_responsable
    FROM notificaciones n
    INNER JOIN reportes_incidencias r ON r.id = n.reporte_id
    INNER JOIN usuarios u ON u.id = r.usuario_id
    LEFT JOIN procesos p ON p.id = r.proceso_id
    LEFT JOIN incidencias i ON i.id = r.incidencia_id
    LEFT JOIN responsables resp ON resp.id = i.responsable_id
    WHERE n.usuario_destino_id = ?
    ORDER BY n.leida ASC, n.fecha_creacion DESC, n.id DESC
    LIMIT 50");
$st->execute([$user['id']]);
$items = $st->fetchAll();

$unread = 0;
foreach ($items as $it) {
    if ((int)$it['leida'] === 0) $unread++;
}
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <div class="d-flex align-items-center gap-2">
    <a href="proceso.php" class="btn btn-sm app-btn-outline"><i class="bi bi-arrow-left me-1"></i>Mi Proceso</a>
    <span class="pill"><?php echo $unread; ?> sin leer</span>
  </div>
  <?php if ($unread > 0): ?>
    <button type="button" class="btn btn-sm app-btn" id="btnReadAllNotif"><i class="bi bi-check2-all me-1"></i>Marcar todas como leídas</button>
  <?php endif; ?>
</div>

<section class="tx-card">
  <?php if (empty($items)): ?>
    <div class="text-center text-muted py-4">No tienes notificaciones de incidentes por el momento.</div>
  <?php else: ?>
    <div class="d-flex flex-column gap-2" id="notifList">
      <?php foreach ($items as $it):
        $isNew = ((int)$it['leida'] === 0);
        $detailJson = json_encode([
            'id' => (int)$it['id'],
            'reporte_id' => (int)$it['reporte_id'],
            'titulo' => $it['titulo'],
            'descripcion' => $it['descripcion'],
            'prioridad' => $it['prioridad'],
            'estado' => $it['reporte_estado'],
            'proceso' => $it['proceso'] ?: 'Planta',
            'reportado_por' => $it['reportado_por'],
            'usuario_reporta' => $it['usuario_reporta'],
            'tipo_incidencia' => $it['tipo_incidencia'] ?: 'General',
            'area_responsable' => $it['area_responsable'] ?: 'Supervisión de Línea',
            'rol_responsable' => $it['rol_responsable'] ?: 'Supervisor',
            'contacto_responsable' => $it['contacto_responsable'] ?: '',
            'fecha_reporte' => date('d/m/Y H:i', strtotime($it['fecha_reporte'])),
            'leida' => (int)$it['leida'],
        ], JSON_UNESCAPED_UNICODE);
      ?>
        <div class="p-3 rounded-3 border <?php echo $isNew ? 'border-warning bg-light' : 'bg-white'; ?>">
          <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
            <div>
              <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <?php if ($isNew): ?>
                  <span class="badge bg-warning text-dark">Nueva</span>
                <?php else: ?>
                  <span class="badge text-bg-secondary">Leída</span>
                <?php endif; ?>
                <span class="badge text-bg-<?php echo $it['prioridad']==='alta'?'danger':($it['prioridad']==='media'?'warning':'secondary'); ?>"><?php echo e($it['prioridad']); ?></span>
                <span class="small fw-bold text-dark"><?php echo e($it['proceso'] ?: 'Planta'); ?></span>
                <span class="small text-muted">· <?php echo e(date('d/m H:i', strtotime($it['fecha_creacion']))); ?></span>
              </div>
              <div class="fw-bold text-dark"><?php echo e($it['titulo']); ?></div>
              <div class="small text-muted">Reportado por: <strong><?php echo e($it['reportado_por']); ?></strong></div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
              <button type="button" class="btn btn-sm app-btn-outline btn-notif-detail" data-detail="<?php echo e($detailJson); ?>">
                <i class="bi bi-eye me-1"></i>Ver detalle
              </button>
              <select class="form-select form-select-sm notif-estado-sel" style="width:auto;"
                      data-notif-id="<?php echo (int)$it['id']; ?>"
                      data-reporte-id="<?php echo (int)$it['reporte_id']; ?>">
                <?php foreach (['Reportado', 'En atención', 'Resuelto'] as $est): ?>
                  <option value="<?php echo $est; ?>" <?php echo $it['reporte_estado'] === $est ? 'selected' : ''; ?>><?php echo $est; ?></option>
                <?php endforeach; ?>
              </select>
              <?php if ($isNew): ?>
                <button type="button" class="btn btn-sm app-btn-outline btn-read-notif" data-id="<?php echo (int)$it['id']; ?>">
                  <i class="bi bi-check2 me-1"></i>Leída
                </button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- Modal Detalle de Notificación -->
<div class="modal fade" id="notifDetailModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="ndTitulo">Detalle del incidente</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body" id="ndBody"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
        <button type="button" class="btn app-btn btn-sm d-none" id="ndMarkReadBtn"><i class="bi bi-check2 me-1"></i>Marcar como leída</button>
      </div>
    </div>
  </div>
</div>

<script>window.PAGE = 'notificaciones';</script>
<?php require __DIR__ . '/layout_bottom.php'; ?>
