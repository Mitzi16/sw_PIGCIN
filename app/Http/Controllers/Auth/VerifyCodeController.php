<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class VerifyCodeController extends Controller
{
    /**
     * Muestra el formulario para ingresar el código.
     */
    public function show()
    {
        // Si el usuario ya está verificado, lo mandamos directo al dashboard
        if (Auth::check() && Auth::user()->email_verified_at) {
            return redirect()->route('dashboard');
        }

        // Renderiza el componente Vue
        return Inertia::render('Auth/VerifyCode');
    }

    /**
     * Procesa el código enviado por el usuario.
     */
    public function verify(Request $request)
    {
        $request->validate([
            'code' => 'required|string'
        ]);

        $user = Auth::user();

        // Verificamos si el código coincide con el de la base de datos
        if ($user->verification_code === $request->code) {
            
            // Marcamos al usuario como verificado
            $user->email_verified_at = now();
            $user->verification_code = null; // Limpiamos el código
            $user->save();

            // Redirigimos al dashboard (perfil)
            return redirect()->route('dashboard')->with('status', '¡Cuenta verificada con éxito!');
        }

        // Si el código es incorrecto, regresamos con error
        return back()->withErrors(['code' => 'El código ingresado es incorrecto o ha expirado.']);
    }
}