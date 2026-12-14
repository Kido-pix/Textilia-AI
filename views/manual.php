<?php
require_once __DIR__ . '/../config/auth.php';
$uRole = require_login();
$rol = $uRole['rol'];
$rolNombre = ucfirst($rol);

$title = "TEXTILIA AI - Manual de Usuario ({$rolNombre})";
$active = 'manual';
$pageHeading = 'Manual de Usuario';
$pageSubtitle = "Guía de funciones disponibles para el rol {$rolNombre}";
require __DIR__ . '/layout_top.php';

$secciones = [];

if ($rol === 'operario') {
    $secciones = [
        [
            'icono' => 'bi-diagram-3-fill',
            'titulo' => '1. Mi Proceso Asignado',
            'resumen' => 'Al iniciar sesión ingresas directamente a tu proceso asignado (por ejemplo, Corte).',
            'pasos' => [
                'Visualiza los pedidos/lotes en tu etapa, la cantidad de productos y tu meta de unidades asignadas.',
                'Revisa el turno en curso y su meta global en la parte superior.',
                'Pulsa el botón "Registrar avance" en tu fila para ingresar las unidades que realizaste; el sistema calculará automáticamente tu porcentaje, si cumpliste la meta (100%) o si realizaste unidades extra.',
            ],
        ],
        [
            'icono' => 'bi-exclamation-triangle-fill',
            'titulo' => '2. Registro de Incidentes',
            'resumen' => 'Permite reportar fallas de máquina, falta de material, riesgos o accidentes en planta.',
            'pasos' => [
                'Ingresa a "Incidencias" en el menú lateral o pulsa "Reportar incidente" desde Mi Proceso.',
                'Selecciona el tipo de incidencia, escribe un título breve, describe lo ocurrido y elige la prioridad (Baja, Media o Alta).',
                'Al enviarlo, el sistema asocia automáticamente tu proceso, te indica el área responsable y envía una notificación inmediata al supervisor de tu área.',
                'En la tabla "Mis incidentes reportados" puedes hacer seguimiento del estado (Reportado, En atención, Resuelto).',
            ],
        ],
        [
            'icono' => 'bi-robot',
            'titulo' => '3. Asistente Virtual (Chat completo y Mini Chat)',
            'resumen' => 'Resuelve dudas operativas basadas en manuales verificados con fuente y versión.',
            'pasos' => [
                'Usa el mini chat lateral en la esquina inferior derecha o entra a "Asistente" en el menú.',
                'Escribe tu consulta en lenguaje natural (ej. "¿Qué hago si la cuchilla pierde filo?" o "¿Qué EPP debo usar?") o usa los botones de ejemplo rápido.',
                'Si no existe respaldo suficiente en la base de conocimientos, el asistente no inventa respuestas y registra la consulta para derivación.',
            ],
        ],
        [
            'icono' => 'bi-clock-history',
            'titulo' => '4. Historial de Consultas',
            'resumen' => 'Consulta el registro de tus preguntas anteriores y las derivaciones generadas.',
            'pasos' => [
                'Entra a "Historial" en el menú lateral para revisar tus consultas previas y su resultado.',
            ],
        ],
    ];
} elseif ($rol === 'supervisor') {
    $secciones = [
        [
            'icono' => 'bi-diagram-3-fill',
            'titulo' => '1. Mi Proceso Designado y Verificación',
            'resumen' => 'Supervisas el proceso productivo que Planificación te haya designado.',
            'pasos' => [
                'En "Mi Proceso" visualizas los productos/lotes y los operarios asignados a tu etapa.',
                'Usa el botón "Verificar / Verificado" para validar el conteo de productos y la labor de cada operario.',
                'Usa "Editar datos del proceso" o el ícono de lápiz en cada fila para actualizar avances, ubicaciones, unidades realizadas y estado.',
            ],
        ],
        [
            'icono' => 'bi-people-fill',
            'titulo' => '2. Gestión de Operarios de mi Área',
            'resumen' => 'Registra y actualiza la información del personal que trabaja en tu proceso.',
            'pasos' => [
                'Ingresa a "Operarios" en el menú lateral.',
                'Completa el formulario "Agregar operario a mi proceso" con nombre, código, DNI, teléfono, labor, máquina/estación, especialidad, turno, unidades asignadas/realizadas y observaciones.',
                'Pulsa "Editar" en cualquier fila de la tabla para modificar todos sus datos y ver la vista previa de cumplimiento o extras.',
            ],
        ],
        [
            'icono' => 'bi-bell-fill',
            'titulo' => '3. Notificaciones de Incidentes',
            'resumen' => 'Recibe alertas en tiempo real cuando un operario de tu proceso reporta un incidente.',
            'pasos' => [
                'El menú izquierdo muestra un contador con tus notificaciones sin leer.',
                'En "Notificaciones", pulsa "Ver detalle" para revisar la descripción completa, prioridad, quién reportó y responsable sugerido.',
                'Cambia el estado del reporte (Reportado, En atención, Resuelto) o marca las alertas como leídas.',
            ],
        ],
        [
            'icono' => 'bi-bar-chart-fill',
            'titulo' => '4. Seguimiento de Pedidos',
            'resumen' => 'Consulta en qué etapa se encuentran las órdenes de producción.',
            'pasos' => [
                'En "Pedidos" busca por código, cliente o proceso y revisa las barras de avance por etapa.',
            ],
        ],
        [
            'icono' => 'bi-gear-fill',
            'titulo' => '5. Banco de Conocimientos (Exclusivo Supervisor)',
            'resumen' => 'Administra las preguntas, respuestas, palabras clave, sinónimos y fuentes que usa el asistente.',
            'pasos' => [
                'Ingresa a "Conocimientos" en el menú lateral para registrar nuevas preguntas con su fuente documental y versión, editar existentes o activar/desactivar registros.',
            ],
        ],
        [
            'icono' => 'bi-robot',
            'titulo' => '6. Asistente, Incidencias e Historial',
            'resumen' => 'Herramientas de consulta y trazabilidad operativa.',
            'pasos' => [
                'Usa el "Asistente" o el mini chat lateral para consultas rápidas, "Incidencias" para ver la matriz de responsables y "Historial" para revisar todas las consultas del sistema.',
            ],
        ],
    ];
} else {
    $secciones = [
        [
            'icono' => 'bi-house-door-fill',
            'titulo' => '1. Dashboard de Producción y Control de Turnos',
            'resumen' => 'Vista global de la planta con control de turnos horarios (Mañana: 6am–2pm, Tarde: 2pm–10pm, Noche: 10pm–6am).',
            'pasos' => [
                'El turno activo cambia automáticamente según la hora del día y reinicia a 0% el avance del nuevo turno.',
                'Usa el selector de fecha (calendario) para consultar el avance histórico de días anteriores (no permite fechas futuras).',
                'Pulsa "Ver turno" en Mañana, Tarde o Noche para comparar sus prendas realizadas y el gráfico "Avance por Proceso" de ese turno.',
                'Usa "Editar meta" (exclusivo de Planeamiento) para ajustar la meta de prendas de cada turno en el día actual.',
            ],
        ],
        [
            'icono' => 'bi-diagram-3-fill',
            'titulo' => '2. Control de Procesos y Designación de Supervisores',
            'resumen' => 'Acceso completo a los 11 procesos y subprocesos de Textil del Valle.',
            'pasos' => [
                'Haz clic en cualquier etapa del flujo "Proceso Productivo" o usa el selector superior en "Procesos".',
                'Selecciona un supervisor y pulsa "Designar supervisor" para asignarle el proceso que tendrá a su cargo.',
                'Edita los datos de cada proceso, pedido u operario y verifica los conteos.',
            ],
        ],
        [
            'icono' => 'bi-plus-square-fill',
            'titulo' => '3. Registro y Seguimiento de Pedidos',
            'resumen' => 'Planeamiento es el responsable de registrar inicialmente los pedidos/productos en planta.',
            'pasos' => [
                'Ingresa a "Agregar pedido" en el menú izquierdo para registrar código (PED-xxx), cliente, proceso inicial, ubicación, cantidad de prendas y fecha de entrega.',
                'En "Pedidos" visualiza la tabla con barras de progreso por etapa (Mat. Prima, Tejeduría, Tintorería, Corte, Costura, Acabados) y busca por código, cliente o proceso.',
            ],
        ],
        [
            'icono' => 'bi-people-fill',
            'titulo' => '4. Operarios y Creación de Cuentas',
            'resumen' => 'Administra el personal en planta y crea las cuentas de acceso.',
            'pasos' => [
                'En "Operarios", usa "Crear cuenta (Operario / Supervisor)" para dar de alta usuarios con su rol y proceso asignado.',
                'Registra o edita operarios en cualquier proceso y usa el filtro por proceso en la tabla "Operarios en planta".',
            ],
        ],
        [
            'icono' => 'bi-robot',
            'titulo' => '5. Asistente, Incidencias e Historial',
            'resumen' => 'Consulta procedimientos, reportes de incidencias y trazabilidad completa.',
            'pasos' => [
                'Consulta procedimientos o pedidos desde "Asistente" / mini chat, revisa los reportes de planta en "Incidencias" y audita las consultas y derivaciones en "Historial".',
            ],
        ],
    ];
}
?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 no-print">
  <span class="badge tx-badge-soft px-3 py-2">
    <i class="bi bi-person-badge me-1"></i>Manual personalizado para: <strong><?php echo e($rolNombre); ?></strong>
  </span>
  <button type="button" class="btn app-btn btn-sm" onclick="window.print()">
    <i class="bi bi-file-earmark-pdf-fill me-1"></i>Exportar a PDF
  </button>
