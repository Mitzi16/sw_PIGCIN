<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\KnowledgeArea;
use App\Http\Requests\StoreKnowledgeAreaRequest;
use App\Http\Requests\UpdateKnowledgeAreaRequest;
use Inertia\Inertia;
use App\Exports\KnowledgeSubAreaExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Auth;

class KnowledgeSubAreaController extends Controller
{
    private KnowledgeArea $model;
    private string $source;
    private string $routeName;
    private string $module = 'knowledgeSubArea';

    public function __construct()
    {
        $this->middleware('auth');
        $this->source = 'Catalogs/KnowledgeSubArea/';
        $this->model = new KnowledgeArea();
        $this->routeName = 'knowledgeSubArea.';

        $this->middleware("permission:{$this->module}.index")->only(['index', 'show']);
        $this->middleware("permission:{$this->module}.store")->only(['store', 'create']);
        $this->middleware("permission:{$this->module}.update")->only(['update', 'edit']);
        $this->middleware("permission:{$this->module}.delete")->only(['destroy']);
    }

    public function index(Request $request)
    {
        $direction = $request->direction ?? 'desc';
        $order = $request->order ?? 'created_at';
        $user = $request->user();

        // 👇 Cargamos la relación 'creator.calls' (plural) para poder sacar la convocatoria
        $query = $this->model->with(['parent', 'creator.institution', 'creator.calls']);

        if ($user->hasRole('SuperAdmin')) {
            $query->whereNotNull('knowledge_areas.parent_id');
        } else {
            $query->where('knowledge_areas.institution_id', $user->institution_id)
                ->whereNotNull('knowledge_areas.parent_id');
        }

        // Búsqueda
        $query->when($request->search, function ($q, $search) {
            if ($search != '') {
                $q->where(function ($subQuery) use ($search) {
                    $subQuery->where('knowledge_areas.name', 'LIKE', '%' . $search . '%')
                        ->orWhere('knowledge_areas.description', 'LIKE', '%' . $search . '%');
                });
            }
        });

        // Ordenamiento
        if ($order === 'parent') {
            $query->leftJoin('knowledge_areas as parents', 'parents.id', '=', 'knowledge_areas.parent_id')
                ->orderBy('parents.name', $direction)
                ->select('knowledge_areas.*');
        } else {
            $query->orderBy("knowledge_areas.$order", $direction);
        }

        $records = $query->paginate(8)->withQueryString()->through(
            function ($data) {
                $creator = $data->creator;
                $callName = null;

                // Sacamos el nombre de la primera convocatoria si es que tiene
                if ($creator && $creator->calls && $creator->calls->isNotEmpty()) {
                    $callName = $creator->calls->first()->title;
                }

                return [
                    'id' => $data->id,
                    'name' => $data->name,
                    'description' => $data->description,
                    'parent' => $data->parent?->name,
                    'creator_name' => $creator ? $creator->name : 'Sistema',
                    'creator_institution' => ($creator && $creator->institution)
                        ? $creator->institution->name
                        : 'Sin institución',
                    'call_name' => $callName, // 👈 Agregamos este campo
                ];
            }
        );

        return Inertia::render("{$this->source}Index", [
            'subareas'   => $records,
            'title'      => 'Gestión de Áreas Prioritarias',
            'routeName'  => $this->routeName,
            'search'     => $request->search ?? '',
            'direction'  => $direction,
        ]);
    }


    public function create()
    {
        $user = Auth::user();

        $areasQuery = KnowledgeArea::whereNull('parent_id');

        // 👇 CORREGIDO: Solo los programas de SU institución
        if (!$user->hasRole('SuperAdmin')) {
            $areasQuery->where('institution_id', $user->institution_id);
        }

        return Inertia::render("{$this->source}Create", [
            'title'     => 'Agregar Área Prioritaria',
            'routeName' => $this->routeName,
            'areas'     => $areasQuery->get()
        ]);
    }

    public function store(StoreKnowledgeAreaRequest $request)
    {
        $data = $request->validated();
        $user = $request->user();

        if (!$user->hasRole('SuperAdmin')) {
            $data['institution_id'] = $user->institution_id;
        }

        // 👇 Guardamos el ID del usuario que lo creó
        $data['created_by'] = $user->id;

        $this->model->create($data);

        return redirect()->route("{$this->routeName}index")->with('success', 'SubÁrea de conocimiento creada con éxito!');
    }

    public function edit(KnowledgeArea $knowledgeSubArea)
    {
        $user = Auth::user();

        if (!$user->hasRole('SuperAdmin') && $knowledgeSubArea->institution_id !== $user->institution_id) {
            abort(403, 'No tienes permiso para editar este registro.');
        }

        $knowledgeSubArea->load('parent');

        $areasQuery = KnowledgeArea::whereNull('parent_id');

        // 👇 CORREGIDO: Solo los programas de SU institución
        if (!$user->hasRole('Super Admin')) {
            $areasQuery->where('institution_id', $user->institution_id);
        }

        return Inertia::render("{$this->source}Edit", [
            'title'     => 'Editar SubÁrea de conocimiento',
            'subarea'   => $knowledgeSubArea,
            'routeName' => $this->routeName,
            'areas'     => $areasQuery->get()
        ]);
    }

    public function update(UpdateKnowledgeAreaRequest $request, KnowledgeArea $knowledgeSubArea)
    {
        $user = $request->user();

        if (!$user->hasRole('SuperAdmin') && $knowledgeSubArea->institution_id !== $user->institution_id) {
            abort(403, 'No tienes permiso para actualizar este registro.');
        }

        $knowledgeSubArea->update($request->validated());
        return redirect()->route("{$this->routeName}index")->with('success', 'Área de conocimiento modificada con éxito!');
    }

    public function destroy(KnowledgeArea $knowledgeSubArea)
    {
        $user = Auth::user();

        if (!$user->hasRole('SuperAdmin') && $knowledgeSubArea->institution_id !== $user->institution_id) {
            abort(403, 'No tienes permiso para eliminar este registro.');
        }

        $knowledgeSubArea->delete();
        return redirect()->route("{$this->routeName}index")->with('success', 'Área de conocimiento eliminada con éxito');
    }

    public function export()
    {
        $user = Auth::user();
        $institutionId = $user->hasRole('SuperAdmin') ? null : $user->institution_id;

        return Excel::download(new KnowledgeSubAreaExport($institutionId), 'subareas_de_conocimiento.xlsx');
    }
}
