const ModRutas = {
  title: 'Rutas',

  render(container) {
    Crud.mount(container, {
      service: 'rutas', path: '/api/rutas', entity: 'ruta', newLabel: '+ Nueva ruta',
      filters: [{ name: 'ciudad', label: 'Ciudad', placeholder: 'Origen o destino' }],
      columns: [
        { key: 'ciudad_origen', label: 'Origen' },
        { key: 'ciudad_destino', label: 'Destino' },
        { label: 'Distancia (km)', render: (r) => Number(r.distancia).toLocaleString('es-CO') },
        { key: 'tiempo_estimado', label: 'Tiempo estimado' },
        { label: 'Observaciones', render: (r) => r.observaciones || '-' },
      ],
      fields: [
        { name: 'ciudad_origen', label: 'Ciudad origen', required: true, lockedOnEdit: true },
        { name: 'ciudad_destino', label: 'Ciudad destino', required: true, lockedOnEdit: true },
        { name: 'distancia', label: 'Distancia (km)', type: 'number', required: true, positive: true },
        { name: 'tiempo_estimado', label: 'Tiempo estimado', required: true, placeholder: 'Ej: 8 horas' },
        { name: 'observaciones', label: 'Observaciones', type: 'textarea', full: true },
      ],
    });
  },
};
