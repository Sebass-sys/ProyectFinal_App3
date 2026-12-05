const ModViajes = {
  title: 'Viajes y seguimiento',

  async render(container) {
    const estados = ['programado', 'en_transito', 'retrasado', 'finalizado', 'cancelado'];
    let filtro = '';
    const box = UI.h('div', { class: 'table-box' });

    const select = UI.h('select', { onchange: (e) => { filtro = e.target.value; load(); } },
      UI.h('option', { value: '' }, 'Todos'),
      estados.map((e) => UI.h('option', { value: e }, UI.ESTADOS[e])));

    container.replaceChildren(
      UI.h('div', { class: 'filters' },
        UI.h('label', {}, 'Estado del viaje', select),
        UI.h('button', { class: 'btn btn-secondary', type: 'button', onclick: () => load() }, 'Actualizar')),
      box);

    async function load() {
      box.replaceChildren(UI.empty('Cargando...'));
      try {
        const rows = await Api.get('rutas', '/api/programaciones', { estado: filtro });
        box.replaceChildren(ModViajes.cards(rows, load));
      } catch (e) {
        box.replaceChildren(UI.h('div', { class: 'empty error' }, e.message));
      }
    }
    load();
  },

  cards(rows, reload) {
    if (!rows.length) return UI.empty('No hay viajes con ese estado');
    return UI.h('div', { class: 'trip-grid' }, rows.map((v) => {
      const e = v.estado;
      const act = (label, cls, fn) => UI.h('button', { class: `btn btn-sm ${cls}`, type: 'button', onclick: fn }, label);
      return UI.h('article', { class: `trip trip-${e}` },
        UI.h('div', { class: 'trip-head' },
          UI.h('strong', {}, v.ruta ? `${v.ruta.ciudad_origen} → ${v.ruta.ciudad_destino}` : `Viaje #${v.id}`),
          UI.badge(e)),
        UI.h('dl', { class: 'trip-data' },
          UI.h('dt', {}, 'Conductor'), UI.h('dd', {}, v.conductor?.nombre || '-'),
          UI.h('dt', {}, 'Vehículo'), UI.h('dd', {}, v.vehiculo ? `${v.vehiculo.placa} (${v.vehiculo.tipo_vehiculo})` : '-'),
          UI.h('dt', {}, 'Salida'), UI.h('dd', {}, `${UI.fecha(v.fecha_salida)} ${UI.hora(v.hora_salida)}`),
          UI.h('dt', {}, 'Llegada est.'), UI.h('dd', {}, UI.fecha(v.fecha_estimada_llegada))),
        UI.h('div', { class: 'row-actions' },
          e === 'programado' ? act('Iniciar', 'btn-primary', () => ModViajes.accion(v, 'iniciar', reload)) : null,
          e === 'retrasado' ? act('Reanudar', 'btn-primary', () => ModViajes.cambiar(v, 'en_transito', reload)) : null,
          (e === 'en_transito' || e === 'retrasado') ? act('Novedad', 'btn-secondary', () => ModViajes.novedad(v, reload)) : null,
          (e === 'en_transito' || e === 'retrasado') ? act('Finalizar', 'btn-primary', () => ModViajes.accion(v, 'finalizar', reload)) : null,
          (e === 'programado' || e === 'en_transito' || e === 'retrasado')
            ? act('Cancelar', 'btn-danger', async () => {
                if (await UI.confirm('¿Cancelar este viaje? Esta acción no se puede deshacer.')) ModViajes.cambiar(v, 'cancelado', reload);
              }) : null,
          act('Historial', 'btn-ghost', () => ModViajes.historial(v))));
    }));
  },

  async accion(v, nombre, reload) {
    try {
      await Api.post('viajes', `/api/viajes/${v.id}/${nombre}`);
      UI.toast(nombre === 'iniciar' ? 'Viaje iniciado' : 'Viaje finalizado');
      reload();
    } catch (e) { UI.toast(e.message, 'error'); }
  },

  async cambiar(v, estado, reload) {
    try {
      await Api.patch('viajes', `/api/viajes/${v.id}/estado`, { estado });
      UI.toast('Estado del viaje actualizado');
      reload();
    } catch (e) { UI.toast(e.message, 'error'); }
  },

  novedad(v, reload) {
    const tipo = UI.h('select', {},
      [['retraso', 'Retraso'], ['incidente', 'Incidente'], ['observacion', 'Observación'], ['cambio_operativo', 'Cambio operativo']]
        .map(([val, lab]) => UI.h('option', { value: val }, lab)));
    const desc = UI.h('textarea', { rows: 3, placeholder: 'Describa la novedad...' });
    const err = UI.h('small', { class: 'field-error' });
    const m = UI.modal('Registrar novedad', UI.h('div', {},
      UI.h('label', {}, 'Tipo', tipo),
      UI.h('label', {}, 'Descripción *', desc, err),
      UI.h('div', { class: 'form-actions' },
        UI.h('button', { class: 'btn btn-ghost', type: 'button', onclick: () => m.close() }, 'Cancelar'),
        UI.h('button', { class: 'btn btn-primary', type: 'button', onclick: async () => {
          if (!desc.value.trim()) { err.textContent = 'Campo obligatorio'; return; }
          try {
            await Api.post('viajes', `/api/viajes/${v.id}/novedades`, { tipo: tipo.value, descripcion: desc.value.trim() });
            UI.toast('Novedad registrada');
            m.close(); reload();
          } catch (e) { UI.toast(e.message, 'error'); }
        } }, 'Registrar'))));
  },

  async historial(v) {
    const body = UI.h('div', {}, UI.empty('Cargando...'));
    UI.modal(`Historial del viaje #${v.id}`, body, { wide: true });
    try {
      const d = await Api.get('viajes', `/api/viajes/${v.id}/seguimiento`);
      body.replaceChildren(
        UI.h('p', {}, 'Estado actual: ', UI.badge(d.estado_actual)),
        d.historial.length
          ? UI.h('ol', { class: 'timeline' }, d.historial.map((s) => UI.h('li', { class: `tl-${s.estado}` },
              UI.h('div', { class: 'tl-time' }, `${UI.fecha(s.fecha)} ${UI.hora(s.hora)}`),
              UI.badge(s.estado),
              s.novedad ? UI.h('p', { class: 'tl-note' }, s.novedad) : null)))
          : UI.empty('Aún no hay registros de seguimiento'));
    } catch (e) {
      body.replaceChildren(UI.h('div', { class: 'empty error' }, e.message));
    }
  },
};
