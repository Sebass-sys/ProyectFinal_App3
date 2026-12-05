// Cliente HTTP (fetch) para consumir los microservicios
class ApiError extends Error {
  constructor(message, status, errors = {}) {
    super(message);
    this.status = status;
    this.errors = errors;
  }
}

const Api = {
  getToken() {
    try {
      return localStorage.getItem(CONFIG.TOKEN_KEY);
    } catch {
      return null;
    }
  },

  async request(
    service,
    path,
    { method = "GET", body, params, auth = true } = {},
  ) {
    const url = new URL(CONFIG.API[service] + path);
    for (const [k, v] of Object.entries(params || {})) {
      if (v !== undefined && v !== null && String(v).trim() !== "")
        url.searchParams.set(k, v);
    }
    const headers = { Accept: "application/json" };
    if (body !== undefined) headers["Content-Type"] = "application/json";
    if (auth && Api.getToken())
      headers["Authorization"] = "Bearer " + Api.getToken();

    let res;
    try {
      res = await fetch(url, {
        method,
        headers,
        body: body !== undefined ? JSON.stringify(body) : undefined,
      });
    } catch {
      throw new ApiError(
        `No se pudo conectar con el servicio "${service}". ¿Está encendido (${CONFIG.API[service]})?`,
        0,
      );
    }

    let json = null;
    try {
      json = await res.json();
    } catch {
      /* respuesta sin JSON */
    }

    if (res.status === 401 && auth) {
      Auth.clearSession();
      Auth.showLogin();
      throw new ApiError((json && json.message) || "Sesión expirada", 401);
    }
    if (!res.ok || (json && json.success === false)) {
      throw new ApiError(
        (json && json.message) || `Error ${res.status}`,
        res.status,
        (json && json.errors) || {},
      );
    }
    return json ? json.data : null;
  },

  get: (s, p, params) => Api.request(s, p, { params }),
  post: (s, p, body) => Api.request(s, p, { method: "POST", body: body ?? {} }),
  put: (s, p, body) => Api.request(s, p, { method: "PUT", body }),
  patch: (s, p, body) =>
    Api.request(s, p, { method: "PATCH", body: body ?? {} }),
};
