<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\Institution;
use App\Models\Call;
use Spatie\Permission\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth;

class InvitationController extends Controller
{
    public function index(): Response
    {
        $user = Auth::user();

        $query = Invitation::with(['role', 'institution', 'call', 'creator'])
            ->orderBy('created_at', 'desc');

        // 👇 FILTRO ESTRICTO 👇
        // Si el usuario es Admin, SOLO ve las invitaciones que él mismo creó.
        // Jamás verá las del SuperAdmin ni las que tengan user_id nulo.
        if (!$user->hasRole('SuperAdmin') && !$user->hasRole('Super Admin')) {
            $query->where('user_id', $user->id);
        }

        $invitations = $query->paginate(10);

        return Inertia::render('Admin/Invitations/Index', [
            'title' => 'Gestión de Invitaciones',
            'invitations' => $invitations,
        ]);
    }

    public function create(): Response
    {
        $user = Auth::user();

        $rolesQuery = Role::query();
        if (!$user->hasRole('SuperAdmin') && !$user->hasRole('Super Admin')) {
            $rolesQuery->whereNotIn('name', ['SuperAdmin', 'Super Admin', 'Admin']);
        }

        return Inertia::render('Admin/Invitations/Create', [
            'title' => 'Generar Enlace de Invitación',
            'roles' => $rolesQuery->get(),
            'institutions' => Institution::where('status', true)->orderBy('name')->get(),
            'calls' => Call::orderBy('title')->get(), // Asegúrate que sea 'title' o 'name' según tu BD
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'role_id' => 'required|exists:roles,id',
            'institution_id' => 'required|exists:institutions,id',
            'call_id' => 'nullable|exists:calls,id',
        ]);

        // Validación extra: Si es Admin, obligar a que sea su misma institución
        if (!$user->hasRole('SuperAdmin') && !$user->hasRole('Super Admin') && $validated['institution_id'] != $user->institution_id) {
            return redirect()->back()->withErrors(['institution_id' => 'Solo puedes generar invitaciones para tu institución.']);
        }

        $invitation = Invitation::create([
            'token' => Str::random(40),
            'role_id' => $validated['role_id'],
            'institution_id' => $validated['institution_id'],
            'call_id' => $validated['call_id'],
            'user_id' => $user->id, // 👈 GUARDAMOS AL CREADOR AQUÍ
        ]);

        $url = route('register') . '?invite=' . $invitation->token;

        return redirect()->route('invitation.index')->with('success', 'Invitación generada: ' . $url);
    }
}
