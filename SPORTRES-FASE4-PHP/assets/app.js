// SportRes · Fase 4: JavaScript mínimo (la lógica del sistema está en PHP, en el servidor).
// Solo mejora la accesibilidad: tema claro/oscuro, tamaño del texto, mostrar contraseña y foco.
(function () {
  var raiz = document.documentElement;
  var anuncio = document.getElementById('anuncio');
  function decir(t) { if (anuncio) { anuncio.textContent = ''; setTimeout(function () { anuncio.textContent = t; }, 50); } }
  function guardar(k, v) { try { if (v === null) localStorage.removeItem(k); else localStorage.setItem(k, v); } catch (e) {} }

  /* ----- Tema: Automático -> Claro -> Oscuro ----- */
  var btnTema = document.getElementById('btn-tema');
  var temas = ['auto', 'claro', 'oscuro'];
  var nombres = { auto: 'Automático', claro: 'Claro', oscuro: 'Oscuro' };
  function temaActual() { return raiz.dataset.tema || 'auto'; }
  function pintarTema() { if (btnTema) btnTema.textContent = 'Tema: ' + nombres[temaActual()]; }
  if (btnTema) {
    pintarTema();
    btnTema.addEventListener('click', function () {
      var sig = temas[(temas.indexOf(temaActual()) + 1) % 3];
      if (sig === 'auto') { delete raiz.dataset.tema; guardar('sr-tema', null); } else { raiz.dataset.tema = sig; guardar('sr-tema', sig); }
      pintarTema();
      decir('Tema ' + nombres[sig].toLowerCase());
    });
  }

  /* ----- Tamaño del texto: 100, 115, 130, 150 % ----- */
  var pasos = [100, 115, 130, 150];
  var menos = document.getElementById('btn-menos'), mas = document.getElementById('btn-mas');
  function tam() { var p = parseInt(raiz.style.fontSize, 10); return pasos.indexOf(p) >= 0 ? p : 100; }
  function poner(p) {
    raiz.style.fontSize = p + '%'; guardar('sr-texto', p === 100 ? null : String(p));
    if (menos) menos.disabled = p === pasos[0];
    if (mas) mas.disabled = p === pasos[pasos.length - 1];
    decir('Tamaño del texto ' + p + ' por ciento');
  }
  if (menos && mas) {
    menos.disabled = tam() === pasos[0]; mas.disabled = tam() === pasos[pasos.length - 1];
    menos.addEventListener('click', function () { var i = pasos.indexOf(tam()); if (i > 0) poner(pasos[i - 1]); });
    mas.addEventListener('click', function () { var i = pasos.indexOf(tam()); if (i < pasos.length - 1) poner(pasos[i + 1]); });
  }

  /* ----- Casilla "Mostrar contraseña" ----- */
  document.querySelectorAll('[data-mostrar]').forEach(function (c) {
    c.addEventListener('change', function () {
      document.querySelectorAll(c.getAttribute('data-mostrar')).forEach(function (i) { i.type = c.checked ? 'text' : 'password'; });
    });
  });

  /* ----- Foco: al primer error del formulario; si no hay, al mensaje de la página ----- */
  var primero = document.querySelector('input.invalido, select.invalido');
  var mensaje = document.getElementById('mensaje');
  if (primero) primero.focus(); else if (mensaje) mensaje.focus();
})();
