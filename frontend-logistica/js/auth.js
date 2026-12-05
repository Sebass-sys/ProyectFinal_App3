// Manejo de sesión: login, logout y token almacenado
const Auth = {
  user() {
    try {
      return JSON.parse(localStorage.getItem(CONFIG.USER_KEY));
    } catch {
      return null;
    }
  },

  saveSession(token, user) {
    try {
      localStorage.setItem(CONFIG.TOKEN_KEY, token);
      localStorage.setItem(CONFIG.USER_KEY, JSON.stringify(user));
    } catch {
      /* almacenamiento no disponible */
    }
  },

  clearSession() {
    try {
      localStorage.removeItem(CONFIG.TOKEN_KEY);
      localStorage.removeItem(CONFIG.USER_KEY);
    } catch {
      /* nada */
    }
  },

  isLoggedIn() {
    return !!Api.getToken();
  },

  showLogin() {
    document.getElementById("app-view").classList.add("hidden");
    document.getElementById("login-view").classList.remove("hidden");
  },

  showApp() {
    document.getElementById("login-view").classList.add("hidden");
    document.getElementById("app-view").classList.remove("hidden");
    const u = Auth.user();
    document.getElementById("user-info").textContent = u
      ? `${u.nombre} (${u.rol})`
      : "";
  },

  async login(usuario, contrasena) {
    const data = await Api.request("auth", "/api/auth/login", {
      method: "POST",
      body: { usuario, contrasena },
      auth: false,
    });
    Auth.saveSession(data.token, data.usuario);
  },

  async logout() {
    try {
      await Api.request("auth", "/api/auth/logout", {
        method: "POST",
        body: {},
      });
    } catch {
      /* ya expiró */
    }
    Auth.clearSession();
    Auth.showLogin();
  },

  /** Verifica con el backend que el token guardado siga activo */
  async validate() {
    if (!Auth.isLoggedIn()) return false;
    try {
      await Api.get("auth", "/api/auth/validate");
      return true;
    } catch {
      Auth.clearSession();
      return false;
    }
  },
};
