@extends('layouts.estudiante')

@section('titulo', '¡Terminaste!')

{{--
    VISTA: estudiante/resumen-v2.blade.php  (REDISEÑO VISUAL — los juegos con niveles)
    =========================================================================
    Reemplaza a resumen.blade.php. Recibe EXACTAMENTE las mismas variables
    ($sesion, $estudiante, $pctOk, $racha, $logrosNuevos, $duracion,
    $siguienteNivel, $nivelParaJugarDeNuevo, $cambioNivel, $nivelDestino) y
    conserva las mismas rutas y formularios (incluida la regla de
    "Encuentra el par": sube / baja / repite). Solo cambia cómo se ve.

    Guaraní: títulos y subtítulos revisados por la persona hablante (planillas de cada juego).
    =========================================================================
--}}

@push('styles')
<link rel="stylesheet" href="{{ asset('css/memoria-v2.css') }}?v=1">
<link rel="stylesheet" href="{{ asset('css/juegos-v2.css') }}?v=1">
<link rel="stylesheet" href="{{ asset('css/laberinto-v2.css') }}?v=1">
@endpush

@section('contenido')

@php
    $tipoMecRes  = $sesion->juego->tipoMecanica?->tipo;
    $esMemoria   = $tipoMecRes === 'memoria';
    $esLaberinto = $tipoMecRes === 'laberinto';
    $detalleLab  = $detalleLaberinto ?? null;

    // Ruta para empezar un nivel, según el juego
    $rutaIniciarRes = fn ($nivelId) => $esMemoria
        ? route('estudiante.memoria.iniciar', ['juego' => $sesion->juego_id, 'nivel' => $nivelId])
        : ($esLaberinto
            ? route('estudiante.laberinto.iniciar', ['juego' => $sesion->juego_id, 'nivel' => $nivelId])
            : route('estudiante.sesion.iniciar', ['juego' => $sesion->juego_id, 'nivel' => $nivelId]));

    // Mundo (colores y escena) según el juego
    if ($esMemoria) {
        $mundoRes = (string) min(5, max(1, (int) ceil($sesion->nivel->numero_nivel / 2)));
        $escenaRes = ['🌴','🌊','🌻','🌈','🌸','⭐'];
    } elseif ($esLaberinto) {
        $mundoRes = 'L';
        $escenaRes = ['🏫','🥯','🌿','🧒','⭐','🏠'];
    } elseif ($sesion->nivel->tiempo_mostrar_ms) {
        $mundoRes = 'F';
        $escenaRes = ['⚡','⭐','✨','💡','🚀','⚡'];
    } else {
        $mundoRes = 'S';
        $escenaRes = ['🌳','🐝','🍎','🌻','🐛','🦋'];
    }

    if ($pctOk >= 80)      { $estrellasRes = 3; $estadoRes = 'feliz'; $tituloEs = '¡Fantástico!'; $tituloGn = '¡Iporãite!'; $subRes = 'Sos un crack de las matemáticas.'; $subGn = 'Nde arandu matemátikape.'; }
    elseif ($pctOk >= 50)  { $estrellasRes = 2; $estadoRes = 'feliz'; $tituloEs = '¡Muy bien!';    $tituloGn = '¡Iporãite!';     $subRes = 'Cada vez lo hacés mejor.'; $subGn = "Ko'ãga iporãve reapo."; }
    else                   { $estrellasRes = 1; $estadoRes = 'idle';  $tituloEs = '¡Buen intento!'; $tituloGn = '¡Erojere porã!'; $subRes = 'La práctica te hace más fuerte.'; $subGn = 'Tembiapo omombareteve.'; }

    // «El camino a la escuela»: las estrellas son las del camino (no el porcentaje de aciertos)
    if ($esLaberinto && $detalleLab && $detalleLab->llego) {
        $subGn = null; // el guaraní de estas frases se revisa con «El camino a la escuela»
        $estrellasRes = max(1, (int) $detalleLab->estrellas);
        $estadoRes    = $estrellasRes >= 2 ? 'feliz' : 'idle';
        if ($estrellasRes === 3)     { $tituloEs = '¡Camino perfecto!';        $tituloGn = '¡Tape iporãitereíva!';   $subRes = 'Llegaste a la escuela sin ayuda.'; }
        elseif ($estrellasRes === 2) { $tituloEs = '¡Llegaste a la escuela!';  $tituloGn = "¡Reguahẽma mbo'ehaópe!";         $subRes = 'Usaste ayudas y llegaste igual.'; }
        else                         { $tituloEs = '¡Llegaste a la escuela!';  $tituloGn = "¡Reguahẽma mbo'ehaópe!";      $subRes = 'Cada camino te enseña algo nuevo.'; }
    }
