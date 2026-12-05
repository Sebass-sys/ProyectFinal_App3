const ModVehiculos = {
  title: 'Vehículos',
  estados: ['disponible', 'en_ruta', 'mantenimiento', 'inactivo'].map((v) => ({ value: v, label: UI.ESTADOS[v] })),

  render(container) {
    Crud.mount(container, {
      service: 'vehiculos', path: '/api/vehiculos', entity: 'vehículo', newLabel: '+ Nuevo vehículo',
      filters: [
        { name: 'placa', label: 'Placa', placeholder: 'Buscar por placa' },
        { name: 'tipo', label: 'Tipo', placeholder: 'Camión, Furgón...' },
        { name: 'estado', label: 'Estado', type: 'select', options: ModVehiculos.estados },
      ],
      columns: [
        { key: 'placa', label: 'Placa' },
        { key: 'tipo_vehiculo', label: 'Tipo' },
        { label: 'Capacidad (kg)', render: (r) => Number(r.capacidad_carga).toLocaleString('es-CO') },
        { key: 'marca', label: 'Marca' },
        { key: 'modelo', label: 'Modelo' },
        { label: 'Estado', render: (r) => UI.badge(r.estado) },
      ],
      fields: [
        { name: 'placa', label: 'Placa', required: true, lockedOnEdit: true },
        { name: 'tipo_vehiculo', label: 'Tipo de vehículo', required: true, placeholder: 'Camión, Furgón...' },
        { name: 'capacidad_carga', label: 'Capacidad de carga (kg)', type: 'number', required: true, positive: true },
        { name: 'marca', label: 'Marca', required: true },
        { name: 'modelo', label: 'Modelo', required: true },
        { name: 'estado', label: 'Estado', type: 'select', required: true, options: ModVehiculos.estados, default: 'disponible' },
      ],
      rowActions: [{
        label: 'Cambiar estado',
        run: (row, reload) => {
          const sel = UI.h('select', {}, ModVehiculos.estados.map((o) => UI.h('option', { value: o.value }, o.label)));
          sel.value = row.estado;
          const m = UI.modal('Cambiar estado del vehículo', UI.h('div', {},
            UI.h('p', {}, `Vehículo: ${row.placa}`),
            UI.h('label', {}, 'Nuevo estado', sel),
            UI.h('div', { class: 'form-actions' },
              UI.h('button', { class: 'btn btn-ghost', type: 'button', onclick: () => m.close() }, 'Cancelar'),
              UI.h('button', { class: 'btn btn-primary', type: 'button', onclick: async () => {
                try {
                  await Api.patch('vehiculos', `/api/vehiculos/${row.id}/estado`, { estado: sel.value });
                  UI.toast('Estado actualizado');
                  m.close(); reload();
                } catch (e) { UI.toast(e.message, 'error'); }
              } }, 'Guardar'))));
        },
      }],
    });
  },
};
