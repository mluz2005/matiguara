/**
 * audio-gn.js — voz en guaraní para las frases de la pantalla
 * =========================================================================
 * Busca los textos marcados como guaraní (lang="gn" o class="gn") y, si la
 * frase tiene un audio grabado, le agrega un botoncito 🔊 al lado. El niño lo
 * toca y escucha la frase. Funciona también con textos que arma JavaScript
 * (por ejemplo Mati), porque vigila los cambios de la pantalla.
 *
 * Cómo sabe qué audio corresponde: public/audio/gn_indice.json une el texto
 * (sin tildes, mayúsculas ni signos) con el archivo MP3. Ese índice lo arma
 * tools/generar_indice_audio.py desde la planilla de grabación.
 *
 * Frases con parte variable (el nombre del niño, un número, el viaje, la figurita…):
 * no se pueden grabar enteras. public/audio/gn_frases.json dice cómo armarlas con
 * pedacitos: frase grabada + audio del nombre del viaje / de la figurita / del número.
 * Si falta algún pedacito (por ejemplo un número de dos cifras), no se pone el botón.
 *
 * Reglas:
 *   • Respeta el botón 🔊/🔕 del encabezado (localStorage 'matiguara_audio' = '0' → no suena).
 *   • No pone el botón dentro de botones ni enlaces (para no activar sin querer el juego).
 *   • Si el índice o el audio no existen, no pasa nada: la pantalla queda como estaba.
 * =========================================================================
 */
