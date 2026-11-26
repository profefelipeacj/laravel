<?php

namespace App\Providers;

use App\Providers\JsonUserProvider;
use App\Services\JwtService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Permite usar 'driver' => 'json' en config/auth.php.
        Auth::provider('json', function ($app, array $config) {
            return new JsonUserProvider($config['ruta'] ?? database_path('usuarios.json'));
        });

        // Guard "api": resuelve al usuario desde el token Bearer sin iniciar sesión.
        Auth::viaRequest('jwt', function (Request $request) {
            $token = $request->bearerToken();

            if (! $token) {
                return null;
            }

            $claims = app(JwtService::class)->validar($token);

            if (! $claims || ! isset($claims['sub']) || ! is_string($claims['sub'])) {
                return null;
            }

            return Auth::createUserProvider('users')?->retrieveById($claims['sub']);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
