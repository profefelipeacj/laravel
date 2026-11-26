<?php

namespace Tests\Feature;

use Tests\TestCase;

class LoginTest extends TestCase
{
    public function test_el_panel_esta_protegido_y_el_login_muestra_la_suma(): void
    {
        $this->get('/panel')->assertRedirect(route('login'));

        $this->get('/login')
            ->assertOk()
            ->assertSee('¿cuánto es');
    }

    public function test_puede_iniciar_sesion_cerrarla_y_volver_a_quedar_fuera(): void
    {
        $this->get('/login');

        $captcha = session('login.captcha');

        $this->post('/login', [
            'usuario' => 'admin',
            'password' => '123456',
            'captcha' => $captcha['a'] + $captcha['b'],
        ])->assertRedirect(route('panel'));

        $this->assertAuthenticated();

        $this->get('/panel')
            ->assertOk()
            ->assertSee('Administrador');

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get('/panel')->assertRedirect(route('login'));
    }

    public function test_un_captcha_incorrecto_no_autentica(): void
    {
        $this->get('/login');

        $this->from('/login')->post('/login', [
            'usuario' => 'admin',
            'password' => '123456',
            'captcha' => 999,
        ])->assertRedirect('/login')->assertSessionHasErrors('captcha');

        $this->assertGuest();
    }

    public function test_una_contrasena_incorrecta_no_autentica(): void
    {
        $this->get('/login');

        $captcha = session('login.captcha');

        $this->from('/login')->post('/login', [
            'usuario' => 'admin',
            'password' => 'incorrecta',
            'captcha' => $captcha['a'] + $captcha['b'],
        ])->assertRedirect('/login')->assertSessionHasErrors('credenciales');

        $this->assertGuest();
    }
}
