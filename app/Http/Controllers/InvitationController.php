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

        $query = Invitation::with(['institution', 'call', 'creator'])
            ->orderBy('created_at', 'desc');

        if (!$user->hasRole('SuperAdmin') && !$user->hasRole('Super Admin')) {
            $query->where('user_id', $user->id);
        }

        $invitations = $query->paginate(10);

        // 👇 Asegúrate de tener estas dos líneas 👇
        $allRoles = Role::all()->pluck('name', 'id');

        return Inertia::render('Admin/Invitations/Index', [
            'title' => 'Gestión de Invitaciones',
            'invitations' => $invitations,
            'allRoles' => $allRoles // 👈 Enviando la variable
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
            'calls' => Call::orderBy('title')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'role_ids'       => ['required', 'array', 'min:1'],
            'role_ids.*'     => ['integer', 'exists:roles,id'],
            'institution_id' => ['required', 'exists:institutions,id'],
            'call_id'        => ['nullable', 'exists:calls,id'],
        ]);

        if (!$user->hasRole('SuperAdmin') && !$user->hasRole('Super Admin') && $validated['institution_id'] != $user->institution_id) {
            return redirect()->back()->withErrors(['institution_id' => 'Solo puedes generar invitaciones para tu institución.']);
        }

        // ✅ CREACIÓN CORRECTA
        $invitation = Invitation::create([
            'token'          => Str::random(40),
            'role_ids'       => $validated['role_ids'], // Guardamos el array en formato JSON
            'institution_id' => $validated['institution_id'],
            'call_id'        => $validated['call_id'],
            'user_id'        => $user->id,
        ]);

        // ❌ ELIMINADO: $user->syncRoles($request->role_ids);
        // ¡Ojo! Aquí estaba tu error principal. Le estabas cambiando los roles 
        // al administrador que creaba la invitación en lugar de guardarlos en la invitación.

        $url = route('register') . '?invite=' . $invitation->token;

        return redirect()->route('invitation.index')->with('success', 'Invitación generada: ' . $url);
    }
}