@endphp

<div class="mv2 mv2-res mv2-w{{ $mundoRes }}" id="mv2Res">

    <div class="mv2-escena" aria-hidden="true">
        @foreach($escenaRes as $i => $adorno)<span class="e{{ $i + 1 }}">{{ $adorno }}</span>@endforeach
    </div>

    <section class="mv2-res-cartel">
        <div class="guara-grande">
            <div class="mv2-guara" data-estado="{{ $estadoRes }}">@include('estudiante._mv2-guara')</div>
        </div>

        <h2>{{ $tituloEs }}</h2>
        <h2 class="gn">{{ $tituloGn }}</h2>
        <p class="sub">{{ $subRes }}</p>
        @if(!empty($subGn))<p class="sub mv2-gn-sub">{{ $subGn }}</p>@endif

        <div class="mv2-estrellas" role="img" aria-label="{{ $estrellasRes }} de 3 estrellas">
            @for($i = 0; $i < 3; $i++)
                <span class="mv2-estrella{{ $i < $estrellasRes ? ' gana' : '' }}" style="--i:{{ $i }}">⭐</span>
            @endfor
        </div>

        {{-- Badge de nivel superado --}}
        @if($sesion->nivel_superado)
            <div class="mv2-res-superado">🎉 ¡Nivel {{ $sesion->nivel->numero_nivel }} superado!
                <small class="mv2-gn-sub d-block">¡Nivel {{ $sesion->nivel->numero_nivel }} oñembohasa!</small>
            </div>
            {{-- Sonido de nivel completado (los cuatro juegos con niveles; «Mati y los números» no pasa por esta pantalla) --}}
            <audio id="snd-nivel" preload="auto">
                <source src="{{ asset('audio/efectos/nivel_completado.mp3') }}" type="audio/mpeg">
            </audio>
        @endif

        {{-- «El camino a la escuela»: ayudas y chipas del camino --}}
        @if($esLaberinto && $detalleLab && $detalleLab->llego)
            <div class="mv2-res-extra">
                @if($detalleLab->chipas_total > 0)
                    <span class="mv2-res-ficha">🥯 {{ $detalleLab->chipas_recogidas }}/{{ $detalleLab->chipas_total }} chipas</span>
                @endif
                @if($detalleLab->pistas_usadas > 0)
                    <span class="mv2-res-ficha">💡 {{ $detalleLab->pistas_usadas }} {{ (int) $detalleLab->pistas_usadas === 1 ? 'pista' : 'pistas' }}</span>
                @endif
                @if($detalleLab->soluciones_mostradas > 0)
                    <span class="mv2-res-ficha">👀 {{ $detalleLab->soluciones_mostradas }} {{ (int) $detalleLab->soluciones_mostradas === 1 ? 'solución vista' : 'soluciones vistas' }}</span>
                @endif
            </div>
        @endif

        {{-- Estadísticas de la sesión --}}
        <div class="mv2-res-stats">
            <div class="mv2-res-stat v"><div class="ico">✅</div><b>{{ $sesion->aciertos }}</b><span>Aciertos</span></div>
            <div class="mv2-res-stat a"><div class="ico">⭐</div><b>{{ $sesion->puntaje_obtenido }}</b><span>Puntos</span></div>
            <div class="mv2-res-stat c"><div class="ico">📊</div><b>{{ $pctOk }}%</b><span>Porcentaje</span></div>
        </div>

        {{-- Racha de días --}}
        @if($racha && $racha->racha_actual_dias > 0)
            <div class="mv2-res-extra">
                <span class="mv2-res-ficha">
                    🔥 {{ $racha->racha_actual_dias }} día{{ $racha->racha_actual_dias > 1 ? 's' : '' }}
                    seguido{{ $racha->racha_actual_dias > 1 ? 's' : '' }} jugando
                </span>
            </div>
        @endif

        {{-- Logros nuevos --}}
        @if($logrosNuevos->isNotEmpty())
            <div class="mv2-res-logros">
                <h5>🎖️ ¡Logros nuevos! <small class="mv2-gn-sub d-block">¡Pyahurei jehecha!</small></h5>
                <div class="mv2-res-extra" style="margin-top:0">
                    @foreach($logrosNuevos as $logro)
                        <span class="mv2-res-ficha">{{ $logro->logro->emoji ?? '🏅' }} {{ $logro->logro->nombre_es }}</span>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Juego y nivel --}}
        <p class="mv2-res-juego">
            <i class="bi bi-controller me-1"></i>
            {{ $sesion->juego->nombre_es }}
            · Nivel {{ $sesion->nivel->numero_nivel }}
            @if($duracion)
                · {{ gmdate('i:s', $duracion) }} minutos
            @endif
        </p>
    </section>

    {{-- Botones de acción --}}
    <div class="mv2-res-botones dos">

        {{-- Pasar al nivel siguiente (aparece cuando se superó este nivel y hay otro) --}}
        @if(!empty($siguienteNivel))
            <div class="ancho">
                <form method="POST"
                      action="{{ $rutaIniciarRes($siguienteNivel->id) }}">
                    @csrf
                    <button type="submit" class="mv2-btn amarillo">
                        <i class="bi bi-skip-forward-fill me-1"></i>
                        ¡Siguiente nivel: {{ $siguienteNivel->numero_nivel }}!
                        <small class="mv2-gn-sub d-block">¡Nivel oúva: {{ $siguienteNivel->numero_nivel }}!</small>
                    </button>
                </form>
            </div>
        @endif

        {{-- Jugar de nuevo. En "Encuentra el par" el botón lleva al nivel que decidió la
             regla (3 ganadas seguidas sube, 2 perdidas seguidas baja); si todavía no
             se cumplió, repite el mismo nivel. --}}
        <div>
            <form method="POST"
                  action="{{ $rutaIniciarRes(($esMemoria || $esLaberinto) ? ($nivelParaJugarDeNuevo ?? $sesion->nivel_id) : $sesion->nivel_id) }}">
                @csrf
                <button type="submit" class="mv2-btn verde">
                    @if(($cambioNivel ?? null) === 'sube')
                        <i class="bi bi-arrow-up-circle me-1"></i>
                        ¡Subir al nivel {{ $nivelDestino->numero_nivel }}!
                    @elseif(($cambioNivel ?? null) === 'baja')
                        <i class="bi bi-arrow-repeat me-1"></i>
                        Practicar en el nivel {{ $nivelDestino->numero_nivel }}
                    @else
                        <i class="bi bi-arrow-clockwise me-1"></i>
                        ¡Jugar de nuevo!
                        <small class="mv2-gn-sub d-block">¡Juego jevy!</small>
                    @endif
                </button>
            </form>
        </div>

        {{-- Elegir otro juego --}}
        <div>
            <a href="{{ route('estudiante.juegos') }}" class="mv2-btn celeste">
                <i class="bi bi-grid me-1"></i>
                Elegir otro juego
            </a>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
