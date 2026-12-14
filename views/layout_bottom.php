    </main>

    <footer class="tx-footer-banner">
      <div class="tx-footer-left">
        <div class="tx-footer-bulb"><i class="bi bi-lightbulb"></i></div>
        <div>
          <div class="tx-footer-title">Nuestro compromiso</div>
          <div class="tx-footer-sub">Procesos eficientes, información verificada con fuente y versión.</div>
        </div>
      </div>
      <div class="tx-footer-brand">
        <img src="../logo.png" alt="Textil del Valle" class="tx-footer-logo">
        <span>TEXTILIA <small>AI</small></span>
      </div>
    </footer>
  </div>
</div>

<?php if (($active ?? '') !== 'chat'): ?>
<!-- Mini chat lateral de consultas -->
<button type="button" class="tx-mini-fab" id="txMiniChatFab" aria-label="Abrir asistente rápido">
  <i class="bi bi-robot"></i>
  <span>Asistente</span>
</button>

<aside class="tx-mini-chat" id="txMiniChat" data-role="<?php echo e($user['rol']); ?>" aria-label="Asistente rápido TEXTILIA AI">
  <div class="tx-mini-head">
    <div class="d-flex align-items-center gap-2">
      <span class="tx-mini-avatar"><i class="bi bi-robot"></i></span>
      <div>
        <div class="tx-mini-title">TEXTILIA AI</div>
        <div class="tx-mini-sub"><?php echo $user['rol'] === 'operario' ? 'Consultas de incidentes y apoyo' : 'Consulta rápida operativa'; ?></div>
      </div>
    </div>
    <div class="d-flex align-items-center gap-1">
      <a href="chat.php" class="tx-mini-icon-btn" title="Abrir chat completo"><i class="bi bi-arrows-angle-expand"></i></a>
      <button type="button" class="tx-mini-icon-btn" id="txMiniChatMin" title="Minimizar"><i class="bi bi-dash-lg"></i></button>
    </div>
  </div>

  <div class="tx-mini-log" id="miniChatLog">
    <div class="msg msg-bot">
      <div class="msg-body">Hola, <?php echo e($user['nombre']); ?>. <?php echo $user['rol'] === 'operario' ? 'Si ocurre algún incidente o duda en tu proceso, consúltame aquí.' : 'Pregunta sobre procesos, pedidos (ej. <code>PED-008</code>) o incidencias.'; ?></div>
    </div>
  </div>

  <div class="tx-mini-chips">
    <?php if ($user['rol'] === 'operario'): ?>
      <button type="button" class="tx-mini-chip mini-sample-q">¿Cómo registro un incidente?</button>
      <button type="button" class="tx-mini-chip mini-sample-q">¿Qué hago si la cuchilla pierde filo?</button>
      <button type="button" class="tx-mini-chip mini-sample-q">¿Qué EPP debo usar?</button>
      <button type="button" class="tx-mini-chip mini-sample-q">¿Cómo reporto una falla de máquina?</button>
      <button type="button" class="tx-mini-chip mini-sample-q">¿Qué hago si me corto o pincho?</button>
      <button type="button" class="tx-mini-chip mini-sample-q">¿A quién aviso si faltan etiquetas?</button>
    <?php else: ?>
      <button type="button" class="tx-mini-chip mini-sample-q">Procesos Textil del Valle</button>
      <button type="button" class="tx-mini-chip mini-sample-q">PED-008</button>
      <button type="button" class="tx-mini-chip mini-sample-q">Falla de máquina</button>
      <button type="button" class="tx-mini-chip mini-sample-q">Lavandería nitrógeno</button>
    <?php endif; ?>
  </div>

  <form class="tx-mini-form" id="miniChatForm">
    <input type="text" class="form-control form-control-sm" id="miniChatInput" placeholder="Escribe tu consulta..." maxlength="500" required>
    <button type="submit" class="btn btn-sm app-btn px-3" aria-label="Enviar"><i class="bi bi-send-fill"></i></button>
  </form>
</aside>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../public/js/app.js"></script>
</body>
</html>
