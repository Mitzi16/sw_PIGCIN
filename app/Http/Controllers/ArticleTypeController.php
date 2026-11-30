<?php

namespace App\Http\Controllers;

use App\Exports\ArticleTypeExport;
use App\Models\ArticleType;
use App\Http\Requests\StoreArticleTypeRequest;
use App\Http\Requests\UpdateArticleTypeRequest;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use App\Services\ArticleService;
use Illuminate\Support\Facades\Auth;
use Exception;

class ArticleTypeController extends Controller
{
    private ArticleType $model;
    private string $source;
    private string $routeName;
    private string $module = 'articleType';
    protected ArticleService $service;

    public function __construct(ArticleService $service)
    {
        $this->middleware('auth');
        $this->source = 'Catalogs/ArticleType/';
        $this->model = new ArticleType();
        $this->routeName = 'articleType.';
        $this->middleware("permission:{$this->module}.index")->only(['index', 'show']);
        $this->middleware("permission:{$this->module}.store")->only(['store', 'create']);
        $this->middleware("permission:{$this->module}.update")->only(['update', 'edit']);
        $this->middleware("permission:{$this->module}.delete")->only(['destroy']);
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $search = $request->input('search');
        $type = $request->input('type', 'tipos');

        $isSuperAdmin = $user->hasRole('SuperAdmin') || $user->hasRole('Super Admin');

        if ($type === 'administradores' && $isSuperAdmin) {
            // ... (tu lógica de administradores)
        }

        // Lógica para Tipos de Artículos
        // 👇 Usamos 'creator' y la relación anidada 'institution' y 'calls' del modelo User
        $query = $this->model->newQuery()->with(['creator.institution', 'creator.calls']);

        $query->when($search, function ($q, $search) {
            $q->where('name', 'LIKE', "%{$search}%");
        });

        $records = $query->orderBy('id', 'desc')->paginate(8)->withQueryString()->through(
            function ($data) {
                // Extraemos el usuario creador
                $creator = $data->creator;

                // Validamos la convocatoria (recuerda que en tu User es una colección por el belongsToMany)
                $callName = null;
                if ($creator && $creator->calls && $creator->calls->isNotEmpty()) {
                    $callName = $creator->calls->first()->title;
                }

                return [
                    'id' => $data->id,
                    'name' => $data->name,

                    // Nombre del creador (o Sistema si no hay)
                    'creator_name' => $creator ? $creator->name : 'Sistema',

                    // Institución del creador
                    'creator_institution' => ($creator && $creator->institution)
                        ? $creator->institution->name
                        : 'Sin institución',

                    // Nombre de la convocatoria
                    'call_name' => $callName,
                ];
            }
        );

        return Inertia::render("{$this->source}Index", [
            'articleTypes' => $records,
            'title'        => $this->title ?? 'Gestión de tipos de artículos',
            'routeName'    => $this->routeName,
            'filters'      => ['search' => $search, 'type' => $type]
        ]);
    }

    public function create()
    {
        return Inertia::render("{$this->source}Create", [
            'title' => 'Agregar tipo de artículo',
            'routeName' => $this->routeName,
        ]);
    }

    public function store(StoreArticleTypeRequest $request)
    {
        try {
            $data = $request->validated();
            $rubrics = $request->input('rubrics', []);
            $user = $request->user();

            if (!$user->hasRole('SuperAdmin')) {
                $data['institution_id'] = $user->institution_id;
            }

            // 👇 Guardamos el ID del usuario que creó el registro
            $data['created_by'] = $user->id;

            $articleType = $this->service->createWithRubrics($data, $rubrics);

            return redirect()->route("{$this->routeName}index")->with('success', 'Tipo de artículo creado con éxito!');
        } catch (Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Error al crear el tipo de artículo: ' . $e->getMessage());
        }
    }

    public function edit(ArticleType $articleType)
    {
        $user = Auth::user();
        if (!$user->hasRole('SuperAdmin') && $articleType->institution_id !== $user->institution_id) {
            abort(403, 'No tienes permiso para editar este registro.');
        }

        $articleType->load([
            'rubrics' => function ($query) {
                $query->with(['items' => function ($query) {
                    $query->with('answers');
                }]);
            }
        ]);

        return Inertia::render("{$this->source}Edit", [
            'title' => 'Editar tipo de artículo',
            'articleType' => $articleType,
            'routeName' => $this->routeName,
        ]);
    }

    public function update(UpdateArticleTypeRequest $request, ArticleType $articleType)
    {
        $user = $request->user();
        if (!$user->hasRole('SuperAdmin') && $articleType->institution_id !== $user->institution_id) {
            abort(403, 'No tienes permiso para actualizar este registro.');
        }

        try {
            $data = $request->validated();
            $rubrics = $request->input('rubrics', []);

            $this->service->updateWithRubrics($articleType, $data, $rubrics);

            return redirect()->route("{$this->routeName}index")->with('success', 'Tipo de artículo actualizado con éxito!');
        } catch (Exception $e) {
            return redirect()->back()->withInput()->with('error', 'Error al actualizar el tipo de artículo: ' . $e->getMessage());
        }
    }

    public function show(ArticleType $articleType)
    {
        $user = Auth::user();
        if (!$user->hasRole('SuperAdmin') && $articleType->institution_id !== $user->institution_id) {
            abort(403, 'No tienes permiso para ver este registro.');
        }

        $articleType->load(['rubrics.items.answers']);

        return Inertia::render("{$this->source}Show", [
            'title' => 'Detalles del tipo de artículo',
            'articleType' => $articleType,
            'routeName' => $this->routeName,
        ]);
    }

    public function destroy(ArticleType $articleType)
    {
        $user = Auth::user();
        if (!$user->hasRole('SuperAdmin') && $articleType->institution_id !== $user->institution_id) {
            abort(403, 'No tienes permiso para eliminar este registro.');
        }

        try {
            $articleType->delete();
            return redirect()->route("{$this->routeName}index")->with('success', 'Tipo de artículo eliminado con éxito!');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Error al eliminar el tipo de artículo: ' . $e->getMessage());
        }
    }

    public function listAll()
    {
        return ArticleType::select('id', 'name')->orderBy('name')->get();
    }

    public function export()
    {
        $user = Auth::user();
        // 👇 Si es Super Admin, exporta todo. Si no, solo su institución
        $institutionId = $user->hasRole('SuperAdmin') ? null : $user->institution_id;

        return Excel::download(new ArticleTypeExport($institutionId), 'Tipos de Artículo.xlsx');
    }
}
