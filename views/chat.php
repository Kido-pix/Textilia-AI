<?php
$title = 'TEXTILIA AI - Asistente';
$active = 'chat';
$pageHeading = 'Asistente de Procedimientos';
$pageSubtitle = 'Consultas en lenguaje natural respaldadas por fuente y versión';
require __DIR__ . '/layout_top.php';
?>
<div class="row g-4">
  <div class="col-lg-8">
    <div class="card shadow-sm">
      <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <div>
          <h5 class="mb-0">Asistente de consultas operativas</h5>
          <div class="small text-muted">Respuestas basadas en registros. Si no hay sustento, el sistema lo indicará y derivará.</div>
        </div>
        <span class="badge text-bg-success">RF01 · RF04 · RF05</span>
      </div>
      <div class="card-body">
        <div id="chatLog" class="chat-log mb-3">
          <div class="msg msg-bot">
            <div class="msg-body">Hola, <?php echo e($user['nombre']); ?>. Puedo ayudarte a consultar procedimientos, pedidos e incidencias. Escribe tu pregunta.</div>
          </div>
        </div>
        <form id="chatForm" class="d-flex gap-2">
          <input id="chatInput" type="text" class="form-control" placeholder="Ej: ¿Cómo reporto una falla de máquina?" maxlength="500" required>
          <button class="btn btn-primary" type="submit">Enviar</button>
        </form>
        <div class="small text-muted mt-2">Tip: también puedes escribir un código como <code>PED-001</code>.</div>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card mb-3">
      <div class="card-header bg-white fw-semibold">Ejemplos rápidos</div>
      <div class="list-group list-group-flush">
        <?php if ($user['rol'] === 'planeamiento'): ?>
        <button class="list-group-item list-group-item-action sample-q">¿Dónde se encuentra el pedido PED-001?</button>
        <button class="list-group-item list-group-item-action sample-q">¿Qué pedidos están retrasados?</button>
        <button class="list-group-item list-group-item-action sample-q">¿Cuáles están pendientes de ingresar a costura?</button>
        <button class="list-group-item list-group-item-action sample-q">¿Cuántas prendas faltan para terminar PED-001?</button>
        <button class="list-group-item list-group-item-action sample-q">¿Qué áreas tienen mayor cantidad de pedidos pendientes?</button>
        <button class="list-group-item list-group-item-action sample-q">¿Qué pedidos tienen incidencias?</button>
        <?php else: ?>
        <button class="list-group-item list-group-item-action sample-q">¿Cómo reporto una falla de máquina?</button>
        <button class="list-group-item list-group-item-action sample-q">¿Cómo registro un incidente en el sistema?</button>
        <button class="list-group-item list-group-item-action sample-q">¿Qué hago si la cuchilla de corte pierde filo o se traba?</button>
        <button class="list-group-item list-group-item-action sample-q">¿Qué EPP debo usar según mi área de trabajo?</button>
        <button class="list-group-item list-group-item-action sample-q">¿Cómo verifico el molde y la talla antes de cortar un lote?</button>
        <button class="list-group-item list-group-item-action sample-q">¿Qué hago ante un derrame de tinte o químicos?</button>
        <button class="list-group-item list-group-item-action sample-q">¿Qué hago si un pedido llega incompleto o con piezas faltantes?</button>
        <button class="list-group-item list-group-item-action sample-q">PED-001</button>
        <button class="list-group-item list-group-item-action sample-q">Necesito una predicción del clima</button>
        <?php endif; ?>
      </div>
    </div>
    <div class="card">
      <div class="card-body small text-muted">
        <div class="fw-semibold text-dark mb-1">Comportamiento seguro</div>
        <ul class="mb-0 ps-3">
          <li>Solo responde con información registrada.</li>
          <li>Muestra fuente y versión cuando aplica.</li>
          <li>Si no hay sustento, registra y deriva.</li>
        </ul>
      </div>
    </div>
  </div>
</div>

<script>
window.PAGE = 'chat';
</script>
<?php require __DIR__ . '/layout_bottom.php'; ?>
