// Enrutador por hash y arranque de la aplicación
const ROUTES = {
  dashboard: ModDashboard,
  programacion: ModProgramacion,
  viajes: ModViajes,
  rutas: ModRutas,
  conductores: ModConductores,
  vehiculos: ModVehiculos,
};

function navigate() {
  if (!Auth.isLoggedIn()) {
    Auth.showLogin();
    return;
  }
  Auth.showApp();
  document.getElementById("modal-root").replaceChildren(); // cierra modales abiertos al cambiar de módulo
  const name = location.hash.replace("#/", "") || "dashboard";
  const mod = ROUTES[name] || ROUTES.dashboard;
  document.getElementById("page-title").textContent = mod.title;
  document
    .querySelectorAll("#nav a")
    .forEach((a) =>
      a.classList.toggle(
        "active",
        a.dataset.route === (ROUTES[name] ? name : "dashboard"),
      ),
    );
  mod.render(document.getElementById("view"));
}

function initLogin() {
  const form = document.getElementById("login-form");
  const setErr = (n, m) => {
    form.querySelector(`[data-error-for="${n}"]`).textContent = m || "";
  };

  form.addEventListener("submit", async (e) => {
    e.preventDefault();
    const usuario = document.getElementById("login-usuario").value.trim();
    const contrasena = document.getElementById("login-contrasena").value;
    setErr("usuario", usuario ? "" : "Ingrese su usuario o correo");
    setErr("contrasena", contrasena ? "" : "Ingrese su contraseña");
    if (!usuario || !contrasena) return;

    const btn = document.getElementById("login-btn");
    btn.disabled = true;
    btn.textContent = "Ingresando...";
    try {
      await Auth.login(usuario, contrasena);
      UI.toast("Bienvenido");
      form.reset();
      location.hash = "#/dashboard";
      navigate();
    } catch (err) {
      UI.toast(err.message, "error");
    } finally {
      btn.disabled = false;
      btn.textContent = "Iniciar sesión";
    }
  });

  document.getElementById("logout-btn").addEventListener("click", async () => {
    await Auth.logout();
    UI.toast("Sesión cerrada");
  });
}

window.addEventListener("hashchange", navigate);
window.addEventListener("DOMContentLoaded", async () => {
  initLogin();
  if (await Auth.validate()) navigate();
  else Auth.showLogin();
});
