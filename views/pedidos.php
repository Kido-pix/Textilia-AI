<?php
require_once __DIR__ . '/../config/auth.php';
$uCheck = require_login();
if ($uCheck['rol'] === 'operario') {
    header('Location: proceso.php');
    exit;
}
$title = 'TEXTILIA AI - Pedidos';
$active = 'pedidos';
$pageHeading = 'Seguimiento de Pedidos';
$pageSubtitle = 'Código de pedido, cliente, proceso actual y avance por etapas';
require __DIR__ . '/layout_top.php';
require_once __DIR__ . '/../config/conexion.php';

$pdo = db();
$rows = $pdo->query('SELECT ped.*, pr.orden AS proc_orden, pr.codigo AS proc_codigo
    FROM pedidos ped
    LEFT JOIN procesos pr ON pr.nombre = ped.etapa
    ORDER BY ped.codigo ASC')->fetchAll();

$etapasBarra = [
    ['nombre' => 'Mat. Prima',  'orden' => 1],
    ['nombre' => 'Tejeduría',   'orden' => 3],
    ['nombre' => 'Tintorería',  'orden' => 4],
    ['nombre' => 'Corte',       'orden' => 6],
    ['nombre' => 'Costura',     'orden' => 9],
    ['nombre' => 'Acabados',    'orden' => 11],
];
$isPlan = ($user['rol'] === 'planeamiento');
?>

<section class="tx-card mb-3">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
    <form id="pedidoForm" class="d-flex flex-grow-1 gap-2" style="max-width:560px;">
      <input id="codigoPedido" class="form-control form-control-sm" placeholder="Buscar por código (PED-001), cliente (Lacoste) o proceso (Corte)..." maxlength="60" required>
      <button class="btn app-btn btn-sm px-3" type="submit"><i class="bi bi-search me-1"></i>Buscar</button>
    </form>
    <div class="d-flex align-items-center gap-2">
      <input id="filterPedidoTabla" class="form-control form-control-sm" style="width:auto;min-width:170px;" placeholder="Filtrar tabla...">
      <?php if ($isPlan): ?>
        <a href="nuevo_pedido.php" class="btn app-btn btn-sm"><i class="bi bi-plus-lg me-1"></i>Agregar pedido</a>
      <?php endif; ?>
    </div>
  </div>
  <div id="pedidoResult" class="mt-3 d-none"></div>
</section>

<section class="tx-card">
  <div class="tx-card-head mb-2">
    <div class="tx-card-title">
      <span class="tx-head-icon tx-head-leaf"><i class="bi bi-box-seam-fill"></i></span>
      <span>Pedidos en planta</span>
    </div>
    <span class="pill"><?php echo count($rows); ?> pedidos</span>
  </div>
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Pedido</th>
          <th>Cliente / Ubicación</th>
          <th>Cant.</th>
          <th>Proceso actual</th>
          <?php foreach ($etapasBarra as $eb): ?>
            <th class="text-center" style="min-width:84px;"><?php echo e($eb['nombre']); ?></th>
          <?php endforeach; ?>
          <th class="text-end">Detalle</th>
        </tr>
      </thead>
      <tbody id="pedidosListBody">
        <?php foreach ($rows as $r):
          $ordenActual = (int)($r['proc_orden'] ?? 0);
          if ($r['etapa'] === 'Empaque' || $r['estado'] === 'Completado') $ordenActual = 12;
          elseif ($r['etapa'] === 'Control de calidad') $ordenActual = 10;
          elseif ($r['etapa'] === 'Habilitado') $ordenActual = 2;
          $avanceActual = (int)$r['avance'];
        ?>
          <tr data-search="<?php echo e(mb_strtolower($r['codigo'] . ' ' . ($r['cliente'] ?? '') . ' ' . $r['etapa'] . ' ' . $r['ubicacion'])); ?>">
            <td class="fw-bold">
              <?php echo e($r['codigo']); ?>
              <?php if (!empty($r['fecha_entrega']) && $r['fecha_entrega'] < date('Y-m-d') && $r['estado'] !== 'Completado'): ?>
                <div><span class="badge bg-danger text-white" style="font-size:.65rem;">Retrasado</span></div>
              <?php elseif ($r['estado'] === 'Pausado'): ?>
                <div><span class="badge bg-warning text-dark" style="font-size:.65rem;">Detenido</span></div>
              <?php endif; ?>
            </td>
            <td>
              <div class="fw-semibold small text-dark"><?php echo e($r['nombre_producto'] ?? 'Prenda Textil'); ?></div>
              <div class="text-muted" style="font-size:.72rem;">
                <?php echo e($r['cliente'] ?? 'Textil del Valle'); ?> · <?php echo e($r['ubicacion']); ?>
                <?php if (!empty($r['fecha_entrega'])): ?> · Entr: <?php echo e(date('d/m', strtotime($r['fecha_entrega']))); ?><?php endif; ?>
              </div>
            </td>
            <td class="small fw-semibold"><?php echo number_format((int)$r['cantidad_productos']); ?></td>
            <td><span class="badge tx-badge-soft"><?php echo e($r['etapa']); ?></span></td>
            <?php foreach ($etapasBarra as $eb):
              $eo = $eb['orden'];
              if ($ordenActual > $eo) {
                  $pct = 100;
                  $barColor = '#198754';
              } elseif ($ordenActual === $eo || ($eo === 11 && $ordenActual >= 11)) {
                  $pct = $avanceActual;
                  $barColor = $pct >= 100 ? '#198754' : '#ff7a18';
              } else {
                  $pct = 0;
                  $barColor = '#dee2e6';
              }
            ?>
              <td>
                <div class="progress" style="height:8px;background:#e9ecef;">
                  <div class="progress-bar" style="width:<?php echo $pct; ?>%;background:<?php echo $barColor; ?>;"></div>
                </div>
                <div class="text-center text-muted" style="font-size:.66rem;margin-top:2px;"><?php echo $pct; ?>%</div>
              </td>
            <?php endforeach; ?>
            <td class="text-end">
              <button type="button" class="btn btn-sm app-btn-outline py-0 px-2 pedido-quick" data-code="<?php echo e($r['codigo']); ?>" title="Ver detalle">
                <i class="bi bi-search"></i>
              </button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<script>window.PAGE='pedidos';</script>
<?php require __DIR__ . '/layout_bottom.php'; ?>
