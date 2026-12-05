// Utilidades de interfaz: creación de elementos, mensajes, modales y formatos
const UI = {
  /** h('div', {class:'x', onclick:fn}, hijo1, 'texto') */
  h(tag, attrs = {}, ...children) {
    const el = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs || {})) {
      if (v === undefined || v === null || v === false) continue;
      if (k.startsWith('on') && typeof v === 'function') el.addEventListener(k.slice(2), v);
      else if (k === 'class') el.className = v;
      else if (k === 'value') el.value = v;
      else if (v === true) el.setAttribute(k, '');
      else el.setAttribute(k, v);
    }
    for (const c of children.flat()) {
      if (c === null || c === undefined || c === false) continue;
      el.append(c instanceof Node ? c : document.createTextNode(String(c)));
    }
    return el;
  },

  toast(message, type = 'success') {
    const t = UI.h('div', { class: `toast toast-${type}` }, message);
    document.getElementById('toasts').append(t);
    setTimeout(() => t.classList.add('toast-hide'), 3500);
    setTimeout(() => t.remove(), 4000);
  },

  /** Abre un modal y devuelve { close, body } */
  modal(title, bodyNode, { wide = false } = {}) {
    const root = document.getElementById('modal-root');
    const close = () => overlay.remove();
    const overlay = UI.h('div', { class: 'overlay', onclick: (e) => { if (e.target === overlay) close(); } },
      UI.h('div', { class: 'modal' + (wide ? ' modal-wide' : '') },
        UI.h('div', { class: 'modal-head' },
          UI.h('h2', {}, title),
          UI.h('button', { class: 'icon-btn', type: 'button', onclick: close, 'aria-label': 'Cerrar' }, '×')),
        UI.h('div', { class: 'modal-body' }, bodyNode)));
    root.append(overlay);
    return { close, body: bodyNode };
  },

  confirm(message) {
    return new Promise((resolve) => {
      const body = UI.h('div', {},
        UI.h('p', {}, message),
        UI.h('div', { class: 'form-actions' },
          UI.h('button', { class: 'btn btn-ghost', type: 'button', onclick: () => { m.close(); resolve(false); } }, 'No'),
          UI.h('button', { class: 'btn btn-primary', type: 'button', onclick: () => { m.close(); resolve(true); } }, 'Sí, continuar')));
      const m = UI.modal('Confirmar', body);
    });
  },

  ESTADOS: {
    disponible: 'Disponible', en_ruta: 'En ruta', inactivo: 'Inactivo', mantenimiento: 'Mantenimiento',
    programado: 'Programado', en_transito: 'En tránsito', retrasado: 'Retrasado',
    finalizado: 'Finalizado', cancelado: 'Cancelado',
  },

  badge(estado) {
    return UI.h('span', { class: `badge badge-${estado}` }, UI.ESTADOS[estado] || estado || '-');
  },

  fecha(f) { return f ? String(f).slice(0, 10) : '-'; },
  hora(h) { return h ? String(h).slice(0, 5) : '-'; },

  empty(msg = 'No hay registros para mostrar') {
    return UI.h('div', { class: 'empty' }, msg);
  },
};
