<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;

/**
 * Usuario leído desde database/usuarios.json.
 * Implementa el contrato de Laravel para poder usar Auth::attempt(), Auth::user(), etc.
 */
class UsuarioJson implements AuthenticatableContract
{
    use Authenticatable;

    public function __construct(
        public string $usuario,
        public string $password,
        public string $nombre = '',
        public array $roles = [],
        public ?string $remember_token = null,
    ) {
    }

    public static function desdeArray(array $datos): self
    {
        return new self(
            usuario: (string) ($datos['usuario'] ?? ''),
            password: (string) ($datos['password'] ?? ''),
            nombre: (string) ($datos['nombre'] ?? $datos['usuario'] ?? ''),
            roles: (array) ($datos['roles'] ?? []),
            remember_token: isset($datos['remember_token']) ? (string) $datos['remember_token'] : null,
        );
    }

    public function toArray(): array
    {
        return [
            'usuario' => $this->usuario,
            'password' => $this->password,
            'nombre' => $this->nombre,
            'roles' => $this->roles,
            'remember_token' => $this->remember_token,
        ];
    }

    // El trait Authenticatable usa getKeyName() como identificador de sesión.
    public function getKeyName(): string
    {
        return 'usuario';
    }

    public function tieneRol(string $rol): bool
    {
        return in_array($rol, $this->roles, true);
    }
}
