const ModProgramacion = {
  title: 'Programación de viajes',

  async render(container) {
    container.replaceChildren(UI.empty('Cargando...'));
    let conductores = [], vehiculos = [], rutas = [];
    try {
      [conductores, vehiculos, rutas] = await Promise.all([
        Api.get('conductores', '/api/conductores'),
        Api.get('vehiculos', '/api/vehiculos'),
        Api.get('rutas', '/api/rutas'),
      ]);
    } catch (e) {
      UI.toast(e.message, 'error');
    }

    const optC = (list) => list.map((c) => ({ value: c.id, label: `${c.nombres} ${c.apellidos} (${c.documento})` }));
    const optV = (list) => list.map((v) => ({ value: v.id, label: `${v.placa} - ${v.tipo_vehiculo}` }));
    const optR = (list) => list.map((r) => ({ value: r.id, label: `${r.ciudad_origen} → ${r.ciudad_destino}` }));
    const estados = ['programado', 'en_transito', 'retrasado', 'finalizado', 'cancelado'].map((v) => ({ value: v, label: UI.ESTADOS[v] }));

    Crud.mount(container, {
      service: 'rutas', path: '/api/programaciones', entity: 'viaje', newLabel: '+ Programar viaje',
      createTitle: 'Programar viaje', editTitle: 'Reprogramar viaje', editLabel: 'Reprogramar',
      canEdit: (r) => r.estado === 'programado' || r.estado === 'retrasado',
      filters: [
        { name: 'conductor_id', label: 'Conductor', type: 'select', options: optC(conductores) },
        { name: 'vehiculo_id', label: 'Vehículo', type: 'select', options: optV(vehiculos) },
        { name: 'estado', label: 'Estado', type: 'select', options: estados },
        { name: 'fecha', label: 'Fecha de salida', type: 'date' },
      ],
      columns: [
        { key: 'id', label: '#' },
        { label: 'Ruta', render: (r) => (r.ruta ? `${r.ruta.ciudad_origen} → ${r.ruta.ciudad_destino}` : '-') },
        { label: 'Conductor', render: (r) => r.conductor?.nombre || '-' },
        { label: 'Vehículo', render: (r) => r.vehiculo?.placa || '-' },
        { label: 'Salida', render: (r) => `${UI.fecha(r.fecha_salida)} ${UI.hora(r.hora_salida)}` },
        { label: 'Llegada est.', render: (r) => UI.fecha(r.fecha_estimada_llegada) },
        { label: 'Estado', render: (r) => UI.badge(r.estado) },
      ],
      fields: [
        { name: 'ruta_id', label: 'Ruta', type: 'select', required: true, lockedOnEdit: true, options: optR(rutas), full: true },
        { name: 'conductor_id', label: 'Conductor', type: 'select', required: true,
          options: optC(conductores.filter((c) => c.estado !== 'inactivo')) },
        { name: 'vehiculo_id', label: 'Vehículo', type: 'select', required: true,
          options: optV(vehiculos.filter((v) => v.estado !== 'mantenimiento' && v.estado !== 'inactivo')) },
        { name: 'fecha_salida', label: 'Fecha de salida', type: 'date', required: true },
        { name: 'hora_salida', label: 'Hora de salida', type: 'time', required: true },
        { name: 'fecha_estimada_llegada', label: 'Fecha estimada de llegada', type: 'date', required: true },
        { name: 'observaciones', label: 'Observaciones', type: 'textarea', full: true },
      ],
      buildPayload: (p) => {
        if (p.fecha_estimada_llegada && p.fecha_salida && p.fecha_estimada_llegada < p.fecha_salida) {
          throw new Error('La llegada no puede ser anterior a la salida');
        }
        return p;
      },
    });
  },
};
