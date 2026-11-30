<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\Institution;
use App\Models\KnowledgeArea;
use App\Models\User;
use App\Models\Invitation; // <-- IMPORTANTE: Agregamos el modelo
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;
use App\Notifications\CustomVerifyCodeNotification;

class RegisteredUserController extends Controller
{
    public function create(Request $request): Response
    {
        $callId = $request->query('call_id');
        $inviteToken = $request->query('invite');
        $invitation = null;

        // Si viene un token de invitación, lo buscamos
        if ($inviteToken) {
            $invitation = Invitation::with(['role', 'institution', 'call'])
                ->where('token', $inviteToken)
                ->whereNull('used_at')
                ->first();

            // Si la invitación tiene una convocatoria asignada, sobreescribimos el call_id
            if ($invitation && $invitation->call_id) {
                $callId = $invitation->call_id;
            }
        }

        return Inertia::render("Auth/Register", [
            'title'         => 'Registro de Postulantes',
            'areas'         => KnowledgeArea::orderBy('name')->get(),
            'institutions'  => Institution::orderBy('name')->select('id', 'name')->where('status', true)->get(),
            'call_id'       => $callId,
            'selected_call' => $callId ? \App\Models\Call::find($callId) : null,
            'invitation'    => $invitation, // <-- Enviamos la invitación a Vue
        ]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $inviteToken = $request->input('invite_token');
        $invitation = null;

        // Si hay una invitación, forzamos los datos en el backend (Seguridad)
        if ($inviteToken) {
            $invitation = Invitation::where('token', $inviteToken)->whereNull('used_at')->firstOrFail();
            
            $data['institution_id'] = $invitation->institution_id;
            $data['call_id'] = $invitation->call_id;
            $data['role'] = $invitation->role->name;
        }

        $roleName = $data['role'] ?? 'Postulante';
        $callId   = $data['call_id'] ?? null;

        unset($data['role'], $data['call_id']);

        $role = Role::where('name', $roleName)->firstOrFail();
        $user = User::create($data);
        $user->assignRole($role);

        // Guardamos la relación en la tabla pivote
        if ($callId) {
            $user->calls()->attach($callId, [
                'status' => 'Pendiente',
            ]);
        }

        // Si se usó una invitación, la marcamos como usada
        if ($invitation) {
            $invitation->update(['used_at' => now()]);
        }

        $code = random_int(100000, 999999);
        $user->verification_code = $code;
        $user->save();

        $user->notify(new CustomVerifyCodeNotification($code));

        Auth::login($user);

        return redirect()->route('verification.code.form');
    }
}