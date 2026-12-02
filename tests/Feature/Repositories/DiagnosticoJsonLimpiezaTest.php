<?php

namespace Tests\Feature\Repositories;

use App\Services\DiagnosticoIAService;
use ReflectionMethod;

/**
 * La respuesta de la API puede venir envuelta en un bloque Markdown (```json ... ```).
 * La limpieza debe quitar el bloque SIN tocar los espacios ni las palabras del texto
 * (si se pierden las comillas invertidas del patrón, el diagnóstico sale con las palabras pegadas
 * o cae siempre al respaldo local).
 */
class DiagnosticoJsonLimpiezaTest extends RepositorioTestCase
{
    private function extraer(string $texto): array
    {
        $svc = app(DiagnosticoIAService::class);
        $m = new ReflectionMethod($svc, 'validarYExtraer');
        $m->setAccessible(true);
        return $m->invoke($svc, $texto);
    }

    public function test_la_limpieza_conserva_los_espacios_con_y_sin_bloque_markdown()
    {
        $json = '{"fortalezas":"Resuelve sumas con ayuda","dificultades":"Confunde las llevadas en json","recomendacion":"Practicar de a poco"}';
        $fence = str_repeat(chr(96), 3);

        foreach ([$json, $fence . "json\n" . $json . "\n" . $fence, $fence . "\n" . $json . "\n" . $fence] as $texto) {
            $r = $this->extraer($texto);
            $this->assertSame('Resuelve sumas con ayuda', $r['fortalezas']);
            $this->assertSame('Confunde las llevadas en json', $r['dificultades']);
            $this->assertSame('Practicar de a poco', $r['recomendacion']);
        }
    }
}
