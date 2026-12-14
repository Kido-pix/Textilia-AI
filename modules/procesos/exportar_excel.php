<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/auth.php';

$user = require_role(['supervisor', 'planeamiento']);
$pdo = db();

$proc = null;
if ($user['rol'] === 'supervisor') {
    $stU = $pdo->prepare('SELECT proceso_id FROM usuarios WHERE id = ? LIMIT 1');
    $stU->execute([$user['id']]);
    $pid = (int)($stU->fetchColumn() ?: ($user['proceso_id'] ?? 0));
    $stP = $pdo->prepare('SELECT * FROM procesos WHERE id = ? LIMIT 1');
    $stP->execute([$pid]);
    $proc = $stP->fetch();
} else {
    $codigo = clean_text((string)($_GET['codigo'] ?? ''));
    if ($codigo !== '') {
        $stP = $pdo->prepare('SELECT * FROM procesos WHERE codigo = ? LIMIT 1');
        $stP->execute([$codigo]);
        $proc = $stP->fetch();
    }
    if (!$proc) {
        $proc = $pdo->query('SELECT * FROM procesos WHERE activo=1 ORDER BY orden ASC LIMIT 1')->fetch();
    }
}

if (!$proc) {
    http_response_code(404);
    exit('Proceso no encontrado.');
}

$stPed = $pdo->prepare('SELECT * FROM pedidos WHERE etapa = ? ORDER BY codigo ASC');
$stPed->execute([$proc['nombre']]);
$pedidos = $stPed->fetchAll();

$stOp = $pdo->prepare('SELECT op.*, ped.codigo AS pedido_codigo FROM operarios_proceso op LEFT JOIN pedidos ped ON ped.id = op.pedido_id WHERE op.proceso_id = ? ORDER BY op.codigo_operario ASC');
$stOp->execute([$proc['id']]);
$operarios = $stOp->fetchAll();

$turnoAct = $pdo->query('SELECT nombre, meta_prendas FROM turnos_produccion WHERE activo=1 LIMIT 1')->fetch();

$logoPath = __DIR__ . '/../../logo.png';
$logoB64 = is_file($logoPath) ? 'data:image/png;base64,' . base64_encode((string)file_get_contents($logoPath)) : '';

$filename = 'reporte_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $proc['codigo']) . '_' . date('Ymd_Hi') . '.xls';
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
echo "\xEF\xBB\xBF";
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta charset="utf-8">
<style>
  body { font-family: Arial, sans-serif; color: #141414; }
  table { border-collapse: collapse; width: 100%; margin-bottom: 16px; }
  th, td { border: 1px solid #d0d7de; padding: 6px 8px; font-size: 12px; text-align: left; }
  th { background: #141414; color: #ffffff; font-weight: bold; }
  .brand-head td { border: 0; border-bottom: 3px solid #ff7a18; padding: 8px 4px; vertical-align: middle; }
  .sec-title { background: #fff4e8; color: #9c4600; font-weight: bold; font-size: 13px; }
</style>
</head>
<body>
  <table>
    <tr class="brand-head">
      <td style="width:90px;">
        <?php if ($logoB64 !== ''): ?>
          <img src="<?php echo $logoB64; ?>" height="48" alt="Textil del Valle">
        <?php endif; ?>
      </td>
      <td colspan="10">
        <div style="font-size:16px;font-weight:bold;color:#141414;">TEXTIL DEL VALLE · TEXTILIA AI</div>
        <div style="font-size:13px;color:#333;">Reporte de Proceso: <strong><?php echo e($proc['nombre']); ?> (<?php echo e($proc['codigo']); ?>)</strong></div>
        <div style="font-size:11px;color:#666;">Responsable: <?php echo e($user['nombre']); ?> (<?php echo e(ucfirst($user['rol'])); ?>) · Turno: <?php echo e($turnoAct ? $turnoAct['nombre'] : 'N/D'); ?> · Fecha: <?php echo date('d/m/Y H:i'); ?></div>
      </td>
    </tr>
  </table>

  <table>
    <tr><td colspan="8" class="sec-title">PEDIDOS EN PROCESO</td></tr>
    <tr>
      <th>Código</th><th>Cliente</th><th>Producto</th><th>Ubicación</th><th>Cantidad</th><th>Avance</th><th>Estado</th><th>Verificado</th>
    </tr>
    <?php foreach ($pedidos as $p): ?>
      <tr>
        <td><?php echo e($p['codigo']); ?></td>
        <td><?php echo e($p['cliente'] ?? ''); ?></td>
        <td><?php echo e($p['nombre_producto'] ?? ''); ?></td>
        <td><?php echo e($p['ubicacion']); ?></td>
        <td><?php echo (int)$p['cantidad_productos']; ?></td>
        <td><?php echo (int)$p['avance']; ?>%</td>
        <td><?php echo e($p['estado']); ?></td>
        <td><?php echo ((int)$p['verificado_supervisor'] === 1) ? 'Sí' : 'Pendiente'; ?></td>
      </tr>
    <?php endforeach; ?>
  </table>

  <table>
    <tr><td colspan="12" class="sec-title">OPERARIOS Y AVANCE POR PEDIDO</td></tr>
    <tr>
      <th>Código</th><th>Nombre</th><th>DNI</th><th>Labor</th><th>Máquina / Estación</th><th>Pedido</th><th>Turno</th><th>Asignadas</th><th>Realizadas</th><th>Cumplimiento</th><th>Estado</th><th>Verificado</th>
    </tr>
    <?php foreach ($operarios as $op): $cump = cumplimiento_operario((int)$op['unidades_realizadas'], (int)$op['unidades_asignadas']); ?>
      <tr>
        <td><?php echo e($op['codigo_operario']); ?></td>
        <td><?php echo e($op['nombre']); ?></td>
        <td><?php echo e($op['dni'] ?? ''); ?></td>
        <td><?php echo e($op['puesto']); ?></td>
        <td><?php echo e($op['maquina_estacion'] ?? ''); ?></td>
        <td><?php echo e($op['pedido_codigo'] ?? 'Sin asignar'); ?></td>
        <td><?php echo e($op['turno']); ?></td>
        <td><?php echo (int)$op['unidades_asignadas']; ?></td>
        <td><?php echo (int)$op['unidades_realizadas']; ?></td>
        <td><?php echo e($cump['label']); ?></td>
        <td><?php echo e($op['estado']); ?></td>
        <td><?php echo ((int)$op['verificado_supervisor'] === 1) ? 'Sí' : 'Pendiente'; ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
</body>
</html>
