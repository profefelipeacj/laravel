<?php

namespace Tests\Feature;

use App\Models\Persona;
use App\Models\UsuarioJson;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): UsuarioJson
    {
        return new UsuarioJson('admin', 'no-usada-en-la-prueba', 'Administrador', ['admin']);
    }

    public function test_un_invitado_es_redirigido_al_login(): void
    {
        $this->get('/personas')->assertRedirect(route('login'));
    }

    public function test_el_listado_muestra_las_personas(): void
    {
        Persona::create(['nombre' => 'Ana', 'apellido' => 'Pérez']);

        $this->actingAs($this->admin())
            ->get('/personas')
            ->assertOk()
            ->assertSee('Administración de Personas')
            ->assertSee('Ana')
            ->assertSee('Pérez');
    }

    public function test_crea_una_persona_y_valida_los_campos(): void
    {
        $this->actingAs($this->admin())
            ->post('/personas', ['nombre' => 'Luis', 'apellido' => 'Gómez'])
            ->assertRedirect(route('personas.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('personas', [
            'nombre' => 'Luis',
            'apellido' => 'Gómez',
        ]);

        $this->from('/personas/create')
            ->post('/personas', ['nombre' => '', 'apellido' => ''])
            ->assertRedirect('/personas/create')
            ->assertSessionHasErrors(['nombre', 'apellido']);

        $this->assertDatabaseCount('personas', 1);
    }

    public function test_muestra_edita_y_elimina_una_persona(): void
    {
        $persona = Persona::create(['nombre' => 'Ana', 'apellido' => 'Pérez']);

        $this->actingAs($this->admin());

        $this->get("/personas/{$persona->id}")
            ->assertOk()
            ->assertSee('Ana')
            ->assertSee('Pérez');

        $this->get("/personas/{$persona->id}/edit")
            ->assertOk()
            ->assertSee('value="Ana"', false);

        $this->put("/personas/{$persona->id}", [
            'nombre' => 'Ana María',
            'apellido' => 'Pérez López',
        ])->assertRedirect(route('personas.index'));

        $this->assertDatabaseHas('personas', [
            'id' => $persona->id,
            'nombre' => 'Ana María',
            'apellido' => 'Pérez López',
        ]);

        $this->delete("/personas/{$persona->id}")
            ->assertRedirect(route('personas.index'));

        $this->assertDatabaseMissing('personas', ['id' => $persona->id]);
    }
}
