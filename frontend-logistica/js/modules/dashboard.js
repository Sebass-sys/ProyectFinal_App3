const ModDashboard = {
  title: 'Panel',

  async render(container) {
    container.replaceChildren(UI.empty('Cargando indicadores...'));
    try {
      const [conductores, vehiculos, rutas, viajes] = await Promise.all([
        Api.get('conductores', '/api/conductores'),
        Api.get('vehiculos', '/api/vehiculos'),
        Api.get('rutas', '/api/rutas'),
        Api.get('rutas', '/api/programaciones'),
      ]);
      const count = (list, key, val) => list.filter((x) => x[key] === val).length;
      const stat = (label, value, hint, route) => UI.h('a', { class: 'stat', href: `#/${route}` },
        UI.h('span', { class: 'stat-value' }, value), UI.h('span', { class: 'stat-label' }, label),
        hint ? UI.h('span', { class: 'stat-hint' }, hint) : null);

      container.replaceChildren(
        UI.h('div', { class: 'stats' },
          stat('Conductores', conductores.length, `${count(conductores, 'estado', 'disponible')} disponibles`, 'conductores'),
          stat('Vehículos', vehiculos.length, `${count(vehiculos, 'estado', 'disponible')} disponibles · ${count(vehiculos, 'estado', 'mantenimiento')} en mantenimiento`, 'vehiculos'),
          stat('Rutas', rutas.length, 'registradas', 'rutas'),
          stat('Viajes en tránsito', count(viajes, 'estado', 'en_transito') + count(viajes, 'estado', 'retrasado'), `${count(viajes, 'estado', 'retrasado')} retrasados`, 'viajes'),
          stat('Viajes programados', count(viajes, 'estado', 'programado'), `${count(viajes, 'estado', 'finalizado')} finalizados`, 'programacion')),
        UI.h('h3', { class: 'section-title' }, 'Estado de los viajes'),
        UI.h('div', { class: 'chips' }, ['programado', 'en_transito', 'retrasado', 'finalizado', 'cancelado'].map((e) =>
          UI.h('div', { class: 'chip' }, UI.badge(e), UI.h('strong', {}, count(viajes, 'estado', e))))));
    } catch (e) {
      container.replaceChildren(UI.h('div', { class: 'empty error' }, e.message));
    }
  },
};
