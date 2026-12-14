<?php
require_once __DIR__ . '/../config/auth.php';
$uRole = require_role(['supervisor', 'planeamiento']);
$isSup = ($uRole['rol'] === 'supervisor');
$isPlan = ($uRole['rol'] === 'planeamiento');

$title = 'TEXTILIA AI - Operarios';
$active = 'operarios';
$pageHeading = $isSup ? 'Operarios de mi Proceso' : 'Operarios y Supervisores';
$pageSubtitle = $isSup
    ? 'Registra, consulta y edita los datos del personal en tu área asignada'
    : 'Creación de cuentas y gestión completa de operarios en planta';
require __DIR__ . '/layout_top.php';
require_once __DIR__ . '/../config/conexion.php';

$pdo = db();
$procesosList = $pdo->query('SELECT id, codigo, nombre FROM procesos WHERE activo=1 ORDER BY orden ASC')->fetchAll();
$pedidosList = $pdo->query('SELECT id, codigo, etapa FROM pedidos ORDER BY codigo ASC')->fetchAll();

$miProceso = null;
if ($isSup) {
    $stU = $pdo->prepare('SELECT proceso_id FROM usuarios WHERE id = ? LIMIT 1');
    $stU->execute([$user['id']]);
    $pid = (int)($stU->fetchColumn() ?: ($user['proceso_id'] ?? 0));
    foreach ($procesosList as $pr) {
        if ((int)$pr['id'] === $pid) { $miProceso = $pr; break; }
    }
    $stOp = $pdo->prepare('SELECT op.*, p.nombre AS proceso_nombre, ped.codigo AS pedido_codigo FROM operarios_proceso op INNER JOIN procesos p ON p.id = op.proceso_id LEFT JOIN pedidos ped ON ped.id = op.pedido_id WHERE op.proceso_id = ? ORDER BY op.codigo_operario ASC');
    $stOp->execute([$pid]);
    $operarios = $stOp->fetchAll();
    $cuentas = [];
} else {
    $operarios = $pdo->query('SELECT op.*, p.nombre AS proceso_nombre, ped.codigo AS pedido_codigo FROM operarios_proceso op INNER JOIN procesos p ON p.id = op.proceso_id LEFT JOIN pedidos ped ON ped.id = op.pedido_id ORDER BY p.orden ASC, op.codigo_operario ASC')->fetchAll();
    $cuentas = $pdo->query("SELECT u.id, u.nombre, u.usuario, u.rol, p.nombre AS proceso_nombre FROM usuarios u LEFT JOIN procesos p ON p.id = u.proceso_id WHERE u.rol IN ('operario','supervisor') ORDER BY u.rol DESC, u.nombre ASC")->fetchAll();
}
?>

<?php if ($isSup && $miProceso): ?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
  <span class="badge tx-badge-soft px-3 py-2"><i class="bi bi-diagram-3-fill me-1"></i>Área asignada: <?php echo e($miProceso['nombre']); ?></span>
  <a href="proceso.php" class="btn btn-sm app-btn-outline"><i class="bi bi-arrow-left me-1"></i>Volver a Mi Proceso</a>
</div>
<?php endif; ?>

