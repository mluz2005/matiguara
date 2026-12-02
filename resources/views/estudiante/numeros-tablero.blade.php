@extends('layouts.estudiante')

@section('titulo', 'Mati y los números — MatiGuarã')

{{-- Música de fondo propia (audio/musica/mati_y_los_numeros.mp3), a volumen bajo y con botón para silenciarla, para no tapar la voz de Mati. No depende de las respuestas: no hay sonidos de acierto ni de error. --}}
@section('musica_propia', '1')

{{--
    VISTA: estudiante/numeros-tablero.blade.php — «Mati y los números» (tamizaje)
    =========================================================================
    Variables: $sesion, $juego, $config (las arma NumerosController::mostrarTablero).
    Toda la lógica vive en public/js/numeros.js y los estilos en public/css/numeros.css
    (aislados bajo #nm-root). La pantalla ocupa toda la ventana, como «El camino a la escuela».
    No hay puntos, estrellas ni resultados a la vista: solo preguntas y una figurita al final.
    Guaraní revisado (planilla Guarani_MatiYLosNumeros_revisado): los textos vienen de
    App\Support\Numeros\TextosNumeros y llegan a numeros.js por NM_CFG.tx.
    =========================================================================
--}}

@push('styles')
<link rel="stylesheet" href="{{ asset('css/numeros.css') }}?v=2">
<style>
    .decoracion-lateral,
    .header-estudiante,
    .franja-frutas,
    .nav-inferior { display: none !important; }
    body main.container-fluid {
        position: static !important; z-index: auto !important;
        max-width: none !important; padding: 0 !important; margin: 0 !important;
    }
    html, body { overflow: hidden; height: 100%; overscroll-behavior: none; }
</style>
@endpush

@section('contenido')
<div id="nm-root">
 <header class="nm-top">
  <button class="nm-ib" id="nm-salir" type="button" aria-label="Salir del juego">← <span>Salir</span></button>
  <div class="nm-prog" role="progressbar" aria-label="Avance del viaje" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><i id="nm-prog-bar"></i></div>
  <button class="nm-ib" id="nm-musica" type="button" aria-pressed="true" aria-label="Música de fondo">🎵</button>
  <button class="nm-ib" id="nm-voz" type="button" aria-pressed="true" aria-label="Voz de Mati">🔊</button>
 </header>

 <main class="nm-escena" id="nm-escena" aria-live="polite"></main>

 <div class="nm-aviso" id="nm-aviso" hidden role="status"></div>
 <audio id="nm-fondo" loop preload="none">
  <source src="{{ asset('audio/musica/mati_y_los_numeros.mp3') }}" type="audio/mpeg">
 </audio>
</div>
@endsection

@push('scripts')
<script>window.NM_CFG = @json($config);</script>
<script src="{{ asset('js/numeros.js') }}?v=2"></script>
<script>
// Música de fondo de «Mati y los números»: arranca con el primer toque (los navegadores no dejan antes),
// a volumen bajo, y se silencia con el botón 🎵. Comparte la preferencia 'matiguara_musica' con los demás juegos.
(function () {
    var m = document.getElementById('nm-fondo'), b = document.getElementById('nm-musica');
    if (!m || !b) return;
    m.volume = 0.15;
    var activa = true;
    try { activa = localStorage.getItem('matiguara_musica') !== '0'; } catch (e) {}
    function pintar() {
        b.setAttribute('aria-pressed', activa ? 'true' : 'false');
        b.textContent = activa ? '🎵' : '🔇';
    }
    function sonar() {
        if (!activa || !m.paused) return;
        var p = m.play();
        if (p && p.catch) p.catch(function () {});
    }
    pintar();
    document.addEventListener('click', sonar);
    document.addEventListener('touchend', sonar);
    b.addEventListener('click', function () {
        activa = !activa;
        try { localStorage.setItem('matiguara_musica', activa ? '1' : '0'); } catch (e) {}
        if (activa) { sonar(); } else { m.pause(); }
        pintar();
    });
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) { m.pause(); } else { sonar(); }
    });
})();
</script>
@endpush
