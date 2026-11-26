<?php

namespace App\Providers;

use App\Models\UsuarioJson;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

/**
 * Proveedor de usuarios para el guard "web": lee los usuarios desde un archivo JSON.
 */
class JsonUserProvider implements UserProvider
{
    public function __construct(private readonly string $ruta)
    {
    }

    public function retrieveById($identifier): ?Authenticatable
    {
        return $this->usuarios()->first(
            fn (UsuarioJson $usuario) => hash_equals((string) $usuario->getAuthIdentifier(), (string) $identifier)
        );
    }

    public function retrieveByToken($identifier, $token): ?Authenticatable
    {
        if (! is_string($token) || $token === '') {
            return null;
        }

        return $this->usuarios()->first(
            fn (UsuarioJson $usuario) => hash_equals((string) $usuario->getAuthIdentifier(), (string) $identifier)
                && hash_equals((string) $usuario->getRememberToken(), $token)
        );
    }

    public function updateRememberToken(Authenticatable $user, $token): void
    {
        if (! $user instanceof UsuarioJson) {
            return;
        }

        $usuarios = $this->usuarios()->map(function (UsuarioJson $actual) use ($user, $token) {
            if ($actual->getAuthIdentifier() === $user->getAuthIdentifier()) {
                $actual->remember_token = $token;
            }

            return $actual;
        });

        $this->guardar($usuarios);
    }

    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials): ?Authenticatable
    {
        $usuario = $credentials['usuario'] ?? null;

        if (! is_string($usuario) || $usuario === '') {
            return null;
        }

        return $this->usuarios()->first(
            fn (UsuarioJson $actual) => hash_equals((string) $actual->getAuthIdentifier(), $usuario)
        );
    }

    public function validateCredentials(Authenticatable $user, #[\SensitiveParameter] array $credentials): bool
    {
        $plain = $credentials['password'] ?? null;
        $hash = $user->getAuthPassword();

        if (! is_string($plain) || $plain === '' || ! is_string($hash) || $hash === '') {
            return false;
        }

        // Recomendado: contraseña hasheada (bcrypt/argon).
        if (str_starts_with($hash, '$2y$') || str_starts_with($hash, '$argon2')) {
            return Hash::check($plain, $hash);
        }

        // Compatibilidad con JSON de práctica que guarde la contraseña en texto plano.
        return hash_equals($hash, $plain);
    }

    public function rehashPasswordIfRequired(
        Authenticatable $user,
        #[\SensitiveParameter] array $credentials,
        bool $force = false
    ): void {
        // No reescribimos el JSON automáticamente al iniciar sesión.
    }

    private function usuarios(): Collection
    {
        if (! is_file($this->ruta)) {
            return collect();
        }

        $contenido = file_get_contents($this->ruta);
        $datos = json_decode($contenido ?: '[]', true);

        if (! is_array($datos)) {
            return collect();
        }

        return collect($datos)
            ->filter(fn ($fila) => is_array($fila) && isset($fila['usuario'], $fila['password']))
            ->map(fn (array $fila) => UsuarioJson::desdeArray($fila))
            ->values();
    }

    private function guardar(Collection $usuarios): void
    {
        $json = $usuarios
            ->map(fn (UsuarioJson $usuario) => $usuario->toArray())
            ->all();

        file_put_contents(
            $this->ruta,
            json_encode(
                $json,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ).PHP_EOL,
            LOCK_EX
        );
    }
}
