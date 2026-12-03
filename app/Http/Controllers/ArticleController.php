<?php

namespace App\Http\Controllers;

use App\Exports\ArticlesExport;
use App\Http\Requests\EvaluationEditorRequest;
use App\Http\Requests\StoreArticleRequest;
use App\Http\Requests\UpdateArticleRequest;
use App\Mail\EvaluationArticle;
use App\Mail\StoreArticle;
use App\Models\Article;
use App\Models\ArticleStatus;
use App\Models\ArticleType;
use App\Models\Author;
use App\Models\Call;
use App\Models\Criterion;
use App\Models\File;
use App\Models\KnowledgeArea;
use App\Models\User;
use App\Models\Institution;
use App\Services\ArticleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\DB;

class ArticleController extends Controller
{
    private Article $model;
    private string $source;
    private string $routeName;
    private string $currentRouteName;
    private string $module = 'article';
    private string $storage_path = 'articles';
    private ArticleService $articleService;

    public function __construct(ArticleService $articleService)
    {
        $this->middleware('auth');
        $this->source = 'Article/';
        $this->model = new Article;
        $this->routeName = 'article.';
        $this->articleService = $articleService;

        $this->middleware("permission:{$this->module}.index")->only(['index', 'show']);
        $this->middleware("permission:{$this->module}.store")->only(['store', 'create']);
        $this->middleware("permission:{$this->module}.update")->only(['update', 'edit']);
        $this->middleware("permission:{$this->module}.delete")->only(['destroy']);

        $this->authorizeResource(Article::class, $this->module);
    }

    /**
     * Helper: detecta si el usuario es de Finanzas.
     * Acepta "Finanzas", "Finance", "Financiero" (case-insensitive).
     */
    private function userIsFinanzas(User $user): bool
    {
        return $user->roles->pluck('name')
            ->map(fn($r) => strtolower(trim((string) $r)))
            ->intersect(['finanzas', 'finance', 'financiero'])
            ->isNotEmpty();
    }

