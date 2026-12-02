{{--
    PARCIAL: partials/audio-gn.blade.php
    =========================================================================
    Voz en guaraní: agrega un botón 🔊 junto a cada frase en guaraní que tenga
    audio grabado (ver public/js/audio-gn.js y public/audio/gn_indice.json y gn_frases.json).
    Se incluye en el layout del estudiante y en las pantallas de ingreso.
    =========================================================================
--}}
<script src="{{ asset('js/audio-gn.js') }}?v=2" data-base="{{ asset('audio') }}" data-indice="{{ asset('audio/gn_indice.json') }}?v=2" data-frases="{{ asset('audio/gn_frases.json') }}?v=2" defer></script>
