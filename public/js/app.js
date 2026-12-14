(() => {
  const $ = (s, ctx=document) => ctx.querySelector(s);
  const $$ = (s, ctx=document) => Array.from(ctx.querySelectorAll(s));

  // SIDEBAR MOVIL
  const sidebar = $('#txSidebar');
  const openBtn = $('#txSidebarOpen');
  const closeBtn = $('#txSidebarClose');
  const backdrop = $('#txSidebarBackdrop');
  if (sidebar) {
    const closeMenu = () => sidebar.classList.remove('is-open');
    if (openBtn) openBtn.addEventListener('click', () => sidebar.classList.add('is-open'));
    if (closeBtn) closeBtn.addEventListener('click', closeMenu);
    if (backdrop) backdrop.addEventListener('click', closeMenu);
  }

  // LOGIN
  if (window.PAGE === 'login') {
    const toggle = $('#togglePassword');
    const pass = $('#passwordField');
    const icon = $('#togglePasswordIcon');
    if (toggle && pass) {
      toggle.addEventListener('click', () => {
        const show = pass.type === 'password';
        pass.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
        if (icon) icon.textContent = show ? '🙈' : '👁️';
        const text = $('#togglePasswordText');
        if (text) text.textContent = show ? 'Ocultar' : 'Ver';
      });
    }
    const form = $('#loginForm');
    if (form) {
      form.addEventListener('submit', () => {
        const btn = $('#loginSubmit');
        if (btn) {
          btn.disabled = true;
          btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Ingresando...';
        }
      });
    }

    const zone = $('#heroChips');
    if (zone) {
      let active = null;
      let offsetX = 0;
      let offsetY = 0;

      $$('.hero-chip', zone).forEach(chip => {
        chip.setAttribute('draggable', 'true');

        chip.addEventListener('dragstart', (e) => {
          active = chip;
          chip.classList.add('dragging');
          const rect = chip.getBoundingClientRect();
          offsetX = e.clientX - rect.left;
          offsetY = e.clientY - rect.top;
          e.dataTransfer.effectAllowed = 'move';
          e.dataTransfer.setData('text/plain', chip.textContent.trim());
        });

        chip.addEventListener('dragend', () => {
          if (active) active.classList.remove('dragging');
          active = null;
        });
      });

      zone.addEventListener('dragover', (e) => {
        e.preventDefault();
        if (!active) return;
        const rect = zone.getBoundingClientRect();
        const x = e.clientX - rect.left - offsetX;
        const y = e.clientY - rect.top - offsetY;
        active.style.left = Math.max(0, Math.min(x, rect.width - active.offsetWidth)) + 'px';
        active.style.top = Math.max(0, Math.min(y, rect.height - active.offsetHeight)) + 'px';
      });

      zone.addEventListener('drop', (e) => e.preventDefault());
    }
  }


  async function api(url, options={}) {
    const res = await fetch(url, {
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', ...(options.headers||{}) },
      credentials: 'same-origin',
      ...options,
    });
    const text = await res.text();
    let data;
    try { data = JSON.parse(text); } catch { throw new Error('Respuesta inválida del servidor.'); }
    if (!res.ok || data.ok === false) throw new Error(data.error || 'Error en la solicitud.');
    return data;
  }

  function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
  }

  function addMsg(kind, html) {
    const log = $('#chatLog');
    const wrap = document.createElement('div');
    wrap.className = `msg ${kind === 'user' ? 'msg-user' : 'msg-bot'}`;
    wrap.innerHTML = `<div class="msg-body">${html}</div>`;
    log.appendChild(wrap);
    log.scrollTop = log.scrollHeight;
  }

  function renderBotResponse(data) {
    let html = `<div>${escapeHtml(data.respuesta || '')}</div>`;
    if (data.fuente) {
      const f = data.fuente;
      html += `<div class="source-box"><strong>Fuente:</strong> ${escapeHtml(f.documento || 'N/D')}`
        + (f.referencia ? ` (${escapeHtml(f.referencia)})` : '')
        + ` · <strong>Versión:</strong> ${escapeHtml(f.version || 'N/D')}`
        + ` · <strong>Fecha:</strong> ${escapeHtml(String(f.fecha || '').slice(0,19).replace('T',' '))}</div>`;
    }
    if (data.derivar_a) {
      html += `<div class="source-box"><strong>Derivar a:</strong> ${escapeHtml(data.derivar_a.rol)} (${escapeHtml(data.derivar_a.area)})</div>`;
    }
    if (Array.isArray(data.opciones) && data.opciones.length) {
      html += `<div class="source-box"><strong>Opciones relacionadas:</strong><ul class="mb-0 ps-3">`
        + data.opciones.map(o => `<li><button type="button" class="btn btn-link btn-sm p-0 sample-q">${escapeHtml(o.pregunta)}</button></li>`).join('')
        + `</ul></div>`;
    }
    if (data.resultado === 'no_encontrado') {
      html += `<div class="msg-meta">Consulta registrada para revisión.</div>`;
    }
    return html;
  }

  async function handleChatSubmit(text) {
    const q = (text ?? $('#chatInput').value).trim();
    if (!q) return;
    addMsg('user', escapeHtml(q));
    $('#chatInput').value = '';
    try {
      const data = await api('../modules/asistente/buscar.php', { method: 'POST', body: JSON.stringify({ pregunta: q }) });
      addMsg('bot', renderBotResponse(data));
      bindSampleButtons();
    } catch (e) {
      addMsg('bot', `<span class="text-danger">${escapeHtml(e.message)}</span>`);
    }
  }

  function bindSampleButtons() {
    $$('.sample-q').forEach(btn => {
      if (btn.dataset.bound) return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', () => {
        const text = btn.textContent.trim();
        if (window.PAGE === 'chat') { $('#chatInput').value = text; handleChatSubmit(text); }
        else if ($('#txMiniChat')) { openMiniChat(); handleMiniChatSubmit(text); }
        else { window.location.href = 'chat.php'; }
      });
    });
  }

  // NOTIFICACIONES
  if (window.PAGE === 'notificaciones') {
    const btnAll = $('#btnReadAllNotif');
    if (btnAll) {
      btnAll.addEventListener('click', async () => {
        await api('../modules/notificaciones/gestionar.php', { method: 'POST', body: JSON.stringify({ accion: 'leer_todas' }) });
        window.location.reload();
      });
    }
    $$('.btn-read-notif').forEach(btn => {
      btn.addEventListener('click', async () => {
        await api('../modules/notificaciones/gestionar.php', { method: 'POST', body: JSON.stringify({ accion: 'leer', id: Number(btn.dataset.id) }) });
        window.location.reload();
      });
    });
    $$('.notif-estado-sel').forEach(sel => {
      sel.addEventListener('change', async () => {
        await api('../modules/notificaciones/gestionar.php', {
          method: 'POST',
          body: JSON.stringify({
            accion: 'estado_reporte',
            notif_id: Number(sel.dataset.notifId),
            reporte_id: Number(sel.dataset.reporteId),
            estado: sel.value
          })
        });
        window.location.reload();
      });
    });

    const ndModalEl = $('#notifDetailModal');
    if (ndModalEl && window.bootstrap) {
      const ndModal = new bootstrap.Modal(ndModalEl);
      const ndMarkBtn = $('#ndMarkReadBtn');
      let currentNotifId = 0;

      $$('.btn-notif-detail').forEach(btn => {
        btn.addEventListener('click', () => {
          const d = JSON.parse(btn.dataset.detail || '{}');
          currentNotifId = Number(d.id || 0);
          $('#ndTitulo').textContent = d.titulo || 'Detalle del incidente';
          $('#ndBody').innerHTML = `
            <div class="d-flex flex-wrap gap-2 mb-2">
              <span class="badge text-bg-${d.prioridad==='alta'?'danger':(d.prioridad==='media'?'warning':'secondary')}">Prioridad: ${escapeHtml(d.prioridad)}</span>
              <span class="badge tx-badge-soft">Estado: ${escapeHtml(d.estado)}</span>
              <span class="pill">${escapeHtml(d.proceso)}</span>
            </div>
            <p class="small mb-3">${escapeHtml(d.descripcion || '')}</p>
            <div class="p-2 rounded bg-light border small">
              <div><strong>Tipo:</strong> ${escapeHtml(d.tipo_incidencia)}</div>
              <div><strong>Reportado por:</strong> ${escapeHtml(d.reportado_por)} (@${escapeHtml(d.usuario_reporta || '')})</div>
              <div><strong>Fecha del reporte:</strong> ${escapeHtml(d.fecha_reporte || '')}</div>
              <div><strong>Responsable sugerido:</strong> ${escapeHtml(d.rol_responsable)} (${escapeHtml(d.area_responsable)})${d.contacto_responsable ? ' · ' + escapeHtml(d.contacto_responsable) : ''}</div>
            </div>`;
          if (ndMarkBtn) {
            ndMarkBtn.classList.toggle('d-none', Number(d.leida) === 1);
          }
          ndModal.show();
        });
      });

      if (ndMarkBtn) {
        ndMarkBtn.addEventListener('click', async () => {
          if (!currentNotifId) return;
          await api('../modules/notificaciones/gestionar.php', { method: 'POST', body: JSON.stringify({ accion: 'leer', id: currentNotifId }) });
          window.location.reload();
        });
      }
    }
  }

  // DASHBOARD (metas de turno - solo planeamiento)
  if (window.PAGE === 'dashboard') {
    const tmModalEl = $('#turnoMetaModal');
    const tmForm = $('#turnoMetaForm');
    if (tmModalEl && tmForm && window.bootstrap) {
      const tmModal = new bootstrap.Modal(tmModalEl);
      $$('.btn-edit-meta').forEach(btn => {
        btn.addEventListener('click', () => {
          $('#tmId').value = btn.dataset.id || '';
          $('#tmTitle').textContent = 'Meta turno ' + (btn.dataset.nombre || '');
          $('#tmMeta').value = btn.dataset.meta || 0;
          $('#tmMsg').textContent = '';
          tmModal.show();
        });
      });
      tmForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
          await api('../modules/turnos/gestionar.php', {
            method: 'POST',
            body: JSON.stringify({ accion: 'editar_meta', id: Number($('#tmId').value), meta_prendas: Number($('#tmMeta').value) })
          });
          window.location.reload();
        } catch (err) {
          $('#tmMsg').textContent = err.message;
          $('#tmMsg').className = 'small mt-2 text-danger';
        }
      });
    }
  }

  // OPERARIOS Y PERSONAL
  if (window.PAGE === 'operarios') {
    const filterSel = $('#filterOpProceso');
    const plantaBody = $('#opPlantaBody');
    const plantaCount = $('#opPlantaCount');
    if (filterSel && plantaBody) {
      filterSel.addEventListener('change', () => {
        const val = filterSel.value;
        let vis = 0;
        $$('tr[data-proceso-id]', plantaBody).forEach(tr => {
          const show = (val === 'all' || tr.dataset.procesoId === val);
          tr.style.display = show ? '' : 'none';
          if (show) vis++;
        });
        if (plantaCount) plantaCount.textContent = `${vis} registros`;
      });
    }

    const addForm = $('#addOperarioForm');
    const addMsg = $('#addOpMsg');
    if (addForm) {
      addForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        addMsg.textContent = 'Guardando...';
        addMsg.className = 'small mt-2 text-muted';
        try {
          const payload = {
            proceso_id: $('#opProcesoId') ? Number($('#opProcesoId').value) : null,
            pedido_id: $('#opPedidoId') && $('#opPedidoId').value ? Number($('#opPedidoId').value) : null,
            nombre: $('#opNombre').value.trim(),
            codigo_operario: $('#opCodigo').value.trim(),
            dni: $('#opDni').value.trim(),
            telefono: $('#opTelefono').value.trim(),
            puesto: $('#opPuesto').value.trim(),
            maquina_estacion: $('#opMaquina').value.trim(),
            especialidad: $('#opEspecialidad').value.trim(),
            turno: $('#opTurno').value,
            fecha_ingreso: $('#opFechaIngreso').value,
            unidades_asignadas: Number($('#opUnidades').value || 0),
            unidades_realizadas: Number($('#opRealizadas') ? $('#opRealizadas').value || 0 : 0),
            estado: $('#opEstado').value,
            observaciones: $('#opObs').value.trim(),
          };
          const res = await api('../modules/operarios/agregar.php', { method: 'POST', body: JSON.stringify(payload) });
          addMsg.textContent = res.mensaje + ' (' + res.codigo_operario + ')';
          addMsg.className = 'small mt-2 text-success fw-semibold';
          setTimeout(() => window.location.reload(), 600);
        } catch (err) {
          addMsg.textContent = err.message;
          addMsg.className = 'small mt-2 text-danger';
        }
      });
    }

    const opEditModalEl = $('#opEditModal');
    const opEditForm = $('#opEditForm');
    if (opEditModalEl && opEditForm && window.bootstrap) {
      const opModal = new bootstrap.Modal(opEditModalEl);
      function updateMetaPreview() {
        const prev = $('#editOpMetaPreview');
        if (!prev) return;
        const asig = Number($('#editOpUnidades').value || 0);
        const real = Number($('#editOpRealizadas').value || 0);
        if (asig > 0 && real === asig) {
          prev.textContent = `Estado de meta: Meta cumplida (100% de ${asig} u.)`;
          prev.className = 'small mb-2 fw-semibold text-success';
        } else if (real > asig) {
          prev.textContent = `Estado de meta: Con extras (+${real - asig} u. sobre la meta de ${asig} u.)`;
          prev.className = 'small mb-2 fw-semibold text-primary';
        } else {
          const faltan = Math.max(0, asig - real);
          prev.textContent = `Estado de meta: En progreso (faltan ${faltan} u. para ${asig} u.)`;
          prev.className = 'small mb-2 fw-semibold text-muted';
        }
      }
      if ($('#editOpUnidades')) $('#editOpUnidades').addEventListener('input', updateMetaPreview);
      if ($('#editOpRealizadas')) $('#editOpRealizadas').addEventListener('input', updateMetaPreview);

      $$('.btn-edit-operario').forEach(btn => {
        btn.addEventListener('click', () => {
          const op = JSON.parse(btn.dataset.op || '{}');
          $('#editOpId').value = op.id || '';
          if ($('#editOpProcesoId')) $('#editOpProcesoId').value = op.proceso_id || '';
          if ($('#editOpPedidoId')) $('#editOpPedidoId').value = op.pedido_id || '';
          $('#editOpNombre').value = op.nombre || '';
          $('#editOpCodigo').value = op.codigo_operario || '';
          $('#editOpDni').value = op.dni || '';
          $('#editOpTelefono').value = op.telefono || '';
          $('#editOpFechaIngreso').value = op.fecha_ingreso || '';
          $('#editOpPuesto').value = op.puesto || '';
          $('#editOpMaquina').value = op.maquina_estacion || '';
          $('#editOpEspecialidad').value = op.especialidad || '';
          $('#editOpTurno').value = op.turno || 'Mañana';
          $('#editOpUnidades').value = op.unidades_asignadas || 0;
          if ($('#editOpRealizadas')) $('#editOpRealizadas').value = op.unidades_realizadas || 0;
          $('#editOpEstado').value = op.estado || 'En labor';
          $('#editOpObs').value = op.observaciones || '';
          $('#editOpMsg').textContent = '';
          updateMetaPreview();
          opModal.show();
        });
      });

      opEditForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const msgEl = $('#editOpMsg');
        msgEl.textContent = 'Guardando...';
        msgEl.className = 'small me-auto text-muted';
        try {
          const payload = {
            accion: 'operario',
            id: Number($('#editOpId').value),
            proceso_id: $('#editOpProcesoId') ? Number($('#editOpProcesoId').value) : null,
            pedido_id: $('#editOpPedidoId') && $('#editOpPedidoId').value ? Number($('#editOpPedidoId').value) : null,
            nombre: $('#editOpNombre').value.trim(),
            codigo_operario: $('#editOpCodigo').value.trim(),
            dni: $('#editOpDni').value.trim(),
            telefono: $('#editOpTelefono').value.trim(),
            fecha_ingreso: $('#editOpFechaIngreso').value,
            puesto: $('#editOpPuesto').value.trim(),
            maquina_estacion: $('#editOpMaquina').value.trim(),
            especialidad: $('#editOpEspecialidad').value.trim(),
            turno: $('#editOpTurno').value,
            unidades_asignadas: Number($('#editOpUnidades').value || 0),
            unidades_realizadas: Number($('#editOpRealizadas') ? $('#editOpRealizadas').value || 0 : 0),
            estado: $('#editOpEstado').value,
            observaciones: $('#editOpObs').value.trim(),
          };
          await api('../modules/procesos/actualizar.php', { method: 'POST', body: JSON.stringify(payload) });
          window.location.reload();
        } catch (err) {
          msgEl.textContent = err.message;
          msgEl.className = 'small me-auto text-danger';
        }
      });
    }

    const usrForm = $('#createUsuarioForm');
    const usrMsg = $('#createUsrMsg');
    if (usrForm) {
      usrForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        usrMsg.textContent = 'Creando cuenta...';
        usrMsg.className = 'small mt-2 text-muted';
        try {
          const payload = {
            nombre: $('#usrNombre').value.trim(),
            usuario: $('#usrUsuario').value.trim(),
            rol: $('#usrRol').value,
            password: $('#usrPass').value,
            proceso_id: Number($('#usrProcesoId').value),
          };
          const res = await api('../modules/operarios/crear_usuario.php', { method: 'POST', body: JSON.stringify(payload) });
          usrMsg.textContent = res.mensaje;
          usrMsg.className = 'small mt-2 text-success fw-semibold';
          setTimeout(() => window.location.reload(), 600);
        } catch (err) {
          usrMsg.textContent = err.message;
          usrMsg.className = 'small mt-2 text-danger';
        }
      });
    }
  }

  // CHAT
  if (window.PAGE === 'chat') {
    const form = $('#chatForm');
    form.addEventListener('submit', (e) => { e.preventDefault(); handleChatSubmit(); });
    bindSampleButtons();
  }

  // MINI CHAT LATERAL
  const miniBox = $('#txMiniChat');
  const miniFab = $('#txMiniChatFab');
  const miniMin = $('#txMiniChatMin');
  const miniLog = $('#miniChatLog');
  const miniForm = $('#miniChatForm');
  const miniInput = $('#miniChatInput');

  function openMiniChat() {
    if (!miniBox) return;
    miniBox.classList.add('is-open');
    if (miniFab) miniFab.classList.add('is-hidden');
    sessionStorage.setItem('txMiniChatOpen', '1');
  }
  function closeMiniChat() {
    if (!miniBox) return;
    miniBox.classList.remove('is-open');
    if (miniFab) miniFab.classList.remove('is-hidden');
    sessionStorage.setItem('txMiniChatOpen', '0');
  }
  function addMiniMsg(kind, html) {
    if (!miniLog) return;
    const wrap = document.createElement('div');
    wrap.className = `msg ${kind === 'user' ? 'msg-user' : 'msg-bot'}`;
    wrap.innerHTML = `<div class="msg-body">${html}</div>`;
    miniLog.appendChild(wrap);
    miniLog.scrollTop = miniLog.scrollHeight;
  }
  async function handleMiniChatSubmit(text) {
    if (!miniInput) return;
    const q = (text ?? miniInput.value).trim();
    if (!q) return;
    addMiniMsg('user', escapeHtml(q));
    miniInput.value = '';
    try {
      const data = await api('../modules/asistente/buscar.php', { method: 'POST', body: JSON.stringify({ pregunta: q }) });
      addMiniMsg('bot', renderBotResponse(data));
      bindSampleButtons();
    } catch (e) {
      addMiniMsg('bot', `<span class="text-danger">${escapeHtml(e.message)}</span>`);
    }
  }

  if (miniBox && miniForm) {
    const savedState = sessionStorage.getItem('txMiniChatOpen');
    const isOperario = miniBox.dataset.role === 'operario';
    if (savedState === '1' || (savedState === null && isOperario && window.innerWidth >= 1024)) {
      openMiniChat();
    }
    if (miniFab) miniFab.addEventListener('click', () => { openMiniChat(); if (miniInput) miniInput.focus(); });
    if (miniMin) miniMin.addEventListener('click', closeMiniChat);
    miniForm.addEventListener('submit', (e) => { e.preventDefault(); handleMiniChatSubmit(); });
    $$('.mini-sample-q').forEach(btn => {
      btn.addEventListener('click', () => handleMiniChatSubmit(btn.textContent.trim()));
    });
  }

  // PROCESO DETALLE (verificacion, edicion supervisor/planeamiento y boton bot)
  if (window.PAGE === 'proceso') {
    $$('.btn-ask-proc').forEach(btn => {
      btn.addEventListener('click', () => {
        const q = btn.dataset.question || '';
        openMiniChat();
        if (q) handleMiniChatSubmit(q);
      });
    });

    $$('.tx-verify-btn').forEach(btn => {
      btn.addEventListener('click', async () => {
        const tipo = btn.dataset.tipo;
        const id = Number(btn.dataset.id);
        btn.disabled = true;
        try {
          const res = await api('../modules/procesos/verificar.php', {
            method: 'POST',
            body: JSON.stringify({ tipo, id })
          });
          const ok = Number(res.verificado) === 1;
          btn.classList.toggle('is-verified', ok);
          const icon = btn.querySelector('i');
          const txt = btn.querySelector('span');
          if (icon) icon.className = `bi ${ok ? 'bi-check-circle-fill' : 'bi-circle'} me-1`;
          if (txt) txt.textContent = ok ? 'Verificado' : 'Verificar';
        } catch (err) {
          alert(err.message);
        } finally {
          btn.disabled = false;
        }
      });
    });

    $$('.btn-avanzar-pedido').forEach(btn => {
      btn.addEventListener('click', async () => {
        const codigo = btn.dataset.codigo || '';
        if (!confirm(`¿Finalizar esta etapa para ${codigo} y pasarlo al siguiente proceso de su ruta?`)) return;
        btn.disabled = true;
        try {
          const res = await api('../modules/pedidos/avanzar_etapa.php', {
            method: 'POST',
            body: JSON.stringify({ pedido_id: Number(btn.dataset.id) })
          });
          alert(res.mensaje);
          window.location.reload();
        } catch (err) {
          alert(err.message);
          btn.disabled = false;
        }
      });
    });

    $$('.btn-reg-avance').forEach(btn => {
      btn.addEventListener('click', async () => {
        const cur = Number(btn.dataset.realizadas || 0);
        const asig = Number(btn.dataset.asignadas || 0);
        const val = prompt(`Ingresa las unidades realizadas (Meta asignada: ${asig}):`, String(cur));
        if (val === null) return;
        const num = Math.max(0, parseInt(val, 10) || 0);
        try {
          await api('../modules/operarios/registrar_avance.php', {
            method: 'POST',
            body: JSON.stringify({ id: Number(btn.dataset.id), unidades_realizadas: num })
          });
          window.location.reload();
        } catch (err) {
          alert(err.message);
        }
      });
    });

    const assignBtn = $('#assignSupBtn');
    const assignSel = $('#assignSupSelect');
    const assignMsg = $('#assignSupMsg');
    if (assignBtn && assignSel) {
      assignBtn.addEventListener('click', async () => {
        assignBtn.disabled = true;
        try {
          const res = await api('../modules/procesos/asignar_supervisor.php', {
            method: 'POST',
            body: JSON.stringify({ usuario_id: Number(assignSel.value), proceso_id: Number(assignBtn.dataset.procesoId) })
          });
          if (assignMsg) {
            assignMsg.textContent = res.mensaje;
            assignMsg.className = 'small text-success fw-semibold';
          }
        } catch (err) {
          if (assignMsg) {
            assignMsg.textContent = err.message;
            assignMsg.className = 'small text-danger';
          }
        } finally {
          assignBtn.disabled = false;
        }
      });
    }

    const editModalEl = $('#txEditModal');
    const editForm = $('#txEditForm');
    if (editModalEl && editForm && window.bootstrap) {
      const modal = new bootstrap.Modal(editModalEl);
      let currentAccion = '';
      let currentId = 0;

      $$('.btn-edit-item').forEach(btn => {
        btn.addEventListener('click', () => {
          currentAccion = btn.dataset.accion || '';
          const d = JSON.parse(btn.dataset.item || '{}');
          currentId = Number(d.id || 0);
          $('#txEditMsg').textContent = '';

          if (currentAccion === 'proceso') {
            $('#txEditTitle').textContent = 'Editar proceso: ' + (d.nombre || '');
            $('#txEditFields').innerHTML = `
              <div class="mb-2"><label class="form-label small fw-bold">Modalidades / Subprocesos</label>
                <input class="form-control form-control-sm" name="modalidades" value="${escapeHtml(d.modalidades || '')}"></div>
              <div class="mb-0"><label class="form-label small fw-bold">Descripción</label>
                <textarea class="form-control form-control-sm" name="descripcion" rows="3" required>${escapeHtml(d.descripcion || '')}</textarea></div>`;
          } else if (currentAccion === 'pedido') {
            $('#txEditTitle').textContent = 'Editar pedido ' + (d.codigo || '');
            $('#txEditFields').innerHTML = `
              <div class="mb-2"><label class="form-label small fw-bold">Ubicación</label>
                <input class="form-control form-control-sm" name="ubicacion" value="${escapeHtml(d.ubicacion || '')}" required></div>
              <div class="row g-2">
                <div class="col-4"><label class="form-label small fw-bold">Productos</label>
                  <input type="number" min="0" class="form-control form-control-sm" name="cantidad_productos" value="${Number(d.cantidad_productos || 0)}" required></div>
                <div class="col-4"><label class="form-label small fw-bold">Avance %</label>
                  <input type="number" min="0" max="100" class="form-control form-control-sm" name="avance" value="${Number(d.avance || 0)}" required></div>
                <div class="col-4"><label class="form-label small fw-bold">Estado</label>
                  <select class="form-select form-select-sm" name="estado">
                    <option ${d.estado==='En proceso'?'selected':''}>En proceso</option>
                    <option ${d.estado==='Completado'?'selected':''}>Completado</option>
                    <option ${d.estado==='Pausado'?'selected':''}>Pausado</option>
                  </select></div>
              </div>`;
          } else if (currentAccion === 'operario') {
            $('#txEditTitle').textContent = 'Editar operario: ' + (d.nombre || '');
            const pedOpts = (window.PEDIDOS_SELECT || []).map(p => `<option value="${p.id}" ${Number(d.pedido_id)===Number(p.id)?'selected':''}>${escapeHtml(p.codigo)}</option>`).join('');
            $('#txEditFields').innerHTML = `
              <div class="row g-2 mb-2">
                <div class="col-5"><label class="form-label small fw-bold">Nombre</label>
                  <input class="form-control form-control-sm" name="nombre" value="${escapeHtml(d.nombre || '')}" required></div>
                <div class="col-3"><label class="form-label small fw-bold">Código</label>
                  <input class="form-control form-control-sm" name="codigo_operario" value="${escapeHtml(d.codigo_operario || '')}" required></div>
                <div class="col-4"><label class="form-label small fw-bold">Pedido del avance</label>
                  <select class="form-select form-select-sm" name="pedido_id"><option value="">-- Ninguno --</option>${pedOpts}</select></div>
              </div>
              <div class="row g-2 mb-2">
                <div class="col-4"><label class="form-label small fw-bold">DNI</label>
                  <input class="form-control form-control-sm" name="dni" maxlength="8" minlength="8" pattern="\\d{8}" inputmode="numeric" oninput="this.value=this.value.replace(/\\D/g,'').slice(0,8)" value="${escapeHtml(d.dni || '')}"></div>
                <div class="col-4"><label class="form-label small fw-bold">Celular</label>
                  <input class="form-control form-control-sm" name="telefono" maxlength="9" minlength="9" pattern="\\d{9}" inputmode="numeric" oninput="this.value=this.value.replace(/\\D/g,'').slice(0,9)" value="${escapeHtml(d.telefono || '')}"></div>
                <div class="col-4"><label class="form-label small fw-bold">Fecha ingreso</label>
                  <input type="date" class="form-control form-control-sm" name="fecha_ingreso" value="${escapeHtml(d.fecha_ingreso || '')}"></div>
              </div>
              <div class="row g-2 mb-2">
                <div class="col-4"><label class="form-label small fw-bold">Labor / Puesto</label>
                  <input class="form-control form-control-sm" name="puesto" value="${escapeHtml(d.puesto || '')}" required></div>
                <div class="col-4"><label class="form-label small fw-bold">Máquina / Estación</label>
                  <input class="form-control form-control-sm" name="maquina_estacion" value="${escapeHtml(d.maquina_estacion || '')}"></div>
                <div class="col-4"><label class="form-label small fw-bold">Especialidad</label>
                  <input class="form-control form-control-sm" name="especialidad" value="${escapeHtml(d.especialidad || '')}"></div>
              </div>
              <div class="row g-2 mb-2">
                <div class="col-3"><label class="form-label small fw-bold">Turno</label>
                  <select class="form-select form-select-sm" name="turno">
                    <option ${d.turno==='Mañana'?'selected':''}>Mañana</option>
                    <option ${d.turno==='Tarde'?'selected':''}>Tarde</option>
                    <option ${d.turno==='Noche'?'selected':''}>Noche</option>
                  </select></div>
                <div class="col-3"><label class="form-label small fw-bold">Asignadas</label>
                  <input type="number" min="0" class="form-control form-control-sm" name="unidades_asignadas" value="${Number(d.unidades_asignadas || 0)}" required></div>
                <div class="col-3"><label class="form-label small fw-bold">Realizadas</label>
                  <input type="number" min="0" class="form-control form-control-sm" name="unidades_realizadas" value="${Number(d.unidades_realizadas || 0)}" required></div>
                <div class="col-3"><label class="form-label small fw-bold">Estado</label>
                  <select class="form-select form-select-sm" name="estado">
                    <option ${d.estado==='En labor'?'selected':''}>En labor</option>
                    <option ${d.estado==='Pausa'?'selected':''}>Pausa</option>
                    <option ${d.estado==='Finalizado'?'selected':''}>Finalizado</option>
                  </select></div>
              </div>
              <div class="mb-0"><label class="form-label small fw-bold">Observaciones</label>
                <input class="form-control form-control-sm" name="observaciones" value="${escapeHtml(d.observaciones || '')}"></div>`;
          }
          modal.show();
        });
      });

      editForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(editForm);
        const payload = { accion: currentAccion, id: currentId };
        fd.forEach((v, k) => { payload[k] = v; });
        try {
          await api('../modules/procesos/actualizar.php', { method: 'POST', body: JSON.stringify(payload) });
          window.location.reload();
        } catch (err) {
          $('#txEditMsg').textContent = err.message;
          $('#txEditMsg').className = 'small me-auto text-danger';
        }
      });
    }
  }

  // NUEVO PEDIDO (Planeamiento)
  if (window.PAGE === 'nuevo_pedido') {
    const npForm = $('#nuevoPedidoForm');
    const npMsg = $('#npMsg');
    const btnEst = $('#btnRutaEstandar');
    const btnTod = $('#btnRutaTodas');
    if (btnEst) {
      btnEst.addEventListener('click', () => {
        const std = ['1','3','4','6','9','11'];
        $$('.np-ruta-chk').forEach(c => { c.checked = std.includes(c.value); });
      });
    }
    if (btnTod) {
      btnTod.addEventListener('click', () => {
        $$('.np-ruta-chk').forEach(c => { c.checked = true; });
      });
    }
    if (npForm) {
      npForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        npMsg.textContent = 'Registrando...';
        npMsg.className = 'small mt-2 text-muted';
        const ruta = $$('.np-ruta-chk:checked').map(c => Number(c.value));
        try {
          const payload = {
            codigo: $('#npCodigo').value.trim(),
            cliente: $('#npCliente').value.trim(),
            nombre_producto: $('#npProducto').value.trim(),
            descripcion_producto: $('#npDescProducto').value.trim(),
            ubicacion: $('#npUbicacion').value.trim(),
            cantidad_productos: Number($('#npCantidad').value || 0),
            fecha_inicio: $('#npFechaInicio').value,
            fecha_entrega: $('#npFechaEntrega').value,
            ruta_procesos: ruta,
          };
          const res = await api('../modules/pedidos/registrar.php', { method: 'POST', body: JSON.stringify(payload) });
          npMsg.textContent = res.mensaje;
          npMsg.className = 'small mt-2 text-success fw-semibold';
          setTimeout(() => { window.location.href = 'pedidos.php'; }, 700);
        } catch (err) {
          npMsg.textContent = err.message;
          npMsg.className = 'small mt-2 text-danger';
        }
      });
    }
  }

  // PEDIDOS Y PRODUCTOS
  if (window.PAGE === 'pedidos') {
    const form = $('#pedidoForm');
    const out = $('#pedidoResult');
    const filterInput = $('#filterPedidoTabla');
    const listBody = $('#pedidosListBody');

    if (filterInput && listBody) {
      filterInput.addEventListener('input', () => {
        const q = filterInput.value.trim().toLowerCase();
        $$('tr[data-search]', listBody).forEach(tr => {
          tr.style.display = (!q || tr.dataset.search.includes(q)) ? '' : 'none';
        });
      });
    }

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const codigo = $('#codigoPedido').value.trim();
      out.classList.remove('d-none');
      out.innerHTML = '<span class="text-muted">Consultando...</span>';
      try {
        const data = await api('../modules/pedidos/consultar.php', { method:'POST', body: JSON.stringify({ codigo }) });
        if (data.resultado === 'encontrado') {
          const p = data.pedido;
          const ops = Array.isArray(data.operarios) ? data.operarios : [];
          const ruta = Array.isArray(data.ruta) ? data.ruta : [];
          const incs = Array.isArray(data.incidencias) ? data.incidencias : [];
          const matches = Array.isArray(data.coincidencias) && data.coincidencias.length > 1 ? data.coincidencias : [];
          const procLink = p.proceso_codigo ? `<a href="proceso.php?codigo=${encodeURIComponent(p.proceso_codigo)}" class="btn btn-sm app-btn-outline py-0 px-2">Ver proceso <i class="bi bi-arrow-right"></i></a>` : '';

          let html = `
            <div class="p-3 rounded-3 border bg-light">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <div>
                  <span class="fw-bold fs-6 text-dark">${escapeHtml(p.codigo)}</span>
                  <span class="ms-2 fw-bold text-dark">${escapeHtml(p.nombre_producto || '')}</span>
                  <span class="ms-1 text-muted small">(${escapeHtml(p.cliente || '')})</span>
                  <span class="badge ${p.estado==='Completado'?'bg-success text-white':(p.estado==='Pausado'?'bg-warning text-dark':'tx-badge-soft')} ms-1">${escapeHtml(p.estado)}</span>
                  ${p.retrasado ? `<span class="badge bg-danger text-white ms-1">Retrasado (${Number(p.dias_retraso)}d)</span>` : ''}
                  <span class="badge ${Number(p.verificado_supervisor)===1?'bg-success-subtle text-success':'text-bg-secondary'} ms-1">${Number(p.verificado_supervisor)===1?'Verificado':'Pendiente'}</span>
                </div>
                ${procLink}
              </div>
              ${p.descripcion_producto ? `<div class="small text-muted mb-2">${escapeHtml(p.descripcion_producto)}</div>` : ''}
              <div class="mb-2">
                <div class="progress" style="height:8px;">
                  <div class="progress-bar" style="width:${Number(p.avance_ruta ?? p.avance)}%;background:#ff7a18;"></div>
                </div>
                <div class="d-flex flex-wrap justify-content-between small mt-1">
                  <span>Avance global ruta: <strong>${Number(p.avance_ruta ?? p.avance)}%</strong> <span class="text-muted">(${escapeHtml(p.criterio_avance || '')})</span></span>
                  <span>Etapa actual: <strong>${Number(p.cantidad_procesada_etapa).toLocaleString()}</strong> proc. / <strong>${Number(p.cantidad_pendiente_etapa).toLocaleString()}</strong> pend. (Total: ${Number(p.cantidad_productos).toLocaleString()} u.)</span>
                </div>
              </div>
              <div class="small mb-2">
                <strong>Proceso actual:</strong> ${escapeHtml(p.etapa)} · <strong>Ubicación:</strong> ${escapeHtml(p.ubicacion)}
                ${p.fecha_inicio ? ` · <strong>Inicio:</strong> ${escapeHtml(p.fecha_inicio)}` : ''}
                ${p.fecha_entrega ? ` · <strong>Entrega:</strong> ${escapeHtml(p.fecha_entrega)}` : ''}
              </div>`;

          if (ruta.length) {
            const badgeMap = { terminado: 'bg-success text-white', en_proceso: 'tx-badge-soft', detenido: 'bg-danger text-white', pendiente: 'text-bg-secondary' };
            html += `<div class="mt-2 pt-2 border-top"><div class="small fw-bold mb-1">Ruta de producción (${ruta.length} etapas):</div>
              <div class="d-flex flex-wrap gap-2">` +
              ruta.map(r => `<div class="p-2 rounded border bg-white small" style="min-width:155px;">
                <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                  <strong style="font-size:.76rem;">${r.orden_ruta}. ${escapeHtml(r.proceso_nombre)}</strong>
                  <span class="badge ${badgeMap[r.estado_etapa] || 'text-bg-secondary'}" style="font-size:.64rem;">${escapeHtml(r.estado_etapa)}</span>
                </div>
                <div class="text-muted" style="font-size:.7rem;">${Number(r.cantidad_procesada).toLocaleString()}/${Number(r.cantidad_programada).toLocaleString()} u. · ${escapeHtml(r.area_responsable)}</div>
                <div class="text-muted" style="font-size:.68rem;">Tiempo: ${escapeHtml(r.tiempo_transcurrido)}</div>
              </div>`).join('') + `</div></div>`;
          }

          if (incs.length) {
            html += `<div class="mt-2 pt-2 border-top small text-danger"><strong>Incidencias (${incs.length}):</strong> `
              + incs.map(i => `${escapeHtml(i.titulo)} [${escapeHtml(i.estado)} · ${escapeHtml(i.area || 'Planta')}]`).join(' · ')
              + `</div>`;
          }

          if (ops.length) {
            html += `<div class="small mt-2"><strong>Operarios en ${escapeHtml(p.etapa)}:</strong> `
              + ops.map(o => `${escapeHtml(o.nombre)} (${Number(o.unidades_realizadas).toLocaleString()}/${Number(o.unidades_asignadas).toLocaleString()} u.)`).join(' · ')
              + `</div>`;
          }
          if (matches.length) {
            html += `<div class="pt-2 mt-2 border-top small"><strong>Otras coincidencias:</strong> <div class="d-flex flex-wrap gap-1 mt-1">`
              + matches.map(m => `<button type="button" class="btn btn-sm app-btn-outline py-0 px-2 pedido-match-btn" data-code="${escapeHtml(m.codigo)}">${escapeHtml(m.codigo)} (${escapeHtml(m.etapa)})</button>`).join('')
              + `</div></div>`;
          }
          html += `</div>`;
          out.innerHTML = html;
          $$('.pedido-match-btn', out).forEach(b => b.addEventListener('click', () => { $('#codigoPedido').value = b.dataset.code; form.dispatchEvent(new Event('submit')); }));
        } else {
          out.innerHTML = `<div class="p-2 rounded border bg-light text-danger fw-semibold">No encontrado: ${escapeHtml(data.mensaje || '')}</div>` +
            (data.derivar_a ? `<div class="small mt-1">Derivar a: ${escapeHtml(data.derivar_a.rol)} (${escapeHtml(data.derivar_a.area)})</div>` : '');
        }
      } catch (e) { out.innerHTML = `<span class="text-danger">${escapeHtml(e.message)}</span>`; }
    });
    $$('.pedido-quick').forEach(b => b.addEventListener('click', () => {
      $('#codigoPedido').value = b.dataset.code;
      form.dispatchEvent(new Event('submit'));
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }));
  }

  // INCIDENCIAS
  if (window.PAGE === 'incidencias') {
    const out = $('#incResult');
    const tbody = $('#incTableBody');
    const repBody = $('#repTableBody');
    const repForm = $('#reporteForm');
    const repMsg = $('#repMsg');
    const repIncSel = $('#repIncidenciaId');
    const repPrioSel = $('#repPrioridad');

    if (repIncSel && repPrioSel) {
      repIncSel.addEventListener('change', () => {
        const opt = repIncSel.options[repIncSel.selectedIndex];
        if (opt && opt.dataset.prio) repPrioSel.value = opt.dataset.prio;
      });
    }

    async function loadReportes() {
      if (!repBody) return;
      try {
        const data = await api('../modules/incidencias/listar_reportes.php');
        repBody.innerHTML = data.items.map(r => `<tr>
          <td>
            <div class="fw-semibold small">${escapeHtml(r.titulo)} ${r.pedido_codigo ? `<span class="badge bg-dark text-white ms-1">${escapeHtml(r.pedido_codigo)}</span>` : ''}</div>
            <div class="text-muted" style="font-size:.72rem;">${escapeHtml(r.descripcion)}</div>
          </td>
          <td class="small">${escapeHtml(r.proceso || 'General')}</td>
          <td><span class="badge text-bg-${r.prioridad==='alta'?'danger':(r.prioridad==='media'?'warning':'secondary')}">${escapeHtml(r.prioridad)}</span></td>
          <td><span class="tx-tl-badge ${r.estado==='Resuelto'?'is-ok':''}">${escapeHtml(r.estado)}</span></td>
        </tr>`).join('') || '<tr><td colspan="4" class="text-muted text-center py-3">Sin incidentes reportados aún.</td></tr>';
      } catch (e) { repBody.innerHTML = `<tr><td colspan="4" class="text-danger">${escapeHtml(e.message)}</td></tr>`; }
    }

    if (repForm) {
      repForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        repMsg.textContent = 'Registrando...';
        repMsg.className = 'small mt-2 text-muted';
        try {
          const payload = {
            incidencia_id: repIncSel && repIncSel.value ? Number(repIncSel.value) : null,
            proceso_id: $('#repProcesoId') && $('#repProcesoId').value ? Number($('#repProcesoId').value) : null,
            pedido_id: $('#repPedidoId') && $('#repPedidoId').value ? Number($('#repPedidoId').value) : null,
            titulo: $('#repTitulo').value.trim(),
            descripcion: $('#repDescripcion').value.trim(),
            prioridad: repPrioSel ? repPrioSel.value : 'media',
          };
          const res = await api('../modules/incidencias/registrar_reporte.php', { method: 'POST', body: JSON.stringify(payload) });
          const respTxt = res.responsable ? ` · Área asignada: ${res.responsable.rol} (${res.responsable.area})` : '';
          repMsg.textContent = res.mensaje + respTxt;
          repMsg.className = 'small mt-2 text-success fw-semibold';
          repForm.reset();
          loadReportes();
        } catch (err) {
          repMsg.textContent = err.message;
          repMsg.className = 'small mt-2 text-danger';
        }
      });
    }

    async function loadIncidencias() {
      try {
        const data = await api('../modules/incidencias/responsables.php?tipo=listar');
        tbody.innerHTML = data.items.map(i => `<tr>
          <td><button class="btn btn-link btn-sm p-0 inc-quick text-start">${escapeHtml(i.tipo)}</button></td>
          <td>${escapeHtml(i.rol)}</td><td>${escapeHtml(i.area)}</td>
          <td><span class="badge text-bg-${i.prioridad==='alta'?'danger':(i.prioridad==='media'?'warning':'secondary')}">${escapeHtml(i.prioridad)}</span></td>
        </tr>`).join('') || '<tr><td colspan="4" class="text-muted">Sin registros.</td></tr>';
        $$('.inc-quick', tbody).forEach(b => b.addEventListener('click', () => { $('#tipoInc').value = b.textContent.trim(); $('#incForm').dispatchEvent(new Event('submit')); }));
      } catch (e) { tbody.innerHTML = `<tr><td colspan="4" class="text-danger">${escapeHtml(e.message)}</td></tr>`; }
    }
    $('#incForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      out.innerHTML = '<span class="text-muted">Consultando...</span>';
      try {
        const tipo = $('#tipoInc').value.trim();
        const data = await api('../modules/incidencias/responsables.php', { method:'POST', body: JSON.stringify({ tipo }) });
        if (data.resultado === 'encontrado') {
          const i = data.incidencia;
          out.innerHTML = `<div class="fw-semibold">${escapeHtml(i.tipo)}</div>
            <div class="small text-muted mb-2">${escapeHtml(i.descripcion)}</div>
            <div><span class="pill">Responsable</span> ${escapeHtml(i.rol)}</div>
            <div><span class="pill">Área</span> ${escapeHtml(i.area)}</div>
            <div><span class="pill">Contacto</span> ${escapeHtml(i.contacto)}</div>
            <div><span class="pill">Prioridad</span> ${escapeHtml(i.prioridad)}</div>`;
        } else {
          out.innerHTML = `<div class="text-danger fw-semibold">No encontrado</div><div>${escapeHtml(data.mensaje || '')}</div>`;
        }
      } catch (e) { out.innerHTML = `<span class="text-danger">${escapeHtml(e.message)}</span>`; }
    });
    loadReportes();
    loadIncidencias();
  }

  // HISTORIAL
  if (window.PAGE === 'historial') {
    async function loadHist() {
      const body = $('#histBody');
      const der = $('#derBody');
      try {
        const data = await api('../modules/historial/listar.php');
        body.innerHTML = data.consultas.map(c => `<tr>
          <td class="small">${escapeHtml(String(c.fecha_hora).slice(0,19).replace('T',' '))}</td>
          <td>${escapeHtml(c.usuario)} <span class="text-muted small">(${escapeHtml(c.rol)})</span></td>
          <td>${escapeHtml(c.tipo)}</td>
          <td>${escapeHtml(c.pregunta)}</td>
          <td>${badgeResultado(c.resultado)}</td>
        </tr>`).join('') || '<tr><td colspan="5" class="text-muted">Sin consultas.</td></tr>';
        der.innerHTML = data.derivaciones.map(d => `<tr>
          <td class="small">${escapeHtml(String(d.fecha_hora).slice(0,19).replace('T',' '))}</td>
          <td>${d.consulta_id}</td>
          <td>${escapeHtml(d.motivo)}</td>
          <td>${escapeHtml(d.rol)} (${escapeHtml(d.area)})</td>
          <td><span class="badge text-bg-secondary">${escapeHtml(d.estado)}</span></td>
        </tr>`).join('') || '<tr><td colspan="5" class="text-muted">Sin derivaciones.</td></tr>';
      } catch (e) { body.innerHTML = `<tr><td colspan="5" class="text-danger">${escapeHtml(e.message)}</td></tr>`; }
    }
    function badgeResultado(r) {
      const map = {resuelto:'success', encontrado:'success', no_encontrado:'danger', aclaracion:'warning'};
      const cls = map[r] || 'secondary';
      const label = (r||'').replace('_',' ');
      return `<span class="badge text-bg-${cls}">${escapeHtml(label)}</span>`;
    }
    $('#btnReloadHist').addEventListener('click', loadHist);
    loadHist();
  }

  // CONOCIMIENTOS
  if (window.PAGE === 'conocimientos') {
    const body = $('#kcBody');
    const msg = $('#kcMsg');
    async function loadMeta() {
      const data = await api('../modules/conocimientos/meta.php');
      $('#kcCategoria').innerHTML = data.categorias.map(c=>`<option value="${c.id}">${escapeHtml(c.nombre)}</option>`).join('');
      $('#kcFuente').innerHTML = data.fuentes.map(f=>`<option value="${f.id}">${escapeHtml(f.nombre_documento)} (${escapeHtml(f.version||'')})</option>`).join('');
    }
    async function loadList() {
      const data = await api('../modules/conocimientos/listar.php');
      body.innerHTML = data.items.map(i => `<tr>
        <td>${i.id}</td>
        <td class="small">${escapeHtml(i.pregunta)}</td>
        <td>${escapeHtml(i.categoria)}</td>
        <td class="small">${escapeHtml(i.fuente)}</td>
        <td>${i.estado==1?'<span class="badge text-bg-success">Activo</span>':'<span class="badge text-bg-secondary">Inactivo</span>'}</td>
        <td class="text-nowrap">
          <button class="btn btn-sm btn-outline-primary kc-edit" data-id="${i.id}">Editar</button>
          <button class="btn btn-sm btn-outline-warning kc-toggle" data-id="${i.id}">${i.estado==1?'Desactivar':'Activar'}</button>
        </td>
      </tr>`).join('') || '<tr><td colspan="6" class="text-muted">Sin registros.</td></tr>';
      $$('.kc-edit', body).forEach(b => b.addEventListener('click', () => {
        const item = data.items.find(x => String(x.id) === b.dataset.id);
        if (!item) return;
        $('#kcId').value = item.id;
        $('#kcPregunta').value = item.pregunta;
        $('#kcRespuesta').value = item.respuesta;
        $('#kcClaves').value = item.palabras_clave;
        $('#kcSinonimos').value = item.sinonimos || '';
        $('#kcCategoria').value = item.categoria_id || getCategoriaIdByName(data.items, item); // fallback below
        $('#kcVersion').value = item.version || 'v1.0';
        // select categoria/fuente by name
        selectByText($('#kcCategoria'), item.categoria);
        selectByContains($('#kcFuente'), item.fuente);
        msg.textContent = 'Editando #' + item.id;
        msg.className = 'small mt-2 text-primary';
      }));
      $$('.kc-toggle', body).forEach(b => b.addEventListener('click', async () => {
        try { await api('../modules/conocimientos/editar.php', {method:'POST', body: JSON.stringify({id: Number(b.dataset.id), toggle_estado: true})}); loadList(); }
        catch(e){ alert(e.message); }
      }));
    }
    function selectByText(sel, text){ for(const o of sel.options){ if(o.textContent.trim()===text) { sel.value=o.value; return; } } }
    function selectByContains(sel, text){ for(const o of sel.options){ if(o.textContent.includes(text)) { sel.value=o.value; return; } } }
    function getCategoriaIdByName(){ return ''; }
    function resetForm(){ $('#kcId').value=''; $('#kcForm').reset(); $('#kcVersion').value='v1.0'; msg.textContent=''; }
    $('#kcResetBtn').addEventListener('click', resetForm);
    $('#kcForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const payload = {
        id: Number($('#kcId').value || 0),
        pregunta: $('#kcPregunta').value.trim(),
        respuesta: $('#kcRespuesta').value.trim(),
        palabras_clave: $('#kcClaves').value.trim(),
        sinonimos: $('#kcSinonimos').value.trim(),
        categoria_id: Number($('#kcCategoria').value),
        fuente_id: Number($('#kcFuente').value),
        version: $('#kcVersion').value.trim() || 'v1.0'
      };
      try {
        if (payload.id) await api('../modules/conocimientos/editar.php', {method:'POST', body: JSON.stringify(payload)});
        else await api('../modules/conocimientos/registrar.php', {method:'POST', body: JSON.stringify(payload)});
        msg.textContent = 'Guardado correctamente.'; msg.className='small mt-2 text-success';
        resetForm(); loadList();
      } catch(err){ msg.textContent = err.message; msg.className='small mt-2 text-danger'; }
    });
    loadMeta().then(loadList).catch(e=>{ body.innerHTML = `<tr><td colspan="6" class="text-danger">${escapeHtml(e.message)}</td></tr>`; });
  }
})();



