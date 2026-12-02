<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * AudioService y Tone.js los carga una sola vez el layout del estudiante.
 * Si una vista hija los vuelve a incluir, el navegador da
 * «Identifier 'AudioService' has already been declared» y se carga Tone.js dos veces
 * (la segunda, desde un CDN externo).
 *
 * Esta prueba revisa el código de las vistas; no ejecuta el navegador.
 */
class ScriptsAudioUnaSolaVezTest extends TestCase
{
    private function vistas(): array
    {
        $base = dirname(__DIR__, 2) . '/resources/views';
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
        $archivos = [];
        foreach ($it as $f) {
            if ($f->isFile() && str_ends_with($f->getFilename(), '.blade.php')) {
                $archivos[] = $f->getPathname();
            }
        }
        return $archivos;
    }

    public function test_el_layout_carga_audio_service_y_tone_una_sola_vez()
    {
        $layout = file_get_contents(dirname(__DIR__, 2) . '/resources/views/layouts/estudiante.blade.php');
        $this->assertSame(1, substr_count($layout, "asset('js/audio-service.js')"));
        $this->assertSame(1, substr_count($layout, "asset('js/Tone.js')"));
    }

    public function test_ninguna_vista_hija_vuelve_a_cargarlos()
    {
        $revisadas = 0;
        foreach ($this->vistas() as $ruta) {
            $texto = file_get_contents($ruta);
            if (strpos($texto, "@extends('layouts.estudiante')") === false) {
                continue;
            }
            $revisadas++;
            $nombre = basename($ruta);
            $this->assertStringNotContainsString('audio-service.js', $texto, "{$nombre} vuelve a cargar audio-service.js");
            $this->assertDoesNotMatchRegularExpression('/\btone(\.js|\/)/i', $texto, "{$nombre} vuelve a cargar Tone.js");
        }
        $this->assertGreaterThan(0, $revisadas, 'No se encontró ninguna vista que extienda layouts.estudiante');
    }
}
