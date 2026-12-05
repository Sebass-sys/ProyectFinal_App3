// Módulo genérico: filtros + tabla + formulario dinámico (crear / editar) para cada recurso
const Crud = {
  /**
   * cfg: { service, path, columns[], fields[], filters[], rowActions[], newLabel, entity, editTitle }
   *  - fields: { name, label, type, required, options | async options(), min, positive, futureDate,
   *              createOnly (solo al crear), full (ancho completo), placeholder }
   */
  mount(container, cfg) {
    const filtersState = {};
    const tableBox = UI.h('div', { class: 'table-box' });

    const reload = async () => {
      tableBox.replaceChildren(UI.h('div', { class: 'empty' }, 'Cargando...'));
      try {
        const rows = await Api.get(cfg.service, cfg.path, filtersState);
        tableBox.replaceChildren(Crud.table(cfg, rows, reload));
      } catch (e) {
        tableBox.replaceChildren(UI.h('div', { class: 'empty error' }, e.message));
      }
    };

    // Barra de filtros
    const filterBar = UI.h('form', { class: 'filters', onsubmit: (e) => { e.preventDefault(); reload(); } },
      (cfg.filters || []).map((f) => {
        const input = f.type === 'select'
          ? UI.h('select', { onchange: (e) => { filtersState[f.name] = e.target.value; } },
              UI.h('option', { value: '' }, 'Todos'),
              f.options.map((o) => UI.h('option', { value: o.value }, o.label)))
          : UI.h('input', { type: f.type || 'text', placeholder: f.placeholder || '', oninput: (e) => { filtersState[f.name] = e.target.value.trim(); } });
        return UI.h('label', {}, f.label, input);
      }),
      UI.h('button', { class: 'btn btn-secondary', type: 'submit' }, 'Buscar'),
      UI.h('button', { class: 'btn btn-ghost', type: 'button', onclick: () => {
        for (const k of Object.keys(filtersState)) delete filtersState[k];
        filterBar.reset();
        reload();
      } }, 'Limpiar'),
      UI.h('span', { class: 'spacer' }),
      cfg.creatable === false ? null
        : UI.h('button', { class: 'btn btn-primary', type: 'button', onclick: () => Crud.openForm(cfg, null, reload) }, cfg.newLabel || '+ Nuevo'));

    container.replaceChildren(filterBar, tableBox);
    reload();
    return { reload };
  },

  table(cfg, rows, reload) {
    if (!rows || !rows.length) return UI.empty();
    const actions = cfg.rowActions || [];
    const hasActions = actions.length > 0 || cfg.editable !== false;

    const thead = UI.h('thead', {}, UI.h('tr', {},
      cfg.columns.map((c) => UI.h('th', {}, c.label)),
      hasActions ? UI.h('th', { class: 'col-actions' }, 'Acciones') : null));

    const tbody = UI.h('tbody', {}, rows.map((row) => UI.h('tr', {},
      cfg.columns.map((c) => {
        const v = c.render ? c.render(row) : row[c.key];
        return UI.h('td', { 'data-label': c.label }, v instanceof Node ? v : (v ?? '-'));
      }),
      hasActions ? UI.h('td', { class: 'col-actions' }, UI.h('div', { class: 'row-actions' },
        cfg.editable === false || (cfg.canEdit && !cfg.canEdit(row)) ? null
          : UI.h('button', { class: 'btn btn-sm', type: 'button', onclick: () => Crud.openForm(cfg, row, reload) }, cfg.editLabel || 'Editar'),
        actions.filter((a) => !a.show || a.show(row)).map((a) =>
          UI.h('button', { class: 'btn btn-sm btn-secondary', type: 'button', onclick: () => a.run(row, reload) }, a.label)))) : null)));

    return UI.h('div', { class: 'table-scroll' }, UI.h('table', { class: 'table' }, thead, tbody));
  },

  async openForm(cfg, row, onSaved) {
    const isEdit = !!row;
    const form = UI.h('form', { class: 'form-grid', novalidate: true });
    const inputs = {};

    const fields = cfg.fields.filter((f) => !(isEdit && f.createOnly) || f.showOnEdit);
    for (const f of fields) {
      let options = f.options;
      if (typeof options === 'function') {
        try { options = await options(row); } catch (e) { UI.toast(e.message, 'error'); options = []; }
      }
      const value = row ? (row[f.name] ?? '') : (f.default ?? '');
      let input;
      if (f.type === 'select') {
        input = UI.h('select', { name: f.name }, UI.h('option', { value: '' }, 'Seleccione...'),
          (options || []).map((o) => UI.h('option', { value: o.value }, o.label)));
        input.value = String(value);
      } else if (f.type === 'textarea') {
        input = UI.h('textarea', { name: f.name, rows: 3, placeholder: f.placeholder || '' });
        input.value = value;
      } else {
        input = UI.h('input', {
          name: f.name, type: f.type || 'text', placeholder: f.placeholder || '',
          step: f.type === 'number' ? (f.step || 'any') : null,
        });
        input.value = f.type === 'date' ? String(value).slice(0, 10) : f.type === 'time' ? String(value).slice(0, 5) : value;
      }
      if (isEdit && f.lockedOnEdit) input.disabled = true;

      const err = UI.h('small', { class: 'field-error' });
      inputs[f.name] = { field: f, input, err };
      form.append(UI.h('label', { class: f.full ? 'full' : '' },
        f.label + (f.required ? ' *' : ''), input, err));
    }

    const submit = UI.h('button', { class: 'btn btn-primary', type: 'submit' }, isEdit ? 'Guardar cambios' : 'Guardar');
    const modal = UI.modal(isEdit ? (cfg.editTitle || `Editar ${cfg.entity || 'registro'}`) : (cfg.createTitle || `Nuevo ${cfg.entity || 'registro'}`),
      form, { wide: fields.length > 6 });
    form.append(UI.h('div', { class: 'form-actions full' },
      UI.h('button', { class: 'btn btn-ghost', type: 'button', onclick: modal.close }, 'Cancelar'), submit));

    const setError = (name, msg) => {
      const x = inputs[name];
      if (!x) return;
      x.err.textContent = msg || '';
      x.input.classList.toggle('invalid', !!msg);
    };

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      let ok = true;
      const payload = {};
      for (const [name, x] of Object.entries(inputs)) {
        const msg = Crud.validate(x.field, x.input.value, isEdit, row);
        setError(name, msg);
        if (msg) ok = false;
        if (!x.input.disabled) payload[name] = typeof x.input.value === 'string' ? x.input.value.trim() : x.input.value;
      }
      if (!ok) { UI.toast('Revise los campos marcados', 'error'); return; }

      submit.disabled = true;
      submit.textContent = 'Guardando...';
      try {
        const body = cfg.buildPayload ? cfg.buildPayload(payload, row) : payload;
        if (isEdit) await Api.put(cfg.service, `${cfg.path}/${row.id}`, body);
        else await Api.post(cfg.service, cfg.path, body);
        UI.toast(isEdit ? 'Registro actualizado correctamente' : 'Registro creado correctamente');
        modal.close();
        onSaved();
      } catch (err) {
        for (const [k, v] of Object.entries(err.errors || {})) setError(k, Array.isArray(v) ? v[0] : v);
        UI.toast(err.message, 'error');
        submit.disabled = false;
        submit.textContent = isEdit ? 'Guardar cambios' : 'Guardar';
      }
    });
  },

  /** Validación básica en el cliente. Devuelve el mensaje de error o '' */
  validate(f, raw, isEdit, row) {
    const v = String(raw ?? '').trim();
    if (f.required && v === '') return 'Campo obligatorio';
    if (v === '') return '';
    if (f.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'Correo electrónico inválido';
    if (f.type === 'number') {
      if (Number.isNaN(Number(v))) return 'Debe ser un número';
      if (f.positive && Number(v) <= 0) return 'Debe ser mayor a cero';
    }
    if (f.type === 'date' && f.futureDate) {
      const changed = !isEdit || v !== String(row?.[f.name] ?? '').slice(0, 10);
      const today = new Date().toISOString().slice(0, 10);
      if (changed && v <= today) return 'Debe ser una fecha futura';
    }
    if (f.type === 'select' && f.required && v === '') return 'Seleccione una opción';
    return '';
  },
};