@if($sesion->nivel_superado)
// Sonido de nivel completado: respeta el botón de audio del encabezado y no falla si el navegador pide un toque antes.
(function () {
    try {
        if (localStorage.getItem('matiguara_audio') === '0') return;
        var a = document.getElementById('snd-nivel');
        if (!a) return;
        a.volume = 0.8;
        var p = a.play();
        if (p && p.catch) p.catch(function () {});
    } catch (e) {}
})();
@endif
// Festejo (adorno): lluvia de frutas y estrellas si salió bien. Respeta "menos movimiento".
(function () {
    @if($pctOk >= 50)
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var f = ['🎉','⭐','🎈','✨','🍎','🍓','🍌','🍇'];
    var cartel = document.querySelector('.mv2-res-cartel');
    if (!cartel || !cartel.animate) return;
    var r = cartel.getBoundingClientRect();
    var cx = r.left + r.width / 2, cy = r.top + 40;
    var n = @json($pctOk >= 80 ? 40 : 26);
    for (var i = 0; i < n; i++) (function (i) {
        setTimeout(function () {
            var s = document.createElement('span');
            s.className = 'mv2-confeti';
            s.textContent = f[Math.floor(Math.random() * f.length)];
            s.style.left = cx + 'px'; s.style.top = cy + 'px';
            document.body.appendChild(s);
            var a = Math.random() * Math.PI - Math.PI, d = 90 + Math.random() * 220;
            var dx = Math.cos(a) * d, dy = Math.sin(a) * d - 20;
            var an = s.animate([
                { transform: 'translate(-50%,-50%) scale(.3)', opacity: 1 },
                { transform: 'translate(calc(-50% + ' + dx + 'px), calc(-50% + ' + dy + 'px)) scale(1.1) rotate(160deg)', opacity: 1, offset: .5 },
                { transform: 'translate(calc(-50% + ' + dx + 'px), calc(-50% + ' + (dy + 260) + 'px)) scale(.8) rotate(320deg)', opacity: 0 }
            ], { duration: 1500 + Math.random() * 700, easing: 'cubic-bezier(.2,.7,.4,1)' });
            an.onfinish = function () { s.remove(); };
        }, i * 35);
    })(i);
    @endif
})();
</script>
@endpush
