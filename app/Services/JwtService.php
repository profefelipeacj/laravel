<?php

namespace App\Services;

use App\Models\UsuarioJson;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use RuntimeException;
use Throwable;

/**
 * Emisión y validación de tokens JWT (HS256).
 * No usa sesiones: toda la información del usuario viaja firmada en el token.
 */
class JwtService
{
    /**
     * @return array{access_token: string, token_type: string, expires_in: int, exp: int}
     */
    public function emitir(UsuarioJson $usuario): array
    {
        $ahora = time();
        $ttl = max(1, (int) config('jwt.ttl', 60));
        $exp = $ahora + ($ttl * 60);

        $payload = [
            'iss' => (string) config('jwt.issuer'),
            'iat' => $ahora,
            'nbf' => $ahora,
            'exp' => $exp,
            'jti' => bin2hex(random_bytes(16)),
            'sub' => (string) $usuario->getAuthIdentifier(),
            'nombre' => $usuario->nombre,
            'roles' => $usuario->roles,
        ];

        return [
            'access_token' => JWT::encode($payload, $this->secret(), (string) config('jwt.algo', 'HS256')),
            'token_type' => 'Bearer',
            'expires_in' => $ttl * 60,
            'exp' => $exp,
        ];
    }

    /**
     * Devuelve los claims si la firma, el algoritmo, la vigencia y el emisor son válidos.
     *
     * @return array<string, mixed>|null
     */
    public function validar(string $token): ?array
    {
        try {
            $claims = JWT::decode(
                $token,
                new Key($this->secret(), (string) config('jwt.algo', 'HS256'))
            );

            $datos = (array) $claims;

            if (($datos['iss'] ?? null) !== (string) config('jwt.issuer')) {
                return null;
            }

            return $datos;
        } catch (Throwable) {
            // Firma inválida, token expirado, formato incorrecto, etc.
            return null;
        }
    }

    private function secret(): string
    {
        $secret = config('jwt.secret');

        if (! is_string($secret) || strlen($secret) < 32) {
            throw new RuntimeException('Configura JWT_SECRET con al menos 32 caracteres en el archivo .env.');
        }

        return $secret;
    }
}
