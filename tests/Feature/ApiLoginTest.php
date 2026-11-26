<?php

namespace Tests\Feature;

use Firebase\JWT\JWT;
use Tests\TestCase;

class ApiLoginTest extends TestCase
{
    private string $productosOriginales;

    protected function setUp(): void
    {
        parent::setUp();

        // El CRUD de la API escribe en database/productos.json: lo dejamos como estaba.
        $this->productosOriginales = (string) file_get_contents(database_path('productos.json'));
    }

    protected function tearDown(): void
    {
        file_put_contents(database_path('productos.json'), $this->productosOriginales, LOCK_EX);

        parent::tearDown();
    }

    public function test_login_devuelve_un_jwt_y_me_devuelve_el_usuario(): void
    {
        $login = $this->postJson('/api/login', [
            'usuario' => 'admin',
            'password' => '123456',
        ]);

        $login->assertOk()
            ->assertJsonPath('user.usuario', 'admin')
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonStructure(['access_token', 'expires_in', 'exp']);

        $this->withToken($login->json('access_token'))
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.usuario', 'admin')
            ->assertJsonPath('data.roles.0', 'admin');
    }

    public function test_credenciales_invalidas_devuelven_401_y_validacion_422(): void
    {
        $this->postJson('/api/login', [
            'usuario' => 'admin',
            'password' => 'incorrecta',
        ])->assertUnauthorized()->assertJson(['message' => 'Credenciales inválidas.']);

        $this->postJson('/api/login', [
            'usuario' => 'admin',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_las_rutas_de_productos_requieren_token(): void
    {
        $this->getJson('/api/productos')->assertUnauthorized();

        // Sin header Accept también debe ser JSON, no un redirect al login web.
        $this->get('/api/productos')->assertUnauthorized()->assertHeader('Content-Type', 'application/json');
    }

    public function test_un_token_modificado_no_autentica(): void
    {
        $token = $this->postJson('/api/login', [
            'usuario' => 'demo',
            'password' => 'demo123',
        ])->assertOk()->json('access_token');

        $partes = explode('.', $token);
        $partes[2] = strrev($partes[2]);

        $this->withToken(implode('.', $partes))
            ->getJson('/api/me')
            ->assertUnauthorized();
    }

    public function test_un_token_expirado_no_autentica(): void
    {
        $ahora = time();

        $token = JWT::encode([
            'iss' => 'http://localhost',
            'iat' => $ahora - 7200,
            'nbf' => $ahora - 7200,
            'exp' => $ahora - 3600,
            'sub' => 'admin',
        ], (string) config('jwt.secret'), 'HS256');

        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_crud_rest_de_productos_con_jwt(): void
    {
        $token = $this->postJson('/api/login', [
            'usuario' => 'admin',
            'password' => '123456',
        ])->assertOk()->json('access_token');

        $creado = $this->withToken($token)->postJson('/api/productos', [
            'nombre' => 'Producto API',
            'precio' => 12345,
            'stock' => 7,
        ])->assertCreated()->assertJsonPath('data.nombre', 'Producto API');

        $id = $creado->json('data.id');

        $this->withToken($token)->getJson("/api/productos/{$id}")
            ->assertOk()
            ->assertJsonPath('data.id', $id);

        $this->withToken($token)->putJson("/api/productos/{$id}", [
            'nombre' => 'Producto API editado',
            'precio' => 15000,
            'stock' => 9,
        ])->assertOk()->assertJsonPath('data.stock', 9);

        $this->withToken($token)->deleteJson("/api/productos/{$id}")->assertNoContent();
        $this->withToken($token)->getJson("/api/productos/{$id}")->assertNotFound();

        $this->withToken($token)->postJson('/api/productos', [
            'nombre' => 'Incompleto',
        ])->assertUnprocessable()->assertJsonValidationErrors(['precio', 'stock']);
    }
}
