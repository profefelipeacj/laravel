<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function __construct(private readonly JwtService $jwt)
    {
    }

    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'usuario' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'usuario.required' => 'El usuario es obligatorio.',
            'password.required' => 'La contraseña es obligatoria.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Datos inválidos.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $credenciales = $validator->validated();

        // Usamos el proveedor directamente: el guard "web" sí crearía sesión y CSRF,
        // algo que queremos evitar en una API REST stateless.
        $provider = Auth::createUserProvider('users');
        $usuario = $provider?->retrieveByCredentials([
            'usuario' => $credenciales['usuario'],
        ]);

        if (! $usuario
            || ! $provider?->validateCredentials($usuario, ['password' => $credenciales['password']])) {
            return response()->json(['message' => 'Credenciales inválidas.'], 401);
        }

        return response()->json(array_merge(
            ['user' => $this->perfil($usuario)],
            $this->jwt->emitir($usuario)
        ));
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->perfil($request->user()),
        ]);
    }

    public function logout(): JsonResponse
    {
        // El servidor no guarda sesión ni lista negra: el cliente debe borrar el token.
        return response()->json(['message' => 'Token descartado. Elimínalo del cliente.']);
    }

    private function perfil($usuario): array
    {
        return [
            'usuario' => $usuario->getAuthIdentifier(),
            'nombre' => $usuario->nombre,
            'roles' => $usuario->roles,
        ];
    }
}