    public function index(Request $request): Response
    {
        // Agrega esto al inicio del método index
        if (Auth::user()->hasRole('Finanzas')) {
            abort(403, 'No tienes permisos para ver los artículos.');
        }
        $direction = $request->direction ?? 'desc';
        $order = $request->order ?? 'created_at';

        $query = $this->model::query()->with([
            'articleReviews',
            'articleType',
            'knowledgeArea.parent',
            'call',
            'postulant',
            'editor',
            'authors.institution',
            'paymentVoucher.paymentVoucherStatus', // 👈 necesario para el through()
        ]);

        $user = User::findOrFail(Auth::id());
        $currentRouteName = $request->route()->getName();
        $title = 'Gestión de Artículos';

        // Determinar rol principal
        $roleNames = $user->roles->pluck('name')->map(fn($r) => (string) $r)->toArray();
        $isSuperAdmin = in_array('SuperAdmin', $roleNames, true) || in_array('Super Admin', $roleNames, true);
        $isAdmin      = in_array('Admin', $roleNames, true);
        $isFinanzas   = $this->userIsFinanzas($user);

        // Filtrado por rol
        if ($isSuperAdmin) {
            // SuperAdmin ve TODO
        } elseif ($isAdmin) {
            // Admin: ve TODOS los artículos de las convocatorias que tiene asignadas.
            $assignedCallIds = $user->calls()->pluck('calls.id')->toArray();

            if (!empty($user->call_id) && !in_array($user->call_id, $assignedCallIds)) {
                $assignedCallIds[] = $user->call_id;
            }

            if (!empty($assignedCallIds)) {
                $query->whereIn('articles.call_id', $assignedCallIds);
            } else {
                $query->whereRaw('1 = 0');
            }
        } else {
            // Resto de roles: 🔒 Finanzas tiene prioridad sobre "article.all"
            if ($isFinanzas) {
                $title = 'Comprobantes de Pago';
                if (!empty($user->institution_id)) {
                    $query->whereHas('authors', function ($q) use ($user) {
                        $q->where('institution_id', $user->institution_id);
                    });
                } else {
                    // Finanzas sin institución asignada → no ve nada
                    $query->whereRaw('1 = 0');
                }
            } elseif (! $user->canPermission('article.all')) {
                if ($currentRouteName === 'article.qualify') {
                    $title = 'Artículos para Evaluar';
                    $query->whereHas('articleReviews', function ($q) {
                        $q->where('reviewer_id', Auth::id());
                    });
                } elseif ($currentRouteName === 'article.diffuse') {
                    $title = 'Artículos para Distribuir';
                    $query->where(function ($q) {
                        $q->where('editor_id', Auth::id());
                    });
                    $query->whereDoesntHave('articleReviews', function ($subQuery) {
                        $subQuery->where('reviewer_id', Auth::id());
                    });
                } else {
                    $query->where(function ($q) {
                        $q->where('editor_id', Auth::id())
                            ->orWhere('postulant_id', Auth::id())
                            ->orWhereHas('articleReviews', function ($q2) {
                                $q2->where('reviewer_id', Auth::id());
                            });
                    });
                }
            }
        }

        $query->when($request->input('search'), function ($query, $search) {
            if ($search != '') {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('article_folio', 'LIKE', '%' . $search . '%')
                        ->orWhere('title', 'LIKE', '%' . $search . '%')
                        ->orWhere('abstract', 'LIKE', '%' . $search . '%')
                        ->orWhere('key_works', 'LIKE', '%' . $search . '%')
                        ->orWhereHas('knowledgeArea', function ($subQuery) use ($search) {
                            $subQuery->where('name', 'LIKE', '%' . $search . '%');
                        })
                        ->orWhereHas('articleStatus', function ($subQuery) use ($search) {
                            $subQuery->where('name', 'LIKE', '%' . $search . '%');
                        })
                        ->orWhereHas('articleType', function ($subQuery) use ($search) {
                            $subQuery->where('name', 'LIKE', '%' . $search . '%');
                        });
                });
            }
        });

        $query->select('articles.*');

        if ($order === 'area') {
            $query = $query->join('knowledge_areas', 'knowledge_areas.id', '=', 'articles.knowledge_area_id')
                ->orderBy('knowledge_areas.name', $direction);
        } elseif ($order === 'program') {
            $query = $query
                ->leftJoin('knowledge_areas as ka', 'ka.id', '=', 'articles.knowledge_area_id')
                ->leftJoin('knowledge_areas as pka', 'pka.id', '=', 'ka.parent_id')
                ->orderByRaw("COALESCE(pka.name, ka.name) {$direction}");
        } elseif ($order === 'status') {
            $query = $query->join('article_statuses', 'article_statuses.id', '=', 'articles.article_status_id')
                ->orderBy('article_statuses.name', $direction);
        } elseif ($order === 'type') {
            $query = $query->join('article_types', 'article_types.id', '=', 'articles.article_type_id')
                ->orderBy('article_types.name', $direction);
        } elseif ($order === 'folio') {
            $query = $query->orderBy('article_folio', $direction);
        } else {
            $allowed = ['created_at', 'updated_at', 'title', 'article_folio'];
            if (in_array($order, $allowed)) {
                $query = $query->orderBy($order, $direction);
            } else {
                $query = $query->orderBy('created_at', $direction);
            }
        }

        $records = $query->paginate(8)->withQueryString()->through(
            fn($article) => [
                'id' => $article->id,
                // Compatibilidad con vistas previas
                'folio' => $article->article_folio,
                'article_folio' => $article->article_folio,
                'title' => $article->title,

                // 👇 NUEVO CAMPO: Contador de envíos 👇
                'submission_count' => $article->submission_count ?? 1,

                'article_type' => [
                    'id' => $article->articleType?->id,
                    'name' => $article->articleType?->name,
                ],
                'abstract' => $article->abstract,
                'program' => $article->knowledgeArea
                    ? ($article->knowledgeArea->parent ? $article->knowledgeArea->parent->name : $article->knowledgeArea->name)
                    : null,
                'priority_area' => $article->knowledgeArea
                    ? ($article->knowledgeArea->parent ? $article->knowledgeArea->name : null)
                    : null,
                'area' => $article->knowledgeArea ? $article->knowledgeArea->name : null,
                'status' => $article->articleStatus ?? null,
                'paymentVoucherStatus' => $article?->paymentVoucher?->paymentVoucherStatus ?? null,

                // 👇 Estructura esperada por la vista de comprobantes
                'paymentVoucher' => $article->paymentVoucher ? [
                    'id' => $article->paymentVoucher->id,
                    'payment_voucher_status_id' => $article->paymentVoucher->payment_voucher_status_id,
                    'payment_voucher_status' => [
                        'id'    => $article->paymentVoucher->paymentVoucherStatus?->id,
                        'name'  => $article->paymentVoucher->paymentVoucherStatus?->name,
                        'class' => $article->paymentVoucher->paymentVoucherStatus?->class,
                    ],
                ] : null,

                'isPostulant' => $article->postulant_id === Auth::id(),
                'statusReviewer' => $article->articleReviews->filter(function ($review) {
                    return $review->reviewer_id === Auth::id() && $review->article_status_id !== null;
                })->isNotEmpty(),

                // Campos existentes
                'call_name' => $article->call?->title ?? 'N/A',
                'postulant_name' => $article->postulant?->name ?? 'N/A',
                'admin_name' => $article->editor?->name ?? 'Sin asignar',
                'editor' => $article->editor?->name ?? 'Sin asignar',
                'institution_name' => $article->authors->first()?->institution?->name ?? 'N/A',

                // 👇 Defensa en profundidad para el filtro de Finanzas
                'institution_id'   => $article->authors->first()?->institution_id,
                'institution_ids'  => $article->authors->pluck('institution_id')->filter()->unique()->values()->all(),
            ]
        );

        return Inertia::render("{$this->source}Index", [
            'articles' => $records,
            'title' => $title,
            'isReviewer' => $user->getRole(null, 'Revisor'),
            'routeName' => $this->routeName,
            'currentRouteName' => $currentRouteName,
            'loadingResults' => false,
            'search' => $request->search ?? '',
            'direction' => $direction,
        ]);
    }

    public function create()
    {
        $user = Auth::user();
        $role = $user->getRoleNames()->first();

        if (in_array(strtolower($role), ['admin', 'administrador', 'super admin', 'superadmin'])) {
            $calls = Call::where('status', true)->orderBy('title')->get();
        } else {
            $calls = $user->calls()->where('calls.status', true)->orderBy('title')->get();
        }

        $areas = KnowledgeArea::whereNull('parent_id')->orderBy('name')->get();
        $articleTypes = ArticleType::orderBy('name')->get();
        $institutions = Institution::orderBy('name')->select('id', 'name')->get();

        return Inertia::render('Article/Create', [
            'calls' => $calls,
            'areas' => $areas,
            'articleTypes' => $articleTypes,
            'institutions' => $institutions,
            'role' => $role,
            'title' => 'Crear Artículo',
            'routeName' => 'article.',
        ]);
    }

    public function store(StoreArticleRequest $request)
    {
        $user = Auth::user();
        $role = $user->getRoleNames()->first();

        $fields = $request->validate([
            'title' => 'required|string|max:255',
            'abstract' => 'required|string',
            'key_works' => 'required|string',
            'knowledge_area_id' => 'required|exists:knowledge_areas,id',
            'article_type_id' => 'required|exists:article_types,id',
            'call_id' => 'required|exists:calls,id',
            'selectedArea' => 'nullable',
            'file' => 'required|mimes:pdf|max:102400',
            'authors' => 'required|array|min:1',
            'authors.*.name' => 'required|string',
            'authors.*.surname' => 'required|string',
            'authors.*.email' => 'required|email',
            'authors.*.institution_id' => 'required|exists:institutions,id',
        ]);

        if (!in_array(strtolower($role), ['admin', 'administrador', 'super admin', 'superadmin'])) {
            $isEnrolled = $user->calls()->where('calls.id', $request->call_id)->exists();
            if (!$isEnrolled) {
                abort(403, 'No estás inscrito a esta convocatoria. No puedes subir artículos aquí.');
            }
        }

        $fields['article_folio'] = $this->articleService->getUniqueCode();
        $fields['postulant_id'] = Auth::id();
        $fields['article_status_id'] = 1;

        $article = Article::create($fields);

        $nombre_archivo = $article->article_folio . '-' . ($request->selectedArea ?? 'area') . '-' . $article->knowledge_area_id . '-' . $article->article_type_id . '.pdf';

        $this->storeFile($request, $article, $nombre_archivo);
        $this->storeAuthors($request, $article->id);
        $this->sendEmail($article->id, $article->article_folio);

        return redirect()->route("{$this->routeName}index")->with('success', 'Artículo creado con éxito!');
    }

    public function show(Article $article)
    {
        $article->load(
            'knowledgeArea',
            'articleStatus',
            'articleType',
            'authors.institution:id,name',
            'editor:id,name,email',
            'editor.file',
            'articleReviews.reviewer:id,name,email',
            'articleReviews.reviewer.file',
            'articleReviews.articleStatus',
            'articleReviews.criteria:id',
            'call',
            'paymentVoucher'
        );

        $institutions = $article->authors->map(function ($author) {
            return [
                'id' => $author->institution?->id,
                'name' => $author->institution?->name,
            ];
        })->unique('id')->values();

        $editors = User::with('knowledgeArea.parent')
            ->role(2)
            ->get()
            ->map(function ($u) {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'area' => $u->mainArea()?->name,
                    'subarea' => $u->subArea()?->name,
                ];
            });

        $assignedEditorId = $article->editor_id;

        $reviewersQuery = User::with('knowledgeArea.parent')
            ->role(3)
            ->orderBy('name');

        if ($assignedEditorId) {
            $reviewersQuery->where('id', '!=', $assignedEditorId);
        }

        $reviewers = $reviewersQuery->withCount('articleReviews')
            ->get()
            ->map(function ($u) {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'area' => $u->mainArea()?->name,
                    'subarea' => $u->subArea()?->name,
                    'assigned_count' => $u->article_reviews_count,
                ];
            });

        $modifiedFile = $article->files()
            ->where('name', 'LIKE', '%_MOD.pdf')
            ->latest()
            ->first();

        $fileToShow = $modifiedFile;

        if (! $fileToShow) {
            $fileToShow = $article->files()
                ->where('name', 'NOT LIKE', '%_MOD.pdf')
                ->oldest()
                ->first();
        }

        $filePath = null;
        $fileName = null;
        if ($fileToShow) {
            $filePath = $this->getFile($fileToShow);
            $fileName = $fileToShow->name;
        }

        // 👇 NUEVA LÓGICA: Habilitar botones para el postulante 👇
        $canEditObserved = false;
        $statusName = strtolower($article->articleStatus?->name ?? '');

        // Verifica si es el dueño del artículo y si el estatus es "Aceptado con observaciones"
        if (
            Auth::id() === $article->postulant_id &&
            (str_contains($statusName, 'aceptado con observaciones') || $article->article_status_id == 6)
        ) {
            $canEditObserved = true;
        }

        return Inertia::render("{$this->source}Show", [
            'title' => 'Visualizar Artículo',
            'article' => $article,
            'filePath' => $filePath,
            'fileName' => $fileName,
            'articleStatuses' => ArticleStatus::orderBy('id')->get(),
            'editors' => $editors,
            'reviewers' => $reviewers,
            'criteria' => Criterion::orderBy('id')->get(),
            'user' => User::with('roles')->find(Auth::id()),
            'areas' => KnowledgeArea::orderBy('name')->get(),
            'institutions' => $institutions,
            'statusReviewer' => $article->articleReviews->filter(function ($review) {
                return $review->reviewer_id === Auth::id() && $review->article_status_id !== null;
            })->isNotEmpty(),
            'routeName' => $this->routeName,

            // 👇 ENVIAMOS LA VARIABLE AL FRONTEND 👇
            'canEditObserved' => $canEditObserved,
        ]);
    }

    public function edit(Article $article)
    {
        $user = User::with('roles')->find(Auth::id());

        $institutions = $article->authors->map(function ($author) {
            return [
                'id' => $author->institution?->id,
                'name' => $author->institution?->name,
            ];
        })->unique('id')->values();

        $editors = User::role('Editor')
            ->orderBy('name')
            ->get()
            ->map(function ($u) {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                ];
            });

        $assignedEditorId = $article->editor_id;

        $reviewersQuery = User::with('knowledgeArea.parent')
            ->role(3)
            ->orderBy('name');

        if ($assignedEditorId) {
            $reviewersQuery->where('id', '!=', $assignedEditorId);
        }

        $reviewers = $reviewersQuery->get()
            ->map(function ($u) {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'area' => $u->mainArea()?->name,
                    'subarea' => $u->subArea()?->name,
                ];
            });

        // 👇 NUEVA LÓGICA PARA HABILITAR LA EDICIÓN 👇
        $canEditObserved = false;
        $statusName = strtolower($article->articleStatus?->name ?? '');

        // Si es el postulante y el estatus es el indicado
        if (
            Auth::id() === $article->postulant_id &&
            (str_contains($statusName, 'aceptado con observaciones') || $article->article_status_id == 6)
        ) {
            $canEditObserved = true;
        }

        return Inertia::render("{$this->source}Edit", [
            'title' => 'Editar Artículo',
            'article' => $article->load(
                'knowledgeArea',
                'articleStatus',
                'authors',
                'file',
                'articleReviews',
                'call'
            ),
            'filePath' => $this->getFile($article->file),
            'articleStatuses' => ArticleStatus::orderBy('id')->get(),
            'user' => $user,
            'areas' => KnowledgeArea::orderBy('name')->get(),
            'institutions' => $institutions,
            'editors' => $editors,
            'reviewers' => $reviewers,
            'routeName' => $this->routeName,
            'canEditObserved' => $canEditObserved, // 👈 Enviamos la variable a Vue
        ]);
    }

    public function update(UpdateArticleRequest $request, Article $article)
    {
        try {
            $fields = $request->validated();

            // 👇 LO MANDAMOS AL ESTATUS 1 (Enviado para revisión) 👇
            $fields['article_status_id'] = 1;

            // Limpiamos los comentarios anteriores del editor
            $fields['comment'] = null;
            $fields['comment_for_editor'] = null;

            // Incrementar el contador de envíos si el que edita es el postulante
            if (Auth::id() === $article->postulant_id) {
                $fields['submission_count'] = ($article->submission_count ?? 1) + 1;
            }

            $article->update($fields);
            $this->updateFile($request, $article);
            $this->updateAuthors($request, $article->id);

            $this->sendEmail($article->id, $article->article_folio);

            return redirect()->route("{$this->routeName}index")->with('success', 'Artículo modificado y enviado a revisión nuevamente con éxito!');
        } catch (\Exception $e) {
            Log::error('Error al almacenar la articulo: ' . $e->getMessage());
            return redirect()->route("{$this->routeName}index")->with('error', 'Ocurrio un error al modificar el artículo!');
        }
    }

    public function destroy(Article $article)
    {
        $article->delete();
        return redirect()->route("{$this->routeName}index")->with('success', 'Artículo eliminado con éxito');
    }

    public function evaluate(EvaluationEditorRequest $request, Article $article)
    {
        $this->authorize('evaluate', $article);

        $fields = $request->validated();
        $fields['editor_id'] = Auth::id();
        $article->update($fields);
        if ($request->article_status_id === 3) {
            if ($article->articleReviews) {
                foreach ($article->articleReviews as $articleReview) {
                    $articleReview->delete();
                }
            }
        }
        $postulantData = [
            'name' => $article->postulant->name,
            'title' => $article->title,
            'articleId' => $article->id,
        ];
        Mail::to($article->postulant->email)->queue(new EvaluationArticle($postulantData));

        $user = request()->user();
        $successMessage = 'Artículo evaluado con éxito!';

        $isDualRole = $user->hasRole('Editor') && $user->hasRole('Revisor');
        $isEditorOfArticle = $article->editor_id === $user->id;

        if ($isDualRole) {
            $routeName = $isEditorOfArticle ? 'article.diffuse' : 'article.qualify';
            return redirect()->route($routeName)->with('success', $successMessage);
        }
        return redirect()->route("{$this->routeName}index")->with('success', $successMessage);
    }

    public function getArticleAuthors(Article $article)
    {
        try {
            $this->authorize('view', $article);
        } catch (\Exception $e) {
            return response()->json(['error' => 'No autorizado para ver este artículo.'], 403);
        }

        $article->load('authors', 'articleType', 'knowledgeArea', 'postulant');

        $formattedAuthors = $article->authors->map(function ($author) {
            return trim($author->prefix . ' ' . $author->name . ' ' . $author->surname);
        });

        $postulantName = $article->postulant ? $article->postulant->name : 'Usuario Desconocido';

        return response()->json([
            'authors'             => $formattedAuthors,
            'postulant_name'      => $postulantName,
            'article_type_name'   => optional($article->articleType)->name,
            'knowledge_area_name' => optional($article->knowledgeArea)->name,
            'article_type_id'     => $article->article_type_id,
            'knowledge_area_id'   => $article->knowledge_area_id,
        ]);
    }

    public function signPdf(Article $article)
    {
        try {
            $this->authorize('successPayment', $article);
            $varCER = 'VIICyT/VIICyT.cer';
            $varKEY = 'VIICyT/VIICyT.key';
            $keyPasswd = 'viicyt2024';

            $dataCER = Storage::disk('public')->get($varCER);
            $dataKEY = Storage::disk('public')->get($varKEY);

            $resKEY = openssl_pkey_get_private($dataKEY, $keyPasswd);

            $string = '||' . $article->id . '||' . $article->title . '||';
            $stringMD5 = md5($string);

            $success = openssl_private_encrypt($stringMD5, $encrypted_string, $resKEY);

            $str_b64 = base64_encode($encrypted_string);

            return response()->json(['signedText' => $str_b64]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error interno del servidor: ' . $e->getMessage()], 200);
        }
    }

    private function sendEmail($id, $folio)
    {
        $user = User::find(Auth::id());
        $allAdmins = User::role(1)->get();

        $userData = [
            'name' => $user->name,
            'articleId' => $id,
            'folio' => $folio,
        ];

        foreach ($allAdmins as $admin) {
            Mail::to($admin)->queue(new StoreArticle($admin->name, $userData));
        }
    }

    private function getFile(File $file)
    {
        return URL::signedRoute('file.serve', $file, now()->addMinutes(60));
    }

    private function storeFile(Request $request, Article $article, $nombre_archivo)
    {
        if (!$request->hasFile('file')) {
            return;
        }

        $fileStorage = $request->file('file');
        $newPath = null;
        $newPrefixedName = null;
        $newFileRecord = null;

        try {
            DB::beginTransaction();

            $newFileRecord = $article->files()->create([
                'name' => 'TEMP_STORE',
                'path' => 'TEMP_STORE',
                'size' => $fileStorage->getSize(),
                'mime_type' => $fileStorage->getMimeType(),
            ]);

            $newFileId = $newFileRecord->id;
            $newPrefixedName = $newFileId . '-' . $nombre_archivo;
            $newPath = $this->storage_path . '/' . $newPrefixedName;

            if (!$fileStorage->storeAs($this->storage_path, $newPrefixedName, 'private')) {
                throw new \Exception("Fallo al guardar el archivo en storage (storeFile).");
            }

            $newFileRecord->name = $newPrefixedName;
            $newFileRecord->path = $newPath;
            $newFileRecord->save();

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();

            if ($newPath && Storage::disk('private')->exists($newPath)) {
                Storage::disk('private')->delete($newPath);
            }
            Log::error("Error en storeFile (transacción): " . $e->getMessage());
            throw $e;
        }
    }

    private function updateFile(Request $request, Article $article)
    {
        if (!$request->hasFile('file')) {
            return;
        }

        $originalFileRecord = $article->files()->orderBy('created_at', 'asc')->first();

        if (!$originalFileRecord) {
            Log::error("UpdateFile: No se encontró NINGÚN registro 'File' para el artículo {$article->id} al intentar actualizar.");
            throw new \Exception("No se encontró el archivo original del artículo {$article->id}.");
        }

        $originalDbName = $originalFileRecord->name;
        $firstDashPos = strpos($originalDbName, '-');
        $baseNameWithExtension = $originalDbName;

        if ($firstDashPos !== false) {
            $baseNameWithExtension = substr($originalDbName, $firstDashPos + 1);
        } else {
            Log::warning("UpdateFile: El nombre '{$originalDbName}' no tiene el prefijo de ID. Se usará el nombre completo como base.");
        }

        $baseName = pathinfo($baseNameWithExtension, PATHINFO_FILENAME);

        while (str_ends_with(strtoupper($baseName), '_MOD')) {
            $baseName = substr($baseName, 0, -4);
        }

        $newModBaseName = $baseName . '_MOD.pdf';

        $fileStorage = $request->file('file');
        $newPath = null;
        $newPrefixedName = null;
        $newFileRecord = null;

        try {
            DB::beginTransaction();

            $previousModFiles = $article->files()
                ->withTrashed()
                ->where('name', 'LIKE', '%_MOD.pdf')
                ->lockForUpdate()
                ->get();

            foreach ($previousModFiles as $fileToDelete) {
                Storage::disk('private')->delete($fileToDelete->path);
                $fileToDelete->forceDelete();
            }

            $newFileRecord = $article->files()->create([
                'name' => 'TEMP_UPDATE',
                'path' => 'TEMP_UPDATE',
                'size' => $fileStorage->getSize(),
                'mime_type' => $fileStorage->getMimeType(),
            ]);

            $newFileId = $newFileRecord->id;
            $newPrefixedName = $newFileId . '-' . $newModBaseName;
            $newPath = $this->storage_path . '/' . $newPrefixedName;

            if (!$fileStorage->storeAs($this->storage_path, $newPrefixedName, 'private')) {
                throw new \Exception("Fallo al guardar el archivo en storage (updateFile).");
            }

            $newFileRecord->name = $newPrefixedName;
            $newFileRecord->path = $newPath;
            $newFileRecord->save();

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();

            if ($newPath && Storage::disk('private')->exists($newPath)) {
                Storage::disk('private')->delete($newPath);
            }
            Log::error("Error en updateFile (transacción): " . $e->getMessage());
            throw $e;
        }
    }

    private function storeAuthors(Request $request, $id)
    {
        if ($request->has('authors')) {
            foreach ($request->authors as $author) {
                Author::create([
                    'prefix' => $author['prefix'],
                    'name' => $author['name'],
                    'surname' => $author['surname'],
                    'email' => $author['email'],
                    'institution_id' => $author['institution_id'],
                    'article_id' => $id,
                    'is_corresponding' => $author['is_corresponding'] ?? false,
                ]);
            }
        }
    }

    private function updateAuthors(Request $request, $id)
    {
        if ($request->has('authors')) {
            foreach ($request->authors as $item) {
                if (isset($item['id'])) {
                    $author = Author::findOrFail($item['id']);
                    Log::error('author editado: ' . $item['id']);
                    $author->update([
                        'prefix' => $item['prefix'],
                        'name' => $item['name'],
                        'surname' => $item['surname'],
                        'email' => $item['email'],
                        'institution_id' => $item['institution_id'],
                        'article_id' => $id,
                        'is_corresponding' => $item['is_corresponding'] ?? false,
                    ]);
                } else {
                    Log::error('author creado: ' . $item['name']);
                    Author::create([
                        'prefix' => $item['prefix'],
                        'name' => $item['name'],
                        'surname' => $item['surname'],
                        'email' => $item['email'],
                        'institution_id' => $item['institution_id'],
                        'article_id' => $id,
                        'is_corresponding' => $item['is_corresponding'] ?? false,
                    ]);
                }
            }
        }
    }

    public function export()
    {
        $user = User::findOrFail(Auth::id());
        $roleNames = $user->roles->pluck('name')->map(fn($r) => (string) $r)->toArray();

        $isSuperAdmin = in_array('SuperAdmin', $roleNames, true) || in_array('Super Admin', $roleNames, true);
        $isAdmin      = in_array('Admin', $roleNames, true);

        $getTypeIdsByKeywords = function (array $keywords) {
            $q = ArticleType::query();
            foreach ($keywords as $i => $kw) {
                $kw = trim($kw);
                if ($i === 0) {
                    $q->where('name', 'LIKE', "%{$kw}%");
                } else {
                    $q->orWhere('name', 'LIKE', "%{$kw}%");
                }
            }
            return $q->pluck('id')->toArray();
        };

        $typeIds = [];

        if (in_array('Admin-Revista', $roleNames, true)) {
            $typeIds = $getTypeIdsByKeywords(['Revista', 'Artículo Revista', 'Articulo Revista']);
        } elseif ($isAdmin && !$isSuperAdmin) {
            $typeIds = $getTypeIdsByKeywords([
                'Congreso',
                'Artículo Congreso',
                'Póster Científico',
                'Póster Difusión',
                'Poster',
                'Póster',
            ]);
        }

        $filters = [];
        if ($isAdmin && !$isSuperAdmin) {
            $assignedCallIds = $user->calls()->pluck('calls.id')->toArray();

            if (!empty($user->call_id) && !in_array($user->call_id, $assignedCallIds)) {
                $assignedCallIds[] = $user->call_id;
            }

            $filters['call_ids'] = $assignedCallIds;
        }

        return Excel::download(new ArticlesExport($typeIds, $filters), 'articulos.xlsx');
    }

    public function getCatalogsByCall(Call $call)
    {
        $institutionId = $call->institution_id;

        $articleTypes = ArticleType::select('id', 'name')
            ->whereHas('articles', function ($query) use ($call) {
                $query->where('call_id', $call->id);
            })
            ->orderBy('name')
            ->get();

        $queryAreas = KnowledgeArea::whereNull('parent_id');

        if ($institutionId) {
            $queryAreas->where('institution_id', $institutionId);
        }

        $areas = $queryAreas->select('id', 'name')->orderBy('name')->get();

        $areaIds = $areas->pluck('id');

        $subAreas = KnowledgeArea::whereIn('parent_id', $areaIds)
            ->select('id', 'name', 'parent_id')
            ->orderBy('name')
            ->get();

        return response()->json([
            'articleTypes' => $articleTypes,
            'areas' => $areas,
            'subAreas' => $subAreas,
        ]);
    }
}