<div class="row g-3 mb-3">
  <!-- Formulario: Agregar operario al área con detalles completos -->
  <div class="<?php echo $isPlan ? 'col-lg-7' : 'col-lg-5'; ?>">
    <div class="tx-card h-100">
      <div class="tx-card-head mb-2">
        <div class="tx-card-title">
          <span class="tx-head-icon"><i class="bi bi-person-plus-fill"></i></span>
          <span><?php echo $isSup ? 'Agregar operario a mi proceso' : 'Agregar operario en planta'; ?></span>
        </div>
      </div>
      <form id="addOperarioForm">
        <?php if ($isPlan): ?>
        <div class="mb-2">
          <label class="form-label small fw-bold">Proceso</label>
          <select id="opProcesoId" class="form-select form-select-sm" required>
            <?php foreach ($procesosList as $pr): ?>
              <option value="<?php echo (int)$pr['id']; ?>"><?php echo e($pr['nombre']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>

        <div class="row g-2 mb-2">
          <div class="col-md-5">
            <label class="form-label small fw-bold">Nombre completo</label>
            <input id="opNombre" class="form-control form-control-sm" placeholder="Ej: Luis Gómez" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold">Código</label>
            <input id="opCodigo" class="form-control form-control-sm" placeholder="Auto (OP-xxx)">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold">DNI</label>
            <input id="opDni" class="form-control form-control-sm" maxlength="8" minlength="8" pattern="\d{8}" inputmode="numeric" oninput="this.value=this.value.replace(/\D/g,'').slice(0,8)" placeholder="8 dígitos">
          </div>
        </div>

        <div class="row g-2 mb-2">
          <div class="col-md-4">
            <label class="form-label small fw-bold">Pedido asignado</label>
            <select id="opPedidoId" class="form-select form-select-sm">
              <option value="">-- Sin pedido --</option>
              <?php foreach ($pedidosList as $pl): ?>
                <option value="<?php echo (int)$pl['id']; ?>"><?php echo e($pl['codigo']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold">Labor / Puesto</label>
            <input id="opPuesto" class="form-control form-control-sm" placeholder="Ej: Cortadora Mesa 3" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold">Máquina / Estación</label>
            <input id="opMaquina" class="form-control form-control-sm" placeholder="Ej: Mesa de corte 3">
          </div>
        </div>
        <div class="mb-2">
          <label class="form-label small fw-bold">Celular / Teléfono</label>
          <input id="opTelefono" class="form-control form-control-sm" maxlength="9" minlength="9" pattern="\d{9}" inputmode="numeric" oninput="this.value=this.value.replace(/\D/g,'').slice(0,9)" placeholder="9 dígitos">
        </div>

        <div class="row g-2 mb-2">
          <div class="col-md-5">
            <label class="form-label small fw-bold">Especialidad</label>
            <input id="opEspecialidad" class="form-control form-control-sm" placeholder="Ej: Corte automático">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold">Turno</label>
            <select id="opTurno" class="form-select form-select-sm">
              <option value="Mañana">Mañana</option>
              <option value="Tarde">Tarde</option>
              <option value="Noche">Noche</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold">Fecha ingreso</label>
            <input id="opFechaIngreso" type="date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>">
          </div>
        </div>

        <div class="row g-2 mb-2">
          <div class="col-md-3">
            <label class="form-label small fw-bold">Unid. asignadas</label>
            <input id="opUnidades" type="number" min="0" class="form-control form-control-sm" value="500" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold">Unid. realizadas</label>
            <input id="opRealizadas" type="number" min="0" class="form-control form-control-sm" value="0" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold">Estado</label>
            <select id="opEstado" class="form-select form-select-sm">
              <option value="En labor">En labor</option>
              <option value="Pausa">Pausa</option>
              <option value="Finalizado">Finalizado</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold">Observaciones</label>
            <input id="opObs" class="form-control form-control-sm" maxlength="255" placeholder="Notas o EPP">
          </div>
        </div>

        <button type="submit" class="btn app-btn btn-sm w-100 mt-1"><i class="bi bi-plus-circle me-1"></i>Registrar operario</button>
        <div id="addOpMsg" class="small mt-2"></div>
      </form>
    </div>
  </div>

  <?php if ($isPlan): ?>
  <!-- Formulario exclusivo Planificación: crear cuentas de operarios y supervisores -->
  <div class="col-lg-5">
    <div class="tx-card h-100">
      <div class="tx-card-head mb-2">
        <div class="tx-card-title">
          <span class="tx-head-icon tx-head-leaf"><i class="bi bi-person-badge-fill"></i></span>
          <span>Crear cuenta (Operario / Supervisor)</span>
        </div>
        <span class="pill">Planificación</span>
      </div>
      <form id="createUsuarioForm">
        <div class="row g-2 mb-2">
          <div class="col-6">
            <label class="form-label small fw-bold">Nombre completo</label>
            <input id="usrNombre" class="form-control form-control-sm" placeholder="Ej: Mario Ruiz" required>
          </div>
          <div class="col-6">
            <label class="form-label small fw-bold">Usuario</label>
            <input id="usrUsuario" class="form-control form-control-sm" placeholder="Ej: mruiz" required>
          </div>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-6">
            <label class="form-label small fw-bold">Rol</label>
            <select id="usrRol" class="form-select form-select-sm">
              <option value="operario">Operario</option>
              <option value="supervisor">Supervisor</option>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label small fw-bold">Contraseña</label>
            <input id="usrPass" type="password" minlength="6" class="form-control form-control-sm" placeholder="Mín. 6 caracteres" required>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-bold">Proceso asignado</label>
          <select id="usrProcesoId" class="form-select form-select-sm" required>
            <?php foreach ($procesosList as $pr): ?>
              <option value="<?php echo (int)$pr['id']; ?>"><?php echo e($pr['nombre']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn app-btn-outline btn-sm w-100"><i class="bi bi-person-check-fill me-1"></i>Crear cuenta</button>
        <div id="createUsrMsg" class="small mt-2"></div>
      </form>
    </div>
  </div>
  <?php else: ?>
  <!-- Lista de operarios de mi proceso para Supervisor -->
  <div class="col-lg-7">
    <div class="tx-card h-100">
      <div class="tx-card-head mb-2">
        <div class="tx-card-title">
          <span class="tx-head-icon tx-head-leaf"><i class="bi bi-people-fill"></i></span>
          <span>Operarios en <?php echo e($miProceso['nombre'] ?? 'mi proceso'); ?></span>
        </div>
        <span class="pill"><?php echo count($operarios); ?> registrados</span>
      </div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light">
            <tr><th>Operario</th><th>Estación y Labor</th><th>Turno / Estado</th><th>Acción</th></tr>
          </thead>
          <tbody>
            <?php if (empty($operarios)): ?>
              <tr><td colspan="4" class="text-muted text-center py-3">Sin operarios registrados en esta área.</td></tr>
            <?php else: foreach ($operarios as $op):
              $opJson = json_encode($op, JSON_UNESCAPED_UNICODE);
              $cump = cumplimiento_operario((int)$op['unidades_realizadas'], (int)$op['unidades_asignadas']);
            ?>
              <tr>
                <td>
                  <div class="fw-bold small"><?php echo e($op['nombre']); ?></div>
                  <div class="text-muted" style="font-size:.72rem;">
                    <?php echo e($op['codigo_operario']); ?>
                    <?php if (!empty($op['pedido_codigo'])): ?> · <strong><?php echo e($op['pedido_codigo']); ?></strong><?php endif; ?>
                    <?php if (!empty($op['dni'])): ?> · DNI <?php echo e($op['dni']); ?><?php endif; ?>
                    <?php if (!empty($op['telefono'])): ?> · <?php echo e($op['telefono']); ?><?php endif; ?>
                  </div>
                </td>
                <td>
                  <div class="small fw-semibold"><?php echo e($op['puesto']); ?></div>
                  <div class="text-muted" style="font-size:.72rem;">
                    <?php echo e($op['maquina_estacion'] ?: 'Sin estación'); ?>
                    <?php if (!empty($op['especialidad'])): ?> · <?php echo e($op['especialidad']); ?><?php endif; ?>
                  </div>
                </td>
                <td>
                  <div class="small fw-semibold"><?php echo number_format((int)$op['unidades_realizadas']); ?> / <?php echo number_format((int)$op['unidades_asignadas']); ?> u.</div>
                  <div class="d-flex flex-wrap gap-1 mt-1">
                    <span class="badge <?php echo e($cump['class']); ?>" style="font-size:.66rem;"><?php echo e($cump['label']); ?></span>
                    <span class="tx-tl-badge <?php echo $op['estado']==='En labor'?'is-ok':''; ?>"><?php echo e($op['turno']); ?> · <?php echo e($op['estado']); ?></span>
                  </div>
                </td>
                <td>
                  <button type="button" class="btn btn-sm app-btn-outline py-0 px-2 btn-edit-operario" data-op="<?php echo e($opJson); ?>">
                    <i class="bi bi-pencil me-1"></i>Editar
                  </button>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php if ($isPlan): ?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="tx-card h-100">
      <div class="tx-card-head mb-2">
        <div class="tx-card-title">
          <span class="tx-head-icon"><i class="bi bi-person-lines-fill"></i></span>
          <span>Cuentas de Operarios y Supervisores</span>
        </div>
      </div>
      <div class="table-responsive" style="max-height:320px;overflow-y:auto;">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light"><tr><th>Nombre</th><th>Rol</th><th>Proceso</th></tr></thead>
          <tbody>
            <?php foreach ($cuentas as $c): ?>
              <tr>
                <td><div class="fw-bold small"><?php echo e($c['nombre']); ?></div><div class="text-muted" style="font-size:.72rem;">@<?php echo e($c['usuario']); ?></div></td>
                <td><span class="badge tx-badge-soft"><?php echo e(ucfirst($c['rol'])); ?></span></td>
                <td class="small"><?php echo e($c['proceso_nombre'] ?: 'Sin asignar'); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="tx-card h-100">
      <div class="tx-card-head mb-2 flex-wrap">
        <div class="tx-card-title">
          <span class="tx-head-icon tx-head-leaf"><i class="bi bi-people-fill"></i></span>
          <span>Operarios en planta</span>
          <span class="pill ms-1" id="opPlantaCount"><?php echo count($operarios); ?> registros</span>
        </div>
        <select id="filterOpProceso" class="form-select form-select-sm" style="width:auto;min-width:190px;" aria-label="Filtrar operarios por proceso">
          <option value="all">Todos los procesos</option>
          <?php foreach ($procesosList as $pr): ?>
            <option value="<?php echo (int)$pr['id']; ?>"><?php echo e($pr['nombre']); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="table-responsive" style="max-height:320px;overflow-y:auto;">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light"><tr><th>Operario</th><th>Proceso</th><th>Estación y Labor</th><th>Turno / Estado</th><th>Acción</th></tr></thead>
          <tbody id="opPlantaBody">
            <?php foreach ($operarios as $op):
              $opJson = json_encode($op, JSON_UNESCAPED_UNICODE);
              $cump = cumplimiento_operario((int)$op['unidades_realizadas'], (int)$op['unidades_asignadas']);
            ?>
              <tr data-proceso-id="<?php echo (int)$op['proceso_id']; ?>">
                <td>
                  <div class="fw-bold small"><?php echo e($op['nombre']); ?></div>
                  <div class="text-muted" style="font-size:.72rem;"><?php echo e($op['codigo_operario']); ?><?php if (!empty($op['dni'])): ?> · DNI <?php echo e($op['dni']); ?><?php endif; ?></div>
                </td>
                <td class="small fw-semibold"><?php echo e($op['proceso_nombre']); ?></td>
                <td>
                  <div class="small"><?php echo e($op['puesto']); ?></div>
                  <div class="text-muted" style="font-size:.72rem;"><?php echo e($op['maquina_estacion'] ?: ''); ?></div>
                </td>
                <td>
                  <div class="small fw-semibold"><?php echo number_format((int)$op['unidades_realizadas']); ?> / <?php echo number_format((int)$op['unidades_asignadas']); ?> u.</div>
                  <div class="d-flex flex-wrap gap-1 mt-1">
                    <span class="badge <?php echo e($cump['class']); ?>" style="font-size:.66rem;"><?php echo e($cump['label']); ?></span>
                    <span class="tx-tl-badge <?php echo $op['estado']==='En labor'?'is-ok':''; ?>"><?php echo e($op['turno']); ?></span>
                  </div>
                </td>
                <td>
                  <button type="button" class="btn btn-sm app-btn-outline py-0 px-2 btn-edit-operario" data-op="<?php echo e($opJson); ?>">
                    <i class="bi bi-pencil me-1"></i>Editar
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Modal Editar Operario (todos los campos) -->
<div class="modal fade" id="opEditModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <form class="modal-content" id="opEditForm">
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Editar operario</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="editOpId">
        <div class="row g-2 mb-2">
          <?php if ($isPlan): ?>
          <div class="col-md-4">
            <label class="form-label small fw-bold">Proceso</label>
            <select id="editOpProcesoId" class="form-select form-select-sm">
              <?php foreach ($procesosList as $pr): ?>
                <option value="<?php echo (int)$pr['id']; ?>"><?php echo e($pr['nombre']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php endif; ?>
          <div class="<?php echo $isPlan ? 'col-md-5' : 'col-md-6'; ?>">
            <label class="form-label small fw-bold">Nombre completo</label>
            <input id="editOpNombre" class="form-control form-control-sm" required>
          </div>
          <div class="<?php echo $isPlan ? 'col-md-3' : 'col-md-6'; ?>">
            <label class="form-label small fw-bold">Código</label>
            <input id="editOpCodigo" class="form-control form-control-sm" required>
          </div>
        </div>

        <div class="row g-2 mb-2">
          <div class="col-md-3">
            <label class="form-label small fw-bold">Pedido asignado</label>
            <select id="editOpPedidoId" class="form-select form-select-sm">
              <option value="">-- Sin pedido --</option>
              <?php foreach ($pedidosList as $pl): ?>
                <option value="<?php echo (int)$pl['id']; ?>"><?php echo e($pl['codigo']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold">DNI</label>
            <input id="editOpDni" class="form-control form-control-sm" maxlength="8" minlength="8" pattern="\d{8}" inputmode="numeric" oninput="this.value=this.value.replace(/\D/g,'').slice(0,8)" placeholder="8 dígitos">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold">Celular / Teléfono</label>
            <input id="editOpTelefono" class="form-control form-control-sm" maxlength="9" minlength="9" pattern="\d{9}" inputmode="numeric" oninput="this.value=this.value.replace(/\D/g,'').slice(0,9)" placeholder="9 dígitos">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold">Fecha ingreso</label>
            <input id="editOpFechaIngreso" type="date" class="form-control form-control-sm">
          </div>
        </div>

        <div class="row g-2 mb-2">
          <div class="col-md-4">
            <label class="form-label small fw-bold">Labor / Puesto</label>
            <input id="editOpPuesto" class="form-control form-control-sm" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold">Máquina / Estación</label>
            <input id="editOpMaquina" class="form-control form-control-sm">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold">Especialidad</label>
            <input id="editOpEspecialidad" class="form-control form-control-sm">
          </div>
        </div>

        <div class="row g-2 mb-2">
          <div class="col-md-3">
            <label class="form-label small fw-bold">Turno</label>
            <select id="editOpTurno" class="form-select form-select-sm">
              <option value="Mañana">Mañana</option>
              <option value="Tarde">Tarde</option>
              <option value="Noche">Noche</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold">Unid. asignadas</label>
            <input id="editOpUnidades" type="number" min="0" class="form-control form-control-sm" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold">Unid. realizadas</label>
            <input id="editOpRealizadas" type="number" min="0" class="form-control form-control-sm" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold">Estado</label>
            <select id="editOpEstado" class="form-select form-select-sm">
              <option value="En labor">En labor</option>
              <option value="Pausa">Pausa</option>
              <option value="Finalizado">Finalizado</option>
            </select>
          </div>
        </div>
        <div id="editOpMetaPreview" class="small mb-2 fw-semibold"></div>

        <div class="mb-0">
          <label class="form-label small fw-bold">Observaciones</label>
          <input id="editOpObs" class="form-control form-control-sm" maxlength="255">
        </div>
      </div>
      <div class="modal-footer">
        <div id="editOpMsg" class="small me-auto"></div>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn app-btn btn-sm">Guardar cambios</button>
      </div>
    </form>
  </div>
</div>

<script>window.PAGE = 'operarios';</script>
<?php require __DIR__ . '/layout_bottom.php'; ?>
