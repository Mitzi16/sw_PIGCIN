<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\User;
use App\Models\File;
use App\Models\ArticleType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;

class DiapositivaController extends Controller
{
    private string $routeName;
    private string $storage_path;

    public function __construct()
    {
        $this->middleware('auth');
        $this->routeName = 'diapositivas.';
        $this->storage_path = 'diapositivas';
    }

    /**
     * Valida si el usuario puede gestionar (crear/editar/borrar) la diapositiva del artículo.
     */
    private function canManageDiapositiva(User $user, Article $article): bool
    {
        // 1. SuperAdmin siempre puede
        if ($user->hasRole('SuperAdmin')) {
            return true;
        }

        // 2. Admin (misma institución y a cargo de la convocatoria)
        if ($user->hasRole('Admin')) {
            $sameInstitution = $user->institution_id === $article->postulant?->institution_id;
            $managesCall = $user->calls->contains('id', $article->call_id);

            if ($sameInstitution && $managesCall) {
                return true;
            }
        }

        // 3. Postulante dueño del artículo (manteniendo la lógica original)
        if (!$user->hasRole('Admin') && !$user->hasRole('Admin-Revista') && $article->postulant_id === $user->id) {
            return true;
        }

        return false;
    }

    public function index(Request $request): Response
    {
        $user = User::findOrFail(Auth::id());
        $user->load('calls'); // Cargamos las convocatorias del usuario

        $query = Article::query()
            ->with(['correspondingAuthor', 'articleType', 'postulant.institution']) // Agregamos postulant.institution
            ->withExists(['files as has_diapositiva' => function ($query) {
                $query->where('category', 'diapositiva');
            }])
            ->where('article_status_id', 4); // Solo aceptados

        if (!$user->hasRole('Admin') && !$user->hasRole('Admin-Revista') && !$user->hasRole('SuperAdmin')) {
            $query->where('postulant_id', $user->id);
        }

        $query->when($request->input('search'), function ($query, $search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('article_folio', 'like', "%{$search}%")
                    ->orWhereHas('correspondingAuthor', function ($authorQuery) use ($search) {
                        $authorQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('surname', 'like', "%{$search}%");
                    });
            });
        });

        $articles = $query->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString()
            ->through(function (Article $article) use ($user) {
                return [
                    'id' => $article->id,
                    'article_folio' => $article->article_folio,
                    'title' => $article->title,
                    'status_id' => $article->article_status_id,
                    'expo_type' => $article->expo_type,
                    'author_name' => $article->correspondingAuthor
                        ? trim($article->correspondingAuthor->prefix . ' ' . $article->correspondingAuthor->name . ' ' . $article->correspondingAuthor->surname)
                        : 'No especificado',
                    'has_diapositiva' => $article->has_diapositiva,
                    'can_manage' => $this->canManageDiapositiva($user, $article), // <-- Enviamos el permiso por artículo
                ];
            });

        return Inertia::render('Article/Diapositivas/DiapositivaIndex', [
            'title' => 'Gestión de Diapositivas',
            'articles' => $articles,
            'filters' => $request->only('search'),
            'routeName' => $this->routeName,
        ]);
    }

    public function create(Article $article): Response
    {
        $user = Auth::user();

        if (!$this->canManageDiapositiva($user, $article)) {
            abort(403, 'No tienes permiso para subir diapositivas a este artículo.');
        }

        $article->load([
            'postulant.institution.country',
            'postulant.institution.state',
            'articleType',
            'editor',
            'articleStatus'
        ]);

        return Inertia::render('Article/Diapositivas/DiapositivaCreate', [
            'title' => 'Subir Diapositivas o Video: ' . $article->article_folio,
            'article' => $article,
            'diapositiva' => null,
            'diapositivaUrl' => null,
            'routeName' => $this->routeName,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'article_id' => 'required|exists:articles,id',
            'expo_type' => ['required', 'string', Rule::in(['presencial', 'virtual'])],
            'diapositiva' => [
                'required',
                'file',
                'mimes:pdf,ppt,pptx,mp4',
                'max:2097152'
            ],
        ]);

        $article = Article::with('postulant')->findOrFail($validated['article_id']);
        $user = Auth::user();

        if (!$this->canManageDiapositiva($user, $article)) {
            return redirect()->back()->with('error', 'No tienes permisos para realizar esta acción.');
        }

        $file = $request->file('diapositiva');
        $category = 'diapositiva';
        $safeFolio = str_replace(['/', '\\'], '-', $article->article_folio);
        $extension = $file->getClientOriginalExtension();
        $customFileName = $safeFolio . '_' . $category . '.' . $extension;

        $existingFile = $article->files()->where('category', $category)->first();
        if ($existingFile) {
            Storage::disk('private')->delete($existingFile->path);
        }
        $path = $file->storeAs($this->storage_path, $customFileName, 'private');

        $article->files()->updateOrCreate(
            ['category' => $category],
            [
                'user_id' => $user->id,
                'name' => $customFileName,
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]
        );

        $article->expo_type = $validated['expo_type'];
        $article->save();

        return redirect()->route("{$this->routeName}index")
            ->with('success', 'Archivo subido correctamente.');
    }

    public function show(Article $article): Response
    {
        $user = Auth::user();
        $article->load(['articleType', 'postulant']);

        $canView = false;

        if ($user->hasRole('SuperAdmin') || $user->hasRole('Admin') || $user->hasRole('Admin-Revista')) {
            $canView = true;
        } elseif ($article->postulant_id === $user->id) {
            $canView = true;
        }

        if (!$canView) {
            abort(403, 'No autorizado para ver este artículo.');
        }

        $article->load([
            'postulant.institution.country',
            'postulant.institution.state',
            'editor',
            'articleStatus'
        ]);

        $diapositivaFile = $article->files()->where('category', 'diapositiva')->first();
        $diapositivaUrl = null;

        if ($diapositivaFile) {
            try {
                $diapositivaUrl = URL::signedRoute('file.serve', $diapositivaFile, now()->addMinutes(60));
            } catch (\Exception $e) {
                report($e);
                $diapositivaUrl = null;
            }
        }

        return Inertia::render('Article/Diapositivas/DiapositivaShow', [
            'title' => 'Ver Diapositivas: ' . $article->article_folio,
            'article' => $article,
            'diapositiva' => $diapositivaFile,
            'diapositivaUrl' => $diapositivaUrl,
            'routeName' => $this->routeName,
            'canUpload' => $this->canManageDiapositiva($user, $article), // Pasamos el permiso real
        ]);
    }

    public function createGeneral(): Response
    {
        $user = Auth::user();

        // Validar que sea SuperAdmin o Admin
        if (!$user->hasRole('SuperAdmin') && !$user->hasRole('Admin')) {
            abort(403, 'No tienes permiso para acceder a esta sección.');
        }

        // Traemos los artículos aceptados que este usuario puede gestionar
        $query = Article::query()
            ->with(['correspondingAuthor', 'postulant'])
            ->where('article_status_id', 4);

        // Si es Admin, filtramos para que solo vea los de su institución y sus convocatorias
        if ($user->hasRole('Admin')) {
            $query->whereHas('postulant', function ($q) use ($user) {
                $q->where('institution_id', $user->institution_id);
            })->whereIn('call_id', $user->calls->pluck('id'));
        }

        $articles = $query->orderBy('created_at', 'desc')->get()->map(function ($article) {
            return [
                'id' => $article->id,
                'title' => $article->title,
                'article_folio' => $article->article_folio,
            ];
        });

        return Inertia::render('Article/Diapositivas/DiapositivaCreateGeneral', [
            'title' => 'Seleccionar Artículo para Subir Diapositiva',
            'articles' => $articles,
            'routeName' => $this->routeName,
        ]);
    }
}
