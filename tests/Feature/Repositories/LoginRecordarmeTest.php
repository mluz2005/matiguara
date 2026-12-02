<?php

namespace Tests\Feature\Repositories;

use App\Models\Usuario;
use Illuminate\Support\Facades\Schema;

/**
 * «Recordarme» en el login de adultos: la tabla usuarios debe tener la columna remember_token
 * (su ausencia provocó un error 500 en producción el 21/11/2026) y el token no debe salir en el JSON.
 */
class LoginRecordarmeTest extends RepositorioTestCase
{
    public function test_la_tabla_usuarios_tiene_la_columna_remember_token()
    {
        $this->assertTrue(Schema::hasColumn('usuarios', 'remember_token'));
    }

    public function test_el_login_con_recordarme_guarda_el_token_y_no_falla()
    {
        $this->post(route('login.post'), [
            'email'     => 'docente1@unae.edu.py',
            'password'  => 'Docente123!',
            'recuerdar' => '1',
        ])->assertStatus(302);

        $this->assertAuthenticated();
        $u = Usuario::where('email', 'docente1@unae.edu.py')->firstOrFail();
        $this->assertNotEmpty($u->remember_token);
    }

    public function test_el_login_sin_recordarme_no_crea_token()
    {
        $this->post(route('login.post'), [
            'email'    => 'docente1@unae.edu.py',
            'password' => 'Docente123!',
        ])->assertStatus(302);

        $this->assertAuthenticated();
        $this->assertEmpty(Usuario::where('email', 'docente1@unae.edu.py')->firstOrFail()->remember_token);
    }

    public function test_el_token_no_se_serializa()
    {
        $u = Usuario::where('email', 'docente1@unae.edu.py')->firstOrFail();
        $u->forceFill(['remember_token' => 'secreto'])->save();

        $this->assertArrayNotHasKey('remember_token', $u->fresh()->toArray());
        $this->assertArrayNotHasKey('password_hash', $u->fresh()->toArray());
    }
}
