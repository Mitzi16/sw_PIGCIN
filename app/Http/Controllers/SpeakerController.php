<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSpeakerRequest;
use App\Http\Requests\UpdateSpeakerRequest;
use App\Models\Speaker;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request; // 👈 FALTABA ESTA IMPORTACIÓN
use Inertia\Inertia;
use Inertia\Response; // 👈 FALTABA ESTA IMPORTACIÓN

class SpeakerController extends Controller
{
    public function index(Request $request): Response
    {
        $user = Auth::user();

        // 1. Iniciamos la consulta base
        $query = Speaker::with(['call', 'institution'])
            ->where('user_id', $user->id) // 👈 SOLO las ponencias de este usuario
            ->whereNotNull('call_id');    // 👈 SOLO si tiene convocatoria asignada

        // 2. Aplicar filtros de búsqueda
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('topic_name', 'like', '%' . $request->search . '%')
                    ->orWhere('specialty', 'like', '%' . $request->search . '%');
            });
        }

        // 3. Filtrar por tipo (tallerista o conferencista)
        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        // 4. Paginar los resultados
        $speakers = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        return Inertia::render('Speakers/Index', [
            'title' => 'Mis Ponencias',
            'speakers' => $speakers,
            'filters' => $request->only(['search', 'type']),
        ]);
    }

    public function create()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->load(['institution', 'knowledgeArea', 'calls']);

        // Si no está inscrito en ninguna convocatoria, lo regresamos
        if ($user->calls->isEmpty()) {
            return redirect()
                ->route('speakers.index')
                ->with('success', 'Debes estar inscrito en al menos una convocatoria para registrar ponencias.');
        }

        return Inertia::render('Speakers/Create', [
            'calls' => $user->calls->map(fn(\App\Models\Call $c) => [
                'id'   => $c->id,
                'name' => $c->name,
            ])->values(),
            'userName'         => $user->name,
            'institutionName'  => $user->institution?->name ?? 'Sin institución registrada',
            'defaultSpecialty' => $user->knowledgeArea?->name ?? '',
        ]);
    }

    public function store(StoreSpeakerRequest $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $user->load('institution');

        $data = $request->validated();
        $data['user_id']                = $user->id;
        $data['institution_provenance'] = $user->institution?->name ?? 'Sin institución registrada';

        Speaker::create($data);

        return redirect()
            ->route('speakers.index')
            ->with('success', 'Ponencia registrada correctamente.');
    }

    public function edit(Speaker $speaker)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Seguridad: Evitar que un usuario edite ponencias de otro
        abort_unless($speaker->user_id === $user->id, 403);

        $user->load(['institution', 'calls']);

        return Inertia::render('Speakers/Edit', [
            'speaker' => [
                'id'         => $speaker->id,
                'type'       => $speaker->type,
                'topic_name' => $speaker->topic_name,
                'hours'      => $speaker->hours,
                'full_name'  => $speaker->full_name,
                'specialty'  => $speaker->specialty,
                'call_id'    => $speaker->call_id,
            ],
            'calls' => $user->calls->map(fn(\App\Models\Call $c) => [
                'id'   => $c->id,
                'name' => $c->name,
            ])->values(),
            'institutionName' => $user->institution?->name ?? 'Sin institución registrada',
        ]);
    }

    public function update(UpdateSpeakerRequest $request, Speaker $speaker)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Seguridad: Evitar que un usuario actualice ponencias de otro
        abort_unless($speaker->user_id === $user->id, 403);

        $speaker->update($request->validated());

        return redirect()
            ->route('speakers.index')
            ->with('success', 'Ponencia actualizada.');
    }

    public function destroy(Speaker $speaker)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Seguridad: Evitar que un usuario elimine ponencias de otro
        abort_unless($speaker->user_id === $user->id, 403);

        $speaker->delete();

        return redirect()
            ->route('speakers.index')
            ->with('success', 'Ponencia eliminada.');
    }
}