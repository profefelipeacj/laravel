<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as Validador;

class ProductoController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => Producto::obtenerTodos(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validador = $this->validar($request);

        if ($validador->fails()) {
            return $this->errores($validador);
        }

        $producto = Producto::crear($validador->validated());

        return response()->json(['success' => true, 'data' => $producto], 201);
    }

    public function show(string $id): JsonResponse
    {
        $producto = Producto::obtenerPorId($id);

        if (! $producto) {
            return $this->noEncontrado();
        }

        return response()->json(['success' => true, 'data' => $producto]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        if (! Producto::obtenerPorId($id)) {
            return $this->noEncontrado();
        }

        $validador = $this->validar($request);

        if ($validador->fails()) {
            return $this->errores($validador);
        }

        Producto::actualizar($id, $validador->validated());

        return response()->json([
            'success' => true,
            'data' => Producto::obtenerPorId($id),
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        if (! Producto::obtenerPorId($id)) {
            return $this->noEncontrado();
        }

        Producto::eliminar($id);

        return response()->json(null, 204);
    }

    private function validar(Request $request): Validador
    {
        return Validator::make($request->all(), [
            'nombre' => ['required', 'string', 'max:255'],
            'precio' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
        ]);
    }

    private function errores(Validador $validador): JsonResponse
    {
        return response()->json([
            'message' => 'Datos inválidos.',
            'errors' => $validador->errors(),
        ], 422);
    }

    private function noEncontrado(): JsonResponse
    {
        return response()->json(['message' => 'Producto no encontrado.'], 404);
    }
}