(function () {
  'use strict';

  var tag = document.currentScript;
  var BASE = (tag && tag.getAttribute('data-base')) || '/audio';
  var URL_INDICE = (tag && tag.getAttribute('data-indice')) || (BASE + '/gn_indice.json');
  var URL_FRASES = (tag && tag.getAttribute('data-frases')) || (BASE + '/gn_frases.json');
  var indice = null;
  var frases = [];         // [{re: RegExp, partes: [...]}] — frases armadas con pedacitos
  var variables = {};      // {viaje:{texto normalizado: ruta}, figurita:{...}, n:{'3': ruta}}
  var cola = [];           // pedacitos que faltan por reproducir
  var actual = null;       // Audio que está sonando
  var botonActual = null;
  var pendiente = false;

  function norm(s) {
    return (s || '').normalize('NFD').replace(/\p{M}/gu, '').toLowerCase().replace(/[^\p{L}\p{N}]/gu, '');
  }

  function sinAudio() {
    try { return localStorage.getItem('matiguara_audio') === '0'; } catch (e) { return false; }
  }

  function estilo() {
    var st = document.createElement('style');
    st.textContent =
      '.gn-voz{display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;margin-left:.4rem;' +
      'border-radius:50%;background:#fff;border:2px solid #0E6B7D;color:#0E6B7D;font-size:1rem;line-height:1;' +
      'font-style:normal;font-weight:400;cursor:pointer;vertical-align:middle;user-select:none;' +
      '-webkit-tap-highlight-color:transparent;box-shadow:0 1px 3px rgba(0,0,0,.2)}' +
      '.gn-voz:hover,.gn-voz:focus-visible{background:#FFF3C4;outline:3px solid #FFC94D}' +
      '.gn-voz.suena{background:#FFC94D;animation:gnPulso .8s ease-in-out infinite}' +
      '@keyframes gnPulso{50%{transform:scale(1.12)}}' +
      '@media (prefers-reduced-motion:reduce){.gn-voz.suena{animation:none}}';
    document.head.appendChild(st);
  }

  function parar() {
    cola = [];
    if (actual) { try { actual.pause(); } catch (e) {} actual = null; }
    if (botonActual) { botonActual.classList.remove('suena'); botonActual = null; }
  }

  function sonar(boton) {
    if (sinAudio()) return;
    var ruta = boton.getAttribute('data-gn-audio');
    if (!ruta) return;
    var mismo = botonActual === boton;
    parar();
    if (mismo) return;                       // segundo toque = detener
    cola = ruta.split('|');
    botonActual = boton;
    boton.classList.add('suena');
    siguiente(boton);
  }

  function siguiente(boton) {
    if (botonActual !== boton) return;
    var r = cola.shift();
    if (!r) { parar(); return; }
    var a = new Audio(BASE + '/' + r);
    actual = a;
    a.addEventListener('ended', function () { if (actual === a) siguiente(boton); });
    a.addEventListener('error', function () { if (actual === a) parar(); });
    var p = a.play();
    if (p && p.catch) p.catch(function () { if (actual === a) parar(); });
  }

  function crearBoton(ruta) {
    var b = document.createElement('span');
    b.className = 'gn-voz';
    b.setAttribute('role', 'button');
    b.setAttribute('tabindex', '0');
    b.setAttribute('aria-label', 'Escuchar en guaraní');
    b.setAttribute('data-gn-audio', ruta);
    b.setAttribute('contenteditable', 'false');
    b.textContent = '🔊';
    return b;
  }

  function textoDe(el) {
    var t = '';
    for (var i = 0; i < el.childNodes.length; i++) {
      var n = el.childNodes[i];
      if (n.nodeType === 1 && n.classList && n.classList.contains('gn-voz')) continue;
      t += n.textContent;
    }
    return t;
  }

  // Busca el audio de un texto: primero entero; si no, por plantilla con variables.
  function buscarRuta(texto) {
    var k = norm(texto);
    if (indice[k]) return indice[k];
    for (var i = 0; i < frases.length; i++) {
      var m = frases[i].re.exec(k);
      if (!m) continue;
      var out = [], ok = true;
      for (var j = 0; j < frases[i].partes.length; j++) {
        var p = frases[i].partes[j];
        if (p.charAt(0) !== '@') { out.push(p); continue; }
        var v = p.slice(1), idx = frases[i].vars.indexOf(v);
        var tabla = variables[v] || {};
        var r = idx >= 0 ? tabla[m[idx + 1]] : null;
        if (!r) { ok = false; break; }
        out.push(r);
      }
      if (ok && out.length) return out.join('|');
    }
    return null;
  }

  function prepararFrases(j) {
    variables = (j && j.variables) || {};
    frases = [];
    ((j && j.frases) || []).forEach(function (f) {
      var trozos = f.plantilla.split(/\{(\w+)\}/);   // texto, var, texto, var, texto…
      var vars = [], re = '^';
      for (var i = 0; i < trozos.length; i++) {
        if (i % 2 === 0) re += norm(trozos[i]);
        else { vars.push(trozos[i]); re += '(.+?)'; }
      }
      frases.push({ re: new RegExp(re + '$', 'u'), partes: f.partes, vars: vars });
    });
  }

  function decorar(raiz) {
    if (!indice) return;
    var els = (raiz || document).querySelectorAll('[lang="gn"], .gn');
    for (var i = 0; i < els.length; i++) {
      var el = els[i];
      if (el.closest('button, a, [role="button"], [role="tab"], select, option, input, textarea, .gn-voz')) continue;
      var ruta = buscarRuta(textoDe(el));
      var viejo = null;
      for (var j = 0; j < el.children.length; j++) {
        if (el.children[j].classList.contains('gn-voz')) { viejo = el.children[j]; break; }
      }
      if (!ruta) { if (viejo) viejo.remove(); continue; }
      if (viejo) {
        if (viejo.getAttribute('data-gn-audio') !== ruta) viejo.setAttribute('data-gn-audio', ruta);
        continue;
      }
      el.appendChild(crearBoton(ruta));
    }
  }

  function programar() {
    if (pendiente) return;
    pendiente = true;
    setTimeout(function () { pendiente = false; decorar(document); }, 200);
  }

  function iniciar() {
    var pFrases = fetch(URL_FRASES, { credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .catch(function () { return null; });
    fetch(URL_INDICE, { credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (j) { return pFrases.then(function (f) { prepararFrases(f); return j; }); })
      .then(function (j) {
        if (!j) return;
        indice = j;
        estilo();
        decorar(document);
        new MutationObserver(function (ms) {
          for (var i = 0; i < ms.length; i++) {
            var m = ms[i];
            if (m.type === 'childList') {
              var soloBotones = true;
              m.addedNodes.forEach(function (n) { if (!(n.nodeType === 1 && n.classList.contains('gn-voz'))) soloBotones = false; });
              m.removedNodes.forEach(function (n) { if (!(n.nodeType === 1 && n.classList.contains('gn-voz'))) soloBotones = false; });
              if (soloBotones) continue;
            }
            programar(); return;
          }
        }).observe(document.body, { childList: true, subtree: true, characterData: true });
      })
      .catch(function () { /* sin índice: no hace nada */ });
  }

  function alTocar(ev) {
    var b = ev.target.closest && ev.target.closest('.gn-voz');
    if (!b) return;
    ev.preventDefault(); ev.stopPropagation();
    sonar(b);
  }
  document.addEventListener('click', alTocar, true);
  document.addEventListener('keydown', function (ev) {
    if ((ev.key === 'Enter' || ev.key === ' ') && ev.target.classList && ev.target.classList.contains('gn-voz')) alTocar(ev);
  }, true);

  // Al cambiar de pantalla o pasar a otra pestaña, se corta la voz.
  window.addEventListener('pagehide', parar);
  document.addEventListener('visibilitychange', function () { if (document.hidden) parar(); });

  if (document.body) iniciar(); else document.addEventListener('DOMContentLoaded', iniciar);
})();