</div>

<!-- Cabecera visible al imprimir en PDF -->
<div class="tx-print-header d-none d-print-block mb-3 pb-2 border-bottom">
  <div class="d-flex justify-content-between align-items-center">
    <div class="d-flex align-items-center gap-3">
      <img src="../logo.png" alt="Logo Textil del Valle" style="height:48px;width:auto;object-fit:contain;">
      <div>
        <h2 class="h4 fw-bold mb-0">TEXTILIA AI · Manual de Usuario</h2>
        <div class="small text-muted">Textil del Valle · Rol: <?php echo e($rolNombre); ?> · Usuario: <?php echo e($user['nombre']); ?></div>
      </div>
    </div>
    <div class="small text-muted">Fecha: <?php echo date('d/m/Y H:i'); ?></div>
  </div>
</div>

<div class="row g-3">
  <?php foreach ($secciones as $sec): ?>
    <div class="col-12">
      <div class="tx-card tx-manual-card">
        <div class="tx-card-head mb-2">
          <div class="tx-card-title">
            <span class="tx-head-icon"><i class="bi <?php echo e($sec['icono']); ?>"></i></span>
            <span><?php echo e($sec['titulo']); ?></span>
          </div>
        </div>
        <p class="small text-muted mb-2"><?php echo e($sec['resumen']); ?></p>
        <ul class="small mb-0 ps-3">
          <?php foreach ($sec['pasos'] as $paso): ?>
            <li class="mb-1"><?php echo e($paso); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<script>window.PAGE = 'manual';</script>
<?php require __DIR__ . '/layout_bottom.php'; ?>
