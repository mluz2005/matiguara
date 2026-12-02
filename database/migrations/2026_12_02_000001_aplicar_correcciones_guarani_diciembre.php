<?php

use App\Support\EnunciadosGuarani;
use App\Support\Numeros\TextosNumeros;
use App\Support\TarjetasGuarani;
use App\Support\TextosCamino;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * MIGRACIÓN (solo DATOS): correcciones del guaraní, verificadas por la persona hablante — 2026-12-02
 * =========================================================================
 * Los textos nuevos ya están en las fuentes únicas (App\Support\TextosCamino, TextosNumeros,
 * TarjetasGuarani). Esta migración los lleva a la base de datos que ya existe:
 *
 *   1. juegos          → instrucciones_gn de «El camino a la escuela», «Mati y los números»,
 *                        «Flash Matemático» y «Encuentra el par».
 *   2. contenido_nivel → enunciado_gn de los 738 problemas de «El camino a la escuela».
 *   3. catalogo_logros → nombre_gn y descripcion_gn de las 4 medallas del camino.
 *   4. tarjetas_nivel  → nombre_gn de los objetos de «Encuentra el par» (regla, cuaderno, calculadora).
 *   5. contenido_nivel → enunciado_gn de «Flash Matemático» (grado 1), con «Ndemandu'ake».
 *
 * Todo se busca por nombre en castellano, nunca por id. Es seguro repetirla.
 * «down» no restaura el texto anterior.
 * =========================================================================
 */
return new class extends Migration
{
    public const INSTRUCCIONES_FLASH_GN = "¡Emaña porã umi papapýre, okañýta hína! Ndemandu'ake hesekuéra ha eiporavo osẽva.";
    public const INSTRUCCIONES_PAR_GN   = "Embojere mokõi kuatiañembosarai ha ejuhu umi ojoguáva opa mboyve aravo.";

    public function up(): void
    {
        $this->juegos();
        $this->problemasDelCamino();
        $this->medallasDelCamino();
        $this->tarjetas();
        $this->flash();
    }

    public function down(): void
    {
        // Intencionalmente vacío (ver nota arriba).
    }

    private function juegos(): void
    {
        if (!Schema::hasTable('juegos')) return;

        DB::table('juegos')->where('nombre_es', 'El camino a la escuela')
            ->update(['instrucciones_gn' => TextosCamino::INSTRUCCIONES_GN]);

        DB::table('juegos')->where('nombre_es', TextosNumeros::NOMBRE_ES)
            ->update(['instrucciones_gn' => TextosNumeros::INSTRUCCIONES_GN]);

        DB::table('juegos')->where('nombre_es', 'Flash Matemático')
            ->update(['instrucciones_gn' => self::INSTRUCCIONES_FLASH_GN]);

        DB::table('juegos')->where('nombre_es', 'Encuentra el par')
            ->update(['instrucciones_gn' => self::INSTRUCCIONES_PAR_GN]);
    }

    private function problemasDelCamino(): void
    {
        if (!Schema::hasTable('juegos') || !Schema::hasTable('contenido_nivel')) return;

        $juegoId = DB::table('juegos')->where('nombre_es', 'El camino a la escuela')->value('id');
        if (!$juegoId) return;

        $filas = DB::table('contenido_nivel as c')
            ->join('niveles as n', 'n.id', '=', 'c.nivel_id')
            ->where('n.juego_id', $juegoId)
            ->select('c.id', 'c.enunciado_es', 'c.enunciado_gn')
            ->orderBy('c.id')
            ->get();

        foreach ($filas as $f) {
            $nuevo = TextosCamino::enunciado((string) $f->enunciado_es);
            if ($nuevo !== null && $f->enunciado_gn !== $nuevo) {
                DB::table('contenido_nivel')->where('id', $f->id)->update(['enunciado_gn' => $nuevo]);
            }
        }
    }

    private function medallasDelCamino(): void
    {
        if (!Schema::hasTable('catalogo_logros')) return;

        $conDescripcion = Schema::hasColumn('catalogo_logros', 'descripcion_gn');
        foreach (TextosCamino::MEDALLAS as $nombreEs => [$nombreGn, $descripcionGn]) {
            $cambios = ['nombre_gn' => $nombreGn];
            if ($conDescripcion) {
                $cambios['descripcion_gn'] = $descripcionGn;
            }
            DB::table('catalogo_logros')->where('nombre_es', $nombreEs)->update($cambios);
        }
    }

    private function tarjetas(): void
    {
        if (!Schema::hasTable('tarjetas_nivel')) return;

        foreach (TarjetasGuarani::OBJETOS as $valor => $nombreGn) {
            DB::table('tarjetas_nivel')
                ->where('tipo_contenido', 'objeto')->where('valor', (string) $valor)
                ->where(fn ($q) => $q->whereNull('nombre_gn')->orWhere('nombre_gn', '!=', $nombreGn))
                ->update(['nombre_gn' => $nombreGn]);
        }
    }

    private function flash(): void
    {
        if (!Schema::hasTable('juegos') || !Schema::hasTable('contenido_nivel')) return;

        $juegoId = DB::table('juegos')->where('nombre_es', 'Flash Matemático')->value('id');
        if (!$juegoId) return;

        $filas = DB::table('contenido_nivel as c')
            ->join('niveles as n', 'n.id', '=', 'c.nivel_id')
            ->where('n.juego_id', $juegoId)
            ->where('n.grado', 1)
            ->where('c.operador', '+')
            ->whereNull('c.operador_2')
            ->select('c.id', 'c.enunciado_gn', 'c.valor_a', 'c.valor_b', 'n.numero_nivel')
            ->get();

        foreach ($filas as $f) {
            $nuevo = EnunciadosGuarani::flashBase((int) $f->numero_nivel, (int) $f->valor_a, (int) $f->valor_b);
            if ($nuevo !== null && $f->enunciado_gn !== $nuevo) {
                DB::table('contenido_nivel')->where('id', $f->id)->update(['enunciado_gn' => $nuevo]);
            }
        }
    }
};
