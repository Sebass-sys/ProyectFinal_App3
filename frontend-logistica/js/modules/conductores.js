const ModConductores = {
  title: 'Conductores',
  estados: ['disponible', 'en_ruta', 'inactivo'].map((v) => ({ value: v, label: UI.ESTADOS[v] })),

  render(container) {
    Crud.mount(container, {
      service: 'conductores', path: '/api/conductores', entity: 'conductor', newLabel: '+ Nuevo conductor',
      filters: [
        { name: 'documento', label: 'Documento', placeholder: 'Buscar por documento' },
        { name: 'licencia', label: 'Licencia', placeholder: 'Buscar por licencia' },
        { name: 'estado', label: 'Estado', type: 'select', options: ModConductores.estados },
      ],
      columns: [
        { label: 'Conductor', render: (r) => `${r.nombres} ${r.apellidos}` },
        { key: 'documento', label: 'Documento' },
        { key: 'telefono', label: 'Teléfono' },
        { key: 'correo', label: 'Correo' },
        { label: 'Licencia', render: (r) => `${r.numero_licencia} (${r.categoria_licencia})` },
        { label: 'Vence', render: (r) => UI.fecha(r.fecha_vencimiento_licencia) },
        { label: 'Estado', render: (r) => UI.badge(r.estado) },
      ],
      fields: [
        { name: 'nombres', label: 'Nombres', required: true },
        { name: 'apellidos', label: 'Apellidos', required: true },
        { name: 'documento', label: 'Documento de identificación', required: true },
        { name: 'telefono', label: 'Teléfono', required: true },
        { name: 'correo', label: 'Correo electrónico', type: 'email', required: true },
        { name: 'numero_licencia', label: 'Número de licencia', required: true },
        { name: 'categoria_licencia', label: 'Categoría de licencia', required: true, placeholder: 'C1, C2, C3...' },
        { name: 'fecha_vencimiento_licencia', label: 'Vencimiento de licencia', type: 'date', required: true, futureDate: true },
        { name: 'estado', label: 'Estado', type: 'select', required: true, options: ModConductores.estados, default: 'disponible' },
      ],
      rowActions: [{
        label: 'Cambiar estado',
        run: (row, reload) => ModConductores.cambiarEstado(row, reload),
      }],
    });
  },

  cambiarEstado(row, reload) {
    const sel = UI.h('select', {}, ModConductores.estados.map((o) => UI.h('option', { value: o.value }, o.label)));
    sel.value = row.estado;
    const body = UI.h('div', {},
      UI.h('p', {}, `Conductor: ${row.nombres} ${row.apellidos}`),
      UI.h('label', {}, 'Nuevo estado', sel),
      UI.h('div', { class: 'form-actions' },
        UI.h('button', { class: 'btn btn-ghost', type: 'button', onclick: () => m.close() }, 'Cancelar'),
        UI.h('button', { class: 'btn btn-primary', type: 'button', onclick: async () => {
          try {
            await Api.patch('conductores', `/api/conductores/${row.id}/estado`, { estado: sel.value });
            UI.toast('Estado actualizado');
            m.close(); reload();
          } catch (e) { UI.toast(e.message, 'error'); }
        } }, 'Guardar')));
    const m = UI.modal('Cambiar estado del conductor', body);
  },
};
