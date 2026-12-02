<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * El índice de voz en guaraní (public/audio/gn_indice.json) debe apuntar solo a audios que existen
 * y sus claves deben estar normalizadas (minúsculas, sin tildes ni signos) como lo hace audio-gn.js.
 */
class AudioGnIndiceTest extends TestCase
{
    private function indice(): array
    {
        $ruta = dirname(__DIR__, 2) . '/public/audio/gn_indice.json';
        $this->assertFileExists($ruta);
        $j = json_decode(file_get_contents($ruta), true);
        $this->assertIsArray($j);
        return $j;
    }

    public function test_cada_entrada_apunta_a_un_mp3_que_existe()
    {
        $base = dirname(__DIR__, 2) . '/public/audio/';
        foreach ($this->indice() as $clave => $ruta) {
            $this->assertFileExists($base . $ruta, "Falta el audio de «{$clave}»");
            $this->assertStringEndsWith('.mp3', $ruta);
        }
    }

    public function test_las_claves_estan_normalizadas()
    {
        foreach (array_keys($this->indice()) as $clave) {
            $this->assertSame(1, preg_match('/^[\p{L}\p{N}]+$/u', (string) $clave), $clave);
            $this->assertSame(mb_strtolower((string) $clave), (string) $clave, $clave);
            $this->assertSame(0, preg_match('/\p{M}/u', \Normalizer::normalize((string) $clave, \Normalizer::FORM_D)), $clave);
        }
    }

    public function test_hay_audio_para_las_frases_principales()
    {
        $this->assertGreaterThan(150, count($this->indice()));
    }

    private function frases(): array
    {
        $ruta = dirname(__DIR__, 2) . '/public/audio/gn_frases.json';
        $this->assertFileExists($ruta);
        $j = json_decode(file_get_contents($ruta), true);
        $this->assertIsArray($j);
        $this->assertArrayHasKey('frases', $j);
        $this->assertArrayHasKey('variables', $j);
        return $j;
    }

    public function test_las_frases_armadas_apuntan_a_mp3_que_existen()
    {
        $base = dirname(__DIR__, 2) . '/public/audio/';
        $j = $this->frases();
        $this->assertNotEmpty($j['frases']);
        foreach ($j['frases'] as $f) {
            $this->assertNotEmpty($f['partes'], $f['plantilla']);
            foreach ($f['partes'] as $p) {
                if ($p[0] === '@') {
                    $this->assertNotEmpty($j['variables'][substr($p, 1)] ?? [], "Sin audios para {$p} en «{$f['plantilla']}»");
                } else {
                    $this->assertFileExists($base . $p);
                }
            }
        }
        foreach ($j['variables'] as $nombre => $tabla) {
            foreach ($tabla as $clave => $ruta) {
                $this->assertFileExists($base . $ruta, "Falta el audio de {$nombre} «{$clave}»");
            }
        }
    }

    public function test_los_numerales_cubren_del_0_al_9()
    {
        $n = $this->frases()['variables']['n'] ?? [];
        for ($i = 0; $i <= 9; $i++) {
            $this->assertArrayHasKey((string) $i, $n);
        }
    }

    public function test_los_nombres_de_archivo_no_llevan_tildes_ni_caracteres_raros()
    {
        // Windows y algunos ZIP rompen los nombres con tildes (suma_fruta_limón.mp3); en el hosting se distingue mayúsculas.
        $base = dirname(__DIR__, 2) . '/public/audio/';
        $rutas = array_values($this->indice());
        foreach ($this->frases()['frases'] as $f) {
            foreach ($f['partes'] as $p) { if ($p[0] !== '@') { $rutas[] = $p; } }
        }
        foreach ($this->frases()['variables'] as $tabla) { $rutas = array_merge($rutas, array_values($tabla)); }
        foreach ($rutas as $r) {
            $this->assertMatchesRegularExpression('/^[A-Za-z0-9_\/.\-]+$/', $r, "Nombre de archivo con caracteres no permitidos: {$r}");
        }
    }
}
