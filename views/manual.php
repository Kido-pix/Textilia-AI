<?php
require_once __DIR__ . '/../config/auth.php';
$uRole = require_login();
$rol = $uRole['rol'];
$rolNombre = ucfirst($rol);
$tipoManual = ($rol === 'planeamiento' && ($_GET['tipo'] ?? '') === 'sistema') ? 'sistema' : 'rol';

$title = $tipoManual === 'sistema'
    ? 'TEXTILIA AI - Manual Completo del Sistema'
    : "TEXTILIA AI - Manual de Usuario ({$rolNombre})";
$active = 'manual';
$pageHeading = $tipoManual === 'sistema' ? 'Manual Completo del Sistema' : 'Manual de Usuario';
$pageSubtitle = $tipoManual === 'sistema'
    ? 'Documentación integral de procesos, roles, turnos, pedidos, asistente y base de datos'
    : "Guía de funciones disponibles para el rol {$rolNombre}";
require __DIR__ . '/layout_top.php';

$secciones = [];

if ($tipoManual === 'sistema') {
    $secciones = [
        [
            'icono' => 'bi-cpu-fill',
            'titulo' => '1. Arquitectura y Principios de TEXTILIA AI',
            'resumen' => 'Sistema web operativo para Textil del Valle desarrollado en PHP 8 + MySQL, sin APIs externas ni IA generativa.',
            'pasos' => [
                'Normalización y puntuación determinística: normaliza consultas (minúsculas, sin tildes ni puntuación), descarta palabras vacías y calcula relevancia (pregunta 40, palabras clave 30, sinónimos 20, categoría 10).',
                'Consultas operativas en vivo: el asistente consulta directamente pedidos, rutas, áreas pendientes, retrasos e incidencias en MySQL.',
                'Salida segura: solo responde cuando existe respaldo suficiente; si es ambigua muestra opciones y si no hay información registra y deriva.',
            ],
        ],
        [
            'icono' => 'bi-diagram-3-fill',
            'titulo' => '2. Cadena Productiva de Textil del Valle (11 Etapas)',
            'resumen' => 'Flujo principal de 6 etapas y 5 subprocesos especializados con modalidades propias.',
            'pasos' => [
                '1. Materia Prima (fibras e hilados) → subproceso opcional: Tintorería de Hilos.',
                '2. Tejeduría (modalidades: Circular, Listados, Minijacquard, Rectilíneo, Rec. Jacquard).',
                '3. Tintorería (teñido en lote) → subproceso opcional: Estampado en Tela (Digital: Reactivo, Sublimación).',
                '4. Corte (tendido, tizado y corte) → subprocesos opcionales: Bordado & Transfer y Estampado en Prenda (Serigráfico).',
                '5. Costura (ensamblaje en línea) → subproceso opcional: Lavandería (Tinte para ropa, Core, Nitrógeno).',
                '6. Acabados (vaporizado, planchado, inspección final, etiquetado y empaque).',
            ],
        ],
        [
            'icono' => 'bi-people-fill',
            'titulo' => '3. Roles, Permisos y Responsabilidades',
            'resumen' => 'Segregación de funciones entre Operario, Supervisor y Planeamiento.',
            'pasos' => [
                'Operario: accede únicamente a su proceso asignado, registra sus unidades realizadas (avance/extras), reporta incidentes y consulta al bot asistente.',
                'Supervisor: controla el proceso designado por Planeamiento, verifica pedidos/operarios, agrega/edita operarios de su área (DNI 8 dígitos, celular 9 dígitos), atiende notificaciones de incidentes, gestiona el Banco de Conocimientos y exporta reportes PDF/Excel con logo.',
                'Planeamiento: accede al Dashboard global, controla turnos y metas, crea cuentas de operarios/supervisores, designa supervisores por proceso, registra pedidos con rutas personalizadas y consulta cualquier etapa.',
            ],
        ],
        [
            'icono' => 'bi-clock-fill',
            'titulo' => '4. Control de Turnos Horarios y Calendario',
            'resumen' => 'Gestión de producción en 3 turnos diarios con reinicio automático al cambiar de franja horaria.',
            'pasos' => [
                'Turnos configurados: Mañana (6:00 AM – 2:00 PM), Tarde (2:00 PM – 10:00 PM) y Noche (10:00 PM – 6:00 AM).',
                'Cambio automático por hora: al ingresar en una nueva franja horaria, el sistema activa el turno correspondiente y reinicia a 0% el avance del nuevo turno.',
                'Calendario histórico: permite consultar el rendimiento de días anteriores sin permitir fechas futuras; solo Planeamiento edita la meta de prendas.',
            ],
        ],
        [
            'icono' => 'bi-box-seam-fill',
            'titulo' => '5. Gestión de Pedidos, Rutas Personalizadas y Avance Libre',
            'resumen' => 'Los pedidos transitan libremente por su ruta definida sin pertenecer de forma fija a un área.',
            'pasos' => [
                'Planeamiento registra el código (PED-xxx), cliente, nombre/descripción del producto, cantidad, fechas y selecciona las etapas aplicables en pedido_ruta.',
                'Operarios y supervisores registran unidades realizadas vinculadas al código de pedido.',
                'Al finalizar una etapa, el botón "Siguiente" marca la etapa como terminada y mueve el pedido a la siguiente etapa de su ruta.',
            ],
        ],
        [
            'icono' => 'bi-exclamation-triangle-fill',
            'titulo' => '6. Incidencias, Notificaciones y Reportes',
            'resumen' => 'Trazabilidad completa de problemas en planta y exportación documental.',
            'pasos' => [
                'Cada incidente reportado por un operario genera una notificación automática al supervisor asignado a ese proceso.',
                'Los supervisores ven el detalle completo del incidente y actualizan su estado (Reportado, En atención, Resuelto).',
                'Reportes exportables en PDF (impresión corporativa con logo) y Excel (.xls con logo incrustado).',
            ],
        ],
        [
            'icono' => 'bi-database-fill',
            'titulo' => '7. Estructura de Base de Datos e Integración GitHub',
            'resumen' => 'Separación modular de tablas en MySQL y despliegue continuo.',
            'pasos' => [
                'Tablas principales: usuarios, procesos, pedidos, pedido_ruta, operarios_proceso, turnos_produccion, resumen_turno_dia, avance_turno_proceso, reportes_incidencias, notificaciones, base_conocimientos, consultas y derivaciones.',
                'Integración GitHub: el repositorio Kido-pix/Textilia-AI incluye Dockerfile y flujo de CI (.github/workflows/ci.yml) para validación automática de PHP y SQL.',
            ],
        ],
    ];
} elseif ($rol === 'operario') {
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
  <div class="d-flex flex-wrap align-items-center gap-2">
    <span class="badge tx-badge-soft px-3 py-2">
      <i class="bi bi-person-badge me-1"></i><?php echo $tipoManual === 'sistema' ? 'Manual Completo del Sistema' : "Manual para: {$rolNombre}"; ?>
    </span>
    <?php if ($rol === 'planeamiento'): ?>
      <a href="manual.php" class="btn btn-sm <?php echo $tipoManual === 'rol' ? 'btn-dark' : 'app-btn-outline'; ?>">Manual Planeamiento</a>
      <a href="manual.php?tipo=sistema" class="btn btn-sm <?php echo $tipoManual === 'sistema' ? 'btn-dark' : 'app-btn-outline'; ?>">Manual del Sistema</a>
    <?php endif; ?>
  </div>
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
