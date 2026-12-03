<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\Institution;
use App\Models\KnowledgeArea;
use App\Models\User;
use App\Models\Invitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;
use App\Notifications\CustomVerifyCodeNotification;
use App\Models\Call;

class RegisteredUserController extends Controller
{
    public function create(Request $request): Response
    {
        $callId = $request->query('call_id');
        $inviteToken = $request->query('invite');
        $invitation = null;

        if ($inviteToken) {
            // Ya no cargamos 'role', ahora es role_ids
            $invitation = Invitation::with(['institution', 'call'])
                ->where('token', $inviteToken)
                ->whereNull('used_at')
                ->first();

            if ($invitation && $invitation->call_id) {
                $callId = $invitation->call_id;
            }
        }

        return Inertia::render("Auth/Register", [
            'title'         => 'Registro de Postulantes',
            'areas'         => KnowledgeArea::orderBy('name')->get(),
            'institutions'  => Institution::orderBy('name')->select('id', 'name')->where('status', true)->get(),
            'call_id'       => $callId,
            'selected_call' => $callId ? Call::find($callId) : null,
            'invitation'    => $invitation,
            'available_calls' => Call::where('status', true)->get(),
        ]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $inviteToken = $request->input('invite_token');
        $invitation = null;
        $rolesToAssign = [];

        if ($inviteToken) {
            $invitation = Invitation::where('token', $inviteToken)->whereNull('used_at')->firstOrFail();
            $data['institution_id'] = $invitation->institution_id;
            $data['call_id'] = $invitation->call_id;
            
            // Obtenemos los NOMBRES de los roles a partir de los IDs guardados en el JSON
            if (!empty($invitation->role_ids)) {
                $rolesToAssign = Role::whereIn('id', $invitation->role_ids)->pluck('name')->toArray();
            }
        }

        $callId = $data['call_id'] ?? null;

        // 🔍 VERIFICAMOS SI EL USUARIO YA EXISTE
        $existingUser = User::where('email', $data['email'])->first();

        if ($existingUser) {
            if (!Hash::check($data['password'], $existingUser->password)) {
                return back()->withErrors([
                    'email' => 'Este correo ya está registrado. Verifica que la contraseña sea correcta.',
                ]);
            }
            $user = $existingUser;
            Auth::login($user);
        } else {
            unset($data['role'], $data['call_id']);
            
            $user = User::create($data);
            
            // Si venía de invitación, asignamos todos los roles (Tallerista, Conferencista, etc.)
            if (!empty($rolesToAssign)) {
                $user->syncRoles($rolesToAssign); 
            } else {
                // Si es registro normal sin invitación
                $role = Role::where('name', 'Postulante')->first();
                if ($role) $user->assignRole($role);
            }

            $code = random_int(100000, 999999);
            $user->verification_code = $code;
            $user->save();
            $user->notify(new CustomVerifyCodeNotification($code));
            
            Auth::login($user);
        }

        // 🎯 VINCULAMOS A LA CONVOCATORIA
        if ($callId) {
            $yaInscrito = $user->calls()->where('call_id', $callId)->exists();
            if (!$yaInscrito) {
                $user->calls()->attach($callId, ['status' => 'Pendiente']);
            }
        }

        if ($invitation) {
            $invitation->update(['used_at' => now()]);
        }

        if ($existingUser && $existingUser->email_verified_at) {
            return redirect()->route('dashboard')->with('success', 'Te has inscrito a la convocatoria exitosamente.');
        }

        return redirect()->route('verification.code.form');
    }

    public function enroll(Request $request): RedirectResponse
    {
        $request->validate([
            'call_id' => 'required|exists:calls,id',
            'role' => 'required|string',
        ]);

        $user = Auth::user();
        $yaInscrito = $user->calls()->where('call_id', $request->call_id)->exists();
        
        if ($yaInscrito) {
            return back()->withErrors(['call_id' => 'Ya estás inscrito en esta convocatoria.']);
        }

        $user->calls()->attach($request->call_id, ['status' => 'Pendiente']);
        
        if (!$user->hasRole($request->role)) {
            $user->assignRole($request->role);
        }

        return redirect()->route('dashboard')->with('success', 'Inscripción exitosa a la convocatoria.');
    }
}