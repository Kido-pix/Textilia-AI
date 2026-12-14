<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
$user = require_login();
$active = $active ?? '';
$pageHeading = $pageHeading ?? 'Dashboard de Producción';
$pageSubtitle = $pageSubtitle ?? 'Control, eficiencia y trazabilidad en cada proceso';
function nav_active(string $name, string $active): string { return $name === $active ? 'active' : ''; }
$rolLabel = ucfirst($user['rol']);
$mesesEs = [1=>'Ene.',2=>'Feb.',3=>'Mar.',4=>'Abr.',5=>'May.',6=>'Jun.',7=>'Jul.',8=>'Ago.',9=>'Sep.',10=>'Oct.',11=>'Nov.',12=>'Dic.'];
$fechaHoy = date('d') . ' ' . $mesesEs[(int)date('n')] . ' ' . date('Y') . ' | ' . date('h:i A');
$unreadNotifCount = 0;
if ($user['rol'] === 'supervisor') {
    require_once __DIR__ . '/../config/conexion.php';
    $stN = db()->prepare('SELECT COUNT(*) FROM notificaciones WHERE usuario_destino_id = ? AND leida = 0');
    $stN->execute([$user['id']]);
    $unreadNotifCount = (int)$stN->fetchColumn();
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo e($title ?? 'TEXTILIA AI'); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="../public/css/app.css" rel="stylesheet">
</head>
<body class="app-page tx-shell-body">
<div class="tx-shell">
  <aside class="tx-sidebar" id="txSidebar">
    <div class="tx-sidebar-top">
      <a href="<?php echo $user['rol'] === 'planeamiento' ? 'dashboard.php' : 'proceso.php'; ?>" class="tx-brand text-decoration-none">
        <div class="tx-brand-mark">
          <img src="../logo.png" alt="Textil del Valle" class="tx-brand-logo">
        </div>
        <div>
          <div class="tx-brand-title">TEXTILIA <span>AI</span></div>
          <div class="tx-brand-sub">Asistente Inteligente</div>
        </div>
      </a>
      <button class="btn btn-sm tx-sidebar-close d-lg-none" type="button" id="txSidebarClose" aria-label="Cerrar menú">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>

    <nav class="tx-nav" aria-label="Menú principal">
      <?php if ($user['rol'] === 'operario'): ?>
      <a class="tx-nav-link <?php echo nav_active('procesos', $active); ?>" href="proceso.php">
        <i class="bi bi-diagram-3-fill"></i><span>Mi Proceso</span>
      </a>
      <a class="tx-nav-link <?php echo nav_active('chat', $active); ?>" href="chat.php">
        <i class="bi bi-chat-square-text-fill"></i><span>Asistente</span>
      </a>
      <a class="tx-nav-link <?php echo nav_active('incidencias', $active); ?>" href="incidencias.php">
        <i class="bi bi-exclamation-triangle-fill"></i><span>Incidencias</span>
      </a>
      <a class="tx-nav-link <?php echo nav_active('historial', $active); ?>" href="historial.php">
        <i class="bi bi-file-earmark-text-fill"></i><span>Historial</span>
      </a>
      <a class="tx-nav-link <?php echo nav_active('manual', $active); ?>" href="manual.php">
        <i class="bi bi-book-fill"></i><span>Manual</span>
      </a>
      <?php elseif ($user['rol'] === 'supervisor'): ?>
      <a class="tx-nav-link <?php echo nav_active('procesos', $active); ?>" href="proceso.php">
        <i class="bi bi-diagram-3-fill"></i><span>Mi Proceso</span>
      </a>
      <a class="tx-nav-link <?php echo nav_active('operarios', $active); ?>" href="operarios.php">
        <i class="bi bi-people-fill"></i><span>Operarios</span>
      </a>
      <a class="tx-nav-link <?php echo nav_active('pedidos', $active); ?>" href="pedidos.php">
        <i class="bi bi-bar-chart-fill"></i><span>Pedidos</span>
      </a>
      <a class="tx-nav-link <?php echo nav_active('notificaciones', $active); ?>" href="notificaciones.php">
        <i class="bi bi-bell-fill"></i><span>Notificaciones</span>
        <?php if ($unreadNotifCount > 0): ?>
          <span class="badge rounded-pill bg-light text-dark ms-auto"><?php echo $unreadNotifCount; ?></span>
        <?php endif; ?>
      </a>
      <a class="tx-nav-link <?php echo nav_active('chat', $active); ?>" href="chat.php">
        <i class="bi bi-chat-square-text-fill"></i><span>Asistente</span>
      </a>
      <a class="tx-nav-link <?php echo nav_active('incidencias', $active); ?>" href="incidencias.php">
        <i class="bi bi-exclamation-triangle-fill"></i><span>Incidencias</span>
      </a>
      <a class="tx-nav-link <?php echo nav_active('historial', $active); ?>" href="historial.php">
        <i class="bi bi-file-earmark-text-fill"></i><span>Historial</span>
      </a>
      <a class="tx-nav-link <?php echo nav_active('conocimientos', $active); ?>" href="conocimientos.php">
        <i class="bi bi-gear-fill"></i><span>Conocimientos</span>
      </a>
      <a class="tx-nav-link <?php echo nav_active('manual', $active); ?>" href="manual.php">
        <i class="bi bi-book-fill"></i><span>Manual</span>
      </a>
      <?php else: ?>
      <a class="tx-nav-link <?php echo nav_active('dashboard', $active); ?>" href="dashboard.php">
        <i class="bi bi-house-door-fill"></i><span>Dashboard</span>
      </a>
      <a class="tx-nav-link <?php echo nav_active('procesos', $active); ?>" href="proceso.php">
        <i class="bi bi-diagram-3-fill"></i><span>Procesos</span>
      </a>
      <a class="tx-nav-link <?php echo nav_active('operarios', $active); ?>" href="operarios.php">
        <i class="bi bi-people-fill"></i><span>Operarios</span>
      </a>
      <a class="tx-nav-link <?php echo nav_active('chat', $active); ?>" href="chat.php">
        <i class="bi bi-chat-square-text-fill"></i><span>Asistente</span>
      </a>
      <a class="tx-nav-link <?php echo nav_active('pedidos', $active); ?>" href="pedidos.php">
        <i class="bi bi-bar-chart-fill"></i><span>Pedidos</span>
      </a>
      <a class="tx-nav-link <?php echo nav_active('nuevo_pedido', $active); ?>" href="nuevo_pedido.php">
        <i class="bi bi-plus-square-fill"></i><span>Agregar pedido</span>
      </a>
      <a class="tx-nav-link <?php echo nav_active('incidencias', $active); ?>" href="incidencias.php">
        <i class="bi bi-exclamation-triangle-fill"></i><span>Incidencias</span>
      </a>
      <a class="tx-nav-link <?php echo nav_active('historial', $active); ?>" href="historial.php">
        <i class="bi bi-file-earmark-text-fill"></i><span>Historial</span>
      </a>
      <a class="tx-nav-link <?php echo nav_active('manual', $active); ?>" href="manual.php">
        <i class="bi bi-book-fill"></i><span>Manual</span>
      </a>
      <?php endif; ?>
    </nav>

    <div class="tx-sidebar-promo mt-auto">
      <div class="tx-promo-leaf"><i class="bi bi-leaf-fill"></i></div>
      <div class="tx-promo-title">Moda más sostenible</div>
      <div class="tx-promo-sub">para un mejor futuro</div>
    </div>

    <div class="tx-sidebar-footer">
      <a class="tx-logout-link" href="../logout.php">
        <i class="bi bi-box-arrow-left"></i><span>Cerrar sesión</span>
      </a>
    </div>
  </aside>

  <div class="tx-sidebar-backdrop d-lg-none" id="txSidebarBackdrop"></div>

  <div class="tx-main-wrap">
    <header class="tx-topbar">
      <div class="d-flex align-items-center gap-3">
        <button class="btn tx-menu-btn d-lg-none" type="button" id="txSidebarOpen" aria-label="Abrir menú">
          <i class="bi bi-list"></i>
        </button>
        <div>
          <h1 class="tx-page-title mb-0"><?php echo e($pageHeading); ?></h1>
          <p class="tx-page-sub mb-0"><?php echo e($pageSubtitle); ?></p>
        </div>
      </div>

      <div class="tx-topbar-right">
        <div class="tx-top-pill d-none d-md-inline-flex">
          <i class="bi bi-calendar3"></i>
          <span><?php echo e($fechaHoy); ?></span>
        </div>
        <div class="dropdown">
          <button class="tx-user-pill dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="tx-user-avatar"><i class="bi bi-person-fill"></i></span>
            <span class="d-none d-sm-inline"><?php echo e($rolLabel); ?></span>
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow-sm">
            <li class="px-3 py-2 small">
              <div class="fw-bold text-dark"><?php echo e($user['nombre']); ?></div>
              <div class="text-muted">Usuario: <?php echo e($user['usuario']); ?> · <?php echo e($rolLabel); ?></div>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="../logout.php"><i class="bi bi-box-arrow-right me-2"></i>Salir</a></li>
          </ul>
        </div>
      </div>
    </header>

    <main class="tx-content">
