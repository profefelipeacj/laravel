<?php

namespace App\Http\Controllers;

use App\Models\Persona;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersonaController extends Controller
{
    /**
     * Listado paginado de personas.
     */
    public function index(): View
    {
        $personas = Persona::orderBy('id')->paginate(10);

        return view('personas.index', compact('personas'));
    }

    /**
     * Formulario de creación.
     */
    public function create(): View
    {
        return view('personas.create');
    }

    /**
     * Guarda una nueva persona en MariaDB.
     */
    public function store(Request $request): RedirectResponse
    {
        Persona::create($this->validar($request));

        return redirect()
            ->route('personas.index')
            ->with('success', 'Persona registrada correctamente.');
    }

    /**
     * Muestra una persona (Route Model Binding por {persona}).
     */
    public function show(Persona $persona): View
    {
        return view('personas.show', compact('persona'));
    }

    /**
     * Formulario de edición.
     */
    public function edit(Persona $persona): View
    {
        return view('personas.edit', compact('persona'));
    }

    /**
     * Actualiza la persona en MariaDB.
     */
    public function update(Request $request, Persona $persona): RedirectResponse
    {
        $persona->update($this->validar($request));

        return redirect()
            ->route('personas.index')
            ->with('success', 'Persona actualizada correctamente.');
    }

    /**
     * Elimina la persona de MariaDB.
     */
    public function destroy(Persona $persona): RedirectResponse
    {
        $persona->delete();

        return redirect()
            ->route('personas.index')
            ->with('success', 'Persona eliminada correctamente.');
    }

    /**
     * Validación común para crear y actualizar.
     */
    private function validar(Request $request): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'apellido' => ['required', 'string', 'max:255'],
        ], [
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.string' => 'El nombre debe ser un texto válido.',
            'nombre.max' => 'El nombre no puede superar los 255 caracteres.',
            'apellido.required' => 'El apellido es obligatorio.',
            'apellido.string' => 'El apellido debe ser un texto válido.',
            'apellido.max' => 'El apellido no puede superar los 255 caracteres.',
        ]);
    }
}
