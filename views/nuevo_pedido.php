<?php
require_once __DIR__ . '/../config/auth.php';
require_role(['planeamiento']);
$title = 'TEXTILIA AI - Agregar Pedido';
$active = 'nuevo_pedido';
$pageHeading = 'Agregar Pedido / Producto';
$pageSubtitle = 'Registro inicial y definición de ruta de producción personalizada';
require __DIR__ . '/layout_top.php';
require_once __DIR__ . '/../config/conexion.php';

$pdo = db();
$procesosList = $pdo->query('SELECT id, codigo, nombre, tipo FROM procesos WHERE activo=1 ORDER BY orden ASC')->fetchAll();
$ultimos = $pdo->query('SELECT codigo, cliente, nombre_producto, etapa, cantidad_productos, fecha_entrega FROM pedidos ORDER BY id DESC LIMIT 6')->fetchAll();
$nextId = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM pedidos')->fetchColumn();
$codigoSugerido = sprintf('PED-%03d', $nextId);
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <a href="pedidos.php" class="btn btn-sm app-btn-outline"><i class="bi bi-arrow-left me-1"></i>Ver todos los pedidos</a>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="tx-card h-100">
      <div class="tx-card-head mb-2">
        <div class="tx-card-title">
          <span class="tx-head-icon"><i class="bi bi-plus-square-fill"></i></span>
          <span>Registrar nuevo pedido y ruta</span>
        </div>
        <span class="pill">Planeamiento</span>
      </div>
      <form id="nuevoPedidoForm">
        <div class="row g-2 mb-2">
          <div class="col-md-4">
            <label class="form-label small fw-bold">Código de pedido</label>
            <input id="npCodigo" class="form-control form-control-sm" value="<?php echo e($codigoSugerido); ?>" placeholder="Ej: PED-015">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold">Cliente</label>
            <input id="npCliente" class="form-control form-control-sm" placeholder="Ej: Lululemon, Patagonia" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold">Nombre del producto</label>
            <input id="npProducto" class="form-control form-control-sm" placeholder="Ej: Polo Piqué Pima" required>
          </div>
        </div>

        <div class="mb-2">
          <label class="form-label small fw-bold">Descripción del producto</label>
          <input id="npDescProducto" class="form-control form-control-sm" placeholder="Ej: Tejido piqué 100% algodón, cuello rectilíneo y bordado en pecho">
        </div>

        <div class="row g-2 mb-2">
          <div class="col-md-4">
            <label class="form-label small fw-bold">Cantidad programada</label>
            <input id="npCantidad" type="number" min="1" class="form-control form-control-sm" value="1000" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold">Fecha de inicio</label>
            <input id="npFechaInicio" type="date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold">Fecha de entrega</label>
            <input id="npFechaEntrega" type="date" class="form-control form-control-sm" min="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>">
          </div>
        </div>

        <div class="mb-2">
          <label class="form-label small fw-bold">Ubicación inicial</label>
          <input id="npUbicacion" class="form-control form-control-sm" placeholder="Ej: Almacén de hilados / Mesa 1" required>
        </div>

        <div class="mb-3">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
            <label class="form-label small fw-bold mb-0">Ruta de producción personalizada</label>
            <div class="d-flex gap-1">
              <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="btnRutaEstandar">Estándar</button>
              <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="btnRutaTodas">Todas</button>
            </div>
          </div>
          <div class="row g-1 p-2 rounded border bg-light">
            <?php
            $estandarIds = [1, 3, 4, 6, 9, 11];
            foreach ($procesosList as $pr):
              $checked = in_array((int)$pr['id'], $estandarIds, true) ? 'checked' : '';
            ?>
              <div class="col-sm-6 col-md-4">
                <label class="form-check-label small d-flex align-items-center gap-1" style="cursor:pointer;">
                  <input type="checkbox" class="form-check-input np-ruta-chk" value="<?php echo (int)$pr['id']; ?>" <?php echo $checked; ?>>
                  <span><?php echo e($pr['nombre']); ?></span>
                </label>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <button type="submit" class="btn app-btn btn-sm w-100"><i class="bi bi-check-circle-fill me-1"></i>Registrar pedido con ruta</button>
        <div id="npMsg" class="small mt-2"></div>
      </form>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="tx-card h-100">
      <div class="tx-card-head mb-2">
        <div class="tx-card-title">
          <span class="tx-head-icon tx-head-leaf"><i class="bi bi-clock-history"></i></span>
          <span>Últimos pedidos registrados</span>
        </div>
      </div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light"><tr><th>Código</th><th>Producto / Cliente</th><th>Etapa</th><th>Cant.</th></tr></thead>
          <tbody>
            <?php foreach ($ultimos as $u): ?>
              <tr>
                <td class="fw-bold small"><?php echo e($u['codigo']); ?></td>
                <td>
                  <div class="small fw-semibold"><?php echo e($u['nombre_producto'] ?? ''); ?></div>
                  <div class="text-muted" style="font-size:.72rem;"><?php echo e($u['cliente']); ?></div>
                </td>
                <td class="small"><?php echo e($u['etapa']); ?></td>
                <td class="small fw-semibold"><?php echo number_format((int)$u['cantidad_productos']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>window.PAGE = 'nuevo_pedido';</script>
<?php require __DIR__ . '/layout_bottom.php'; ?>
