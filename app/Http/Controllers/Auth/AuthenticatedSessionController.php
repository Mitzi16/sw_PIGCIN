<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        // 👇 LÓGICA PARA INSCRIBIR AUTOMÁTICAMENTE 👇
        $pendingCallId = Session::pull('pending_call_id'); // Sacamos el ID y lo borramos de la sesión

        if ($pendingCallId) {
            $user = Auth::user();
            // Verificamos que no esté ya inscrito
            if (!$user->calls()->where('call_id', $pendingCallId)->exists()) {
                $user->calls()->attach($pendingCallId, ['status' => 'Pendiente']);
                return redirect()->route('dashboard')->with('success', '¡Bienvenido de nuevo! Te has inscrito a la convocatoria exitosamente.');
            }
        }

        return redirect()->intended(RouteServiceProvider::HOME);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}