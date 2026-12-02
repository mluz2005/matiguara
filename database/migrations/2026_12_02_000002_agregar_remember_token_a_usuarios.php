<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agrega la columna remember_token a «usuarios».
 *
 * El login de adultos (docentes, administradora y familias con cuenta) tiene la casilla «Recordarme».
 * Al tildarla, Laravel guarda un token en usuarios.remember_token; como la columna no existía, la
 * actualización fallaba con «Unknown column 'remember_token'» (error 500, registrado el 21/11/2026) y
 * el valor del token quedaba escrito en storage/logs/laravel.log dentro del SQL del error.
 *
 * Es idempotente: si la columna ya existe (por ejemplo, agregada a mano en el hosting), no hace nada.
 * Los estudiantes no usan «Recordarme» (EstudianteProvider lo desactiva).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('usuarios') && !Schema::hasColumn('usuarios', 'remember_token')) {
            Schema::table('usuarios', function (Blueprint $table) {
                $table->rememberToken();   // VARCHAR(100) NULL
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('usuarios') && Schema::hasColumn('usuarios', 'remember_token')) {
            Schema::table('usuarios', function (Blueprint $table) {
                $table->dropColumn('remember_token');
            });
        }
    }
};
