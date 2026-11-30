<?php

namespace App\Http\Controllers;

use App\Models\KnowledgeArea;
use App\Http\Requests\StoreKnowledgeAreaRequest;
use App\Http\Requests\UpdateKnowledgeAreaRequest;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\KnowledgeAreaExport;
use Illuminate\Support\Facades\Auth;

class KnowledgeAreaController extends Controller
{
    private KnowledgeArea $model;
    private string $source;
    private string $routeName;
    private string $module = 'knowledgeArea';

    public function __construct()
    {
        $this->middleware('auth');
        $this->source = 'Catalogs/KnowledgeArea/';
        $this->model = new KnowledgeArea();
        $this->routeName = 'knowledgeArea.';
    }

    public function index(Request $request)
    {
        $direction = $request->direction ?? 'desc';
        $order = $request->order ?? 'created_at';
        $user = $request->user();

        // 👇 LA CLAVE ESTÁ AQUÍ: Agregar 'creator.calls' al with
        $query = $this->model->with(['creator.institution', 'creator.calls'])
            ->whereNull('parent_id'); // Solo programas principales

        // Filtro por institución si no es SuperAdmin
        if (!$user->hasRole('SuperAdmin') && !$user->hasRole('Super Admin')) {
            $query->where('institution_id', $user->institution_id);
        }

        // Búsqueda
        $query->when($request->search, function ($q, $search) {
            if ($search != '') {
                $q->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'LIKE', '%' . $search . '%')
                        ->orWhere('description', 'LIKE', '%' . $search . '%');
                });
            }
        });

        $records = $query->orderBy($order, $direction)->paginate(8)->withQueryString()->through(
            function ($data) {
                $creator = $data->creator;
                $callName = null;

                // 👇 Extraemos el nombre de la convocatoria
                if ($creator && $creator->calls && $creator->calls->isNotEmpty()) {
                    $callName = $creator->calls->first()->title;
                }

                return [
                    'id' => $data->id,
                    'name' => $data->name,
                    'description' => $data->description,
                    'creator_name' => $creator ? $creator->name : 'Sistema',
                    'creator_institution' => ($creator && $creator->institution)
                        ? $creator->institution->name
                        : 'Sin institución',
                    'call_name' => $callName, // 👈 Aquí enviamos el nombre
                ];
            }
        );

        return Inertia::render("{$this->source}Index", [
            'areas'      => $records,
            'title'      => 'Gestión de Programas de Estudio',
            'routeName'  => $this->routeName,
            'search'     => $request->search ?? '',
            'direction'  => $direction,
        ]);
    }

    public function create()
    {
        return Inertia::render("{$this->source}Create", [
            'title'          => 'Agregar Programa de Estudio',
            'routeName'      => $this->routeName
        ]);
    }

    public function store(StoreKnowledgeAreaRequest $request)
    {
        $data = $request->validated();
        $user = $request->user();

        // Si no es Super Admin, forzamos su institution_id
        if (!$user->hasRole('SuperAdmin')) {
            $data['institution_id'] = $user->institution_id;
        }

        // 👇 Guardamos el ID del usuario que lo creó
        $data['created_by'] = $user->id;

        KnowledgeArea::create($data);

        return redirect()->route("{$this->routeName}index")->with('success', 'Programa de estudio creado con éxito!');
    }

    public function edit(KnowledgeArea $knowledgeArea)
    {
        // Validación de seguridad
        if (!Auth::user()->hasRole('SuperAdmin') && $knowledgeArea->institution_id !== Auth::user()->institution_id) {
            abort(403, 'No tienes permiso para editar este registro.');
        }

        return Inertia::render("{$this->source}Edit", [
            'title'          => 'Editar programa de estudio',
            'area'           => $knowledgeArea,
            'routeName'      => $this->routeName
        ]);
    }

    public function update(UpdateKnowledgeAreaRequest $request, KnowledgeArea $knowledgeArea)
    {
        // Validación de seguridad
        if (!$request->user()->hasRole('SuperAdmin') && $knowledgeArea->institution_id !== $request->user()->institution_id) {
            abort(403, 'No tienes permiso para modificar este registro.');
        }

        $knowledgeArea->update($request->validated());
        return redirect()->route("{$this->routeName}index")->with('success', 'Programa de estudio modificado con éxito!');
    }

    public function destroy(KnowledgeArea $knowledgeArea)
    {
        // Validación de seguridad
        if (!Auth::user()->hasRole('SuperAdmin') && $knowledgeArea->institution_id !== Auth::user()->institution_id) {
            abort(403, 'No tienes permiso para eliminar este registro.');
        }

        $knowledgeArea->delete();
        return redirect()->route("{$this->routeName}index")->with('success', 'Programa de estudio eliminado con éxito');
    }

    public function export()
    {
        $user = Auth::user();
        $institutionId = $user->hasRole('SuperAdmin') ? null : $user->institution_id;

        return Excel::download(new KnowledgeAreaExport($institutionId), 'Programas de Estudio.xlsx');
    }
}
