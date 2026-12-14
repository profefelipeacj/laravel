<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function mostrarFormulario(Request $request)
    {
        $this->generarCaptcha($request);

        return view('login');
    }

    public function autenticar(Request $request)
    {
        $datos = $request->validate([
            'usuario' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'captcha' => ['required', 'integer'],
        ], [
            'usuario.required' => 'Escribe tu usuario.',
            'password.required' => 'Escribe tu contraseña.',
            'captcha.required' => 'Resuelve la suma para continuar.',
            'captcha.integer' => 'La respuesta de la suma debe ser un número entero.',
        ]);

        $captcha = $request->session()->get('login.captcha');

        if (! is_array($captcha)
            || ! isset($captcha['respuesta'])
            || ! Hash::check((string) $datos['captcha'], (string) $captcha['respuesta'])) {
            // Nueva operación para no repetir siempre la misma suma.
            $this->generarCaptcha($request);

            return redirect()->route('login')
                ->withInput($request->except('password', 'captcha'))
                ->withErrors(['captcha' => 'La suma es incorrecta. Prueba con la nueva operación.']);
        }

        $credenciales = [
            'usuario' => $datos['usuario'],
            'password' => $datos['password'],
        ];

        if (! Auth::attempt($credenciales, $request->boolean('recordar'))) {
            $this->generarCaptcha($request);

            return redirect()->route('login')
                ->withInput($request->except('password', 'captcha'))
                ->withErrors(['credenciales' => 'Usuario o contraseña incorrectos.']);
        }

        // Auth::attempt() ya regeneró el ID de sesión al autenticar.
        // Solo renovamos el token CSRF (regenerate() haría una segunda
        // regeneración de ID y puede perder la sesión autenticada).
        $request->session()->regenerateToken();

        return redirect()->intended(route('panel'))
            ->with('success', '¡Bienvenido, '.Auth::user()->nombre.'!');
    }

    public function cerrarSesion(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Sesión cerrada correctamente.');
    }

    public function panel()
    {
        return view('panel', ['usuario' => Auth::user()]);
    }

    private function generarCaptcha(Request $request): void
    {
        $a = random_int(1, 9);
        $b = random_int(1, 9);

        $request->session()->put('login.captcha', [
            'a' => $a,
            'b' => $b,
            // La respuesta correcta vive en el servidor; al cliente solo le llega la suma.
            'respuesta' => Hash::make((string) ($a + $b)),
        ]);
    }
}
