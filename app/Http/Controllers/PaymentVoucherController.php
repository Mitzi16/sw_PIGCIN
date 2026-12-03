<?php

namespace App\Http\Controllers;

use App\Models\PaymentVoucher;
use App\Http\Requests\StorePaymentVoucherRequest;
use App\Http\Requests\UpdatePaymentVoucherRequest;
use App\Http\Requests\ValidatePaymentVoucherRequest;
use App\Models\Article;
use App\Models\File;
use App\Models\PaymentVoucherStatus;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class PaymentVoucherController extends Controller
{
    private PaymentVoucher $model;
    private string $source;
    private string $routeName;
    private string $module = 'paymentVoucher';
    private string $storage_path = 'paymentVouchers';

    public function __construct()
    {
        $this->middleware('auth');

        // 👇 RESTRICCIÓN DE ROLES CORREGIDA (Se agregó 'Finanzas') 👇
        $this->middleware(function ($request, $next) {
            $user = $request->user();
            $allowedRoles = ['SuperAdmin', 'Super Admin', 'Admin', 'Postulante', 'Finanzas'];

            if (!$user || !$user->hasAnyRole($allowedRoles)) {
                abort(403, 'No tienes permisos para acceder a este módulo.');
            }

            return $next($request);
        });

        $this->source = 'PaymentVoucher/';
        $this->model = new PaymentVoucher();
        $this->routeName = 'paymentVoucher.';

        $this->middleware("permission:{$this->module}.index")->only(['index', 'show']);
        $this->middleware("permission:{$this->module}.store")->only(['store', 'create']);
        $this->middleware("permission:{$this->module}.update")->only(['update', 'edit']);
        $this->middleware("permission:{$this->module}.delete")->only(['destroy']);
        $this->middleware("permission:{$this->module}.validate")->only(['showValidate', 'handleValidate']);

        // NOTA: Si después de este cambio te sigue dando error, comenta la siguiente línea:
        // $this->authorizeResource(PaymentVoucher::class, $this->module);
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $roleNames = $user->roles->pluck('name')->map(fn($r) => strtolower(trim((string) $r)));
        $isFinanzas = $roleNames->intersect(['finanzas', 'finance', 'financiero'])->isNotEmpty();

        $query = Article::with([
                'articleStatus',
                'editor',
                'authors.institution',
                'paymentVoucher.paymentVoucherStatus',
            ])
            ->where('article_status_id', 4); // solo artículos aceptados

        // 🔒 FILTRO POR INSTITUCIÓN PARA FINANZAS
        if ($isFinanzas) {
            if (!empty($user->institution_id)) {
                $query->whereHas('authors', fn($q) =>
                    $q->where('institution_id', $user->institution_id)
                );
            } else {
                $query->whereRaw('1 = 0');
            }
        } elseif (!$user->hasRole(['SuperAdmin', 'Super Admin'])) {
            // Admin / Postulante: tus reglas actuales
            // ...
        }

        if ($request->search) {
            $search = $request->search;
            $query->where(fn($q) => $q
                ->where('article_folio', 'like', "%{$search}%")
                ->orWhere('title', 'like', "%{$search}%")
            );
        }

        $articles = $query->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString()
            ->through(fn($article) => [
                'id' => $article->id,
                'article_folio' => $article->article_folio,
                'title' => $article->title,
                'editor' => $article->editor?->name ?? 'Sin asignar',
                'status' => [
                    'id' => $article->articleStatus?->id,
                    'name' => $article->articleStatus?->name,
                    'class' => $article->articleStatus?->class,
                ],
                'paymentVoucher' => $article->paymentVoucher ? [
                    'id' => $article->paymentVoucher->id,
                    'payment_voucher_status_id' => $article->paymentVoucher->payment_voucher_status_id,
                    'payment_voucher_status' => [
                        'name' => $article->paymentVoucher->paymentVoucherStatus?->name,
                        'class' => $article->paymentVoucher->paymentVoucherStatus?->class,
                    ],
                ] : null,
                'institution_id' => $article->authors->first()?->institution_id,
                'institution_ids' => $article->authors->pluck('institution_id')->filter()->unique()->values()->all(),
                'institution_name' => $article->authors->first()?->institution?->name ?? '—',
            ]);

        return Inertia::render('PaymentVoucher/Index', [
            'title' => 'Comprobantes de Pago',
            'articles' => $articles,
            'routeName' => 'paymentVoucher.',
            'search' => $request->search ?? '',
            'direction' => $request->direction ?? '',
        ]);
    }

    public function create(Article $article)
    {
        $this->authorize('canStorePaymentVoucher', $article);
        return Inertia::render("{$this->source}Create", [
            'title'      => 'Cargar comprobante de pago',
            'article'    => $article->load('articleType', 'articleStatus', 'editor:id,name', 'postulant.institution.country', 'postulant.institution.state'),
            'routeName'  => $this->routeName,
        ]);
    }

    public function store(StorePaymentVoucherRequest $request)
    {
        try {
            $article = Article::findOrFail($request->article_id);
            $this->authorize('canStorePaymentVoucher', $article);

            $article->update([
                'references' => $request->input('references'),
            ]);

            $this->handleEditableFile($request, $article);

            $fields = $request->validated();

            $voucherData = [
                'reference'         => $fields['reference'],
                'amount'            => $fields['amount'],
                'requires_invoice'  => ($fields['requires_invoice'] ?? 'no') === 'yes' ? 1 : 0,
                'rfc'               => $fields['rfc'] ?? null,
                'direccion_fiscal'  => $fields['direccion_fiscal'] ?? null,
                'regimen_fiscal'    => $fields['regimen_fiscal'] ?? null,
                'uso_cfdi'          => $fields['uso_cfdi'] ?? null,
                'payment_voucher_status_id' => 1,
                'user_id'           => Auth::id(),
            ];

            $paymentVoucher = PaymentVoucher::create($voucherData);

            $article->update(['payment_voucher_id' => $paymentVoucher->id]);

            $this->handleFileVoucher($request, $paymentVoucher, $article);
            $this->handleFileConstancia($request, $paymentVoucher, $article);

            return redirect()->route("{$this->routeName}index")->with('success', 'Comprobante generado con éxito');
        } catch (\Exception $e) {
            Log::error('Error en guardar comprobante: ' . $e->getMessage());
            return Redirect::back()->with('error', 'Ocurrió un error al cargar el comprobante.');
        }
    }

    public function show(PaymentVoucher $paymentVoucher)
    {
        $paymentVoucher->load(
            'article.postulant.institution.country',
            'article.postulant.institution.state',
            'article.editor',
            'article.articleStatus',
            'article.articleType',
            'paymentVoucherStatus',
            'file',
            'constancia'
        );

        return Inertia::render("{$this->source}Show", [
            'title'                  => 'Visualizar comprobante de pago',
            'paymentVoucher'         => $paymentVoucher,
            'filePath'               => $paymentVoucher->file ? $this->getFile($paymentVoucher->file) : null,
            'constanciaPath'         => $paymentVoucher->constancia ? $this->getFile($paymentVoucher->constancia) : null,
            'paymentVoucherStatuses' => PaymentVoucherStatus::all(),
            'routeName'              => $this->routeName,
        ]);
    }

    public function edit(PaymentVoucher $paymentVoucher)
    {
        $paymentVoucher->load('article.editor', 'article.articleStatus', 'paymentVoucherStatus', 'file', 'constancia');

        return Inertia::render("{$this->source}Edit", [
            'title'          => 'Editar comprobante de pago',
            'paymentVoucher' => $paymentVoucher,
            'filePath'       => $paymentVoucher->file ? $this->getFile($paymentVoucher->file) : null,
            'constanciaPath' => $paymentVoucher->constancia ? $this->getFile($paymentVoucher->constancia) : null,
            'routeName'      => $this->routeName,
        ]);
    }

    public function update(UpdatePaymentVoucherRequest $request, PaymentVoucher $paymentVoucher)
    {
        try {
            $article = $paymentVoucher->article;
            $fields = $request->validated();

            if (isset($fields['file'])) {
                unset($fields['file']);
            }

            $fields['payment_voucher_status_id'] = 1;

            $paymentVoucher->update($fields);

            if ($article) {
                $this->handleFileVoucher($request, $paymentVoucher, $article);
            } else {
                Log::warning("El artículo asociado al voucher {$paymentVoucher->id} no fue encontrado durante la actualización.");
            }

            return redirect()->route("{$this->routeName}index")->with('success', 'Comprobante actualizado con éxito');
        } catch (\Exception $e) {
            Log::error('Error al actualizar el comprobante: ' . $e->getMessage());
            return Redirect::back()->with('error', 'Ocurrió un error al actualizar el comprobante.');
        }
    }

    public function destroy(PaymentVoucher $paymentVoucher)
    {
        //
    }

    public function showValidate(PaymentVoucher $paymentVoucher)
    {
        $paymentVoucher->load(
            'article.postulant.institution.country',
            'article.postulant.institution.state',
            'article.editor',
            'article.articleStatus',
            'paymentVoucherStatus',
            'file',
            'constancia'
        );

        return Inertia::render("{$this->source}Validate", [
            'title'                  => 'Validar comprobante de pago',
            'paymentVoucher'         => $paymentVoucher,
            'filePath'               => $paymentVoucher->file ? $this->getFile($paymentVoucher->file) : null,
            'constanciaPath'         => $paymentVoucher->constancia ? $this->getFile($paymentVoucher->constancia) : null,
            'paymentVoucherStatuses' => PaymentVoucherStatus::all(),
            'routeName'              => $this->routeName,
        ]);
    }

    public function handleValidate(ValidatePaymentVoucherRequest $request, PaymentVoucher $paymentVoucher)
    {
        $this->authorize('handleValidate', $paymentVoucher);
        $paymentVoucher->update($request->validated());
        return redirect()->route("{$this->routeName}index")->with('success', 'Comprobante revisado con éxito');
    }

    private function getFile(File $file)
    {
        return URL::signedRoute('file.serve', $file, now()->addMinutes(60));
    }

    private function handleRelatedFileUpload(
        Request $request,
        PaymentVoucher $paymentVoucher,
        string $requestKey,
        string $relationName,
        string $category,
        Article $article,
        bool $saveOriginalName = false
    ) {
        if (!$request->hasFile($requestKey)) {
            return;
        }

        $fileStorage = $request->file($requestKey);
        $existingFile = $paymentVoucher->{$relationName}()->first();

        if ($existingFile && Storage::disk('private')->exists($existingFile->path)) {
            Storage::disk('private')->delete($existingFile->path);
        }

        $safeBaseName = str_replace(['/', '\\'], '-', $article->article_folio);
        $extension = $fileStorage->getClientOriginalExtension();
        $customFileName = $safeBaseName . '_' . $category . '.' . $extension;

        $folder = '';
        if ($category === 'constancia') {
            $folder = 'Constancias';
        } else {
            $folder = $this->storage_path;
        }
        $filePath = $fileStorage->storeAs($folder, $customFileName, 'private');
        $fileName = $customFileName;

        $fileData = [
            'name'      => $fileName,
            'path'      => $filePath,
            'size'      => $fileStorage->getSize(),
            'mime_type' => $fileStorage->getMimeType(),
            'category'  => $category,
        ];

        if ($saveOriginalName) {
            $fileData['original_name'] = $fileStorage->getClientOriginalName();
        }

        $paymentVoucher->{$relationName}()->updateOrCreate(
            [],
            $fileData
        );
    }

    private function handleFileVoucher(Request $request, PaymentVoucher $paymentVoucher, Article $article)
    {
        $this->handleRelatedFileUpload(
            $request,
            $paymentVoucher,
            'file',
            'file',
            'voucher',
            $article,
            true
        );
    }

    private function handleFileConstancia(Request $request, PaymentVoucher $paymentVoucher, Article $article)
    {
        $this->handleRelatedFileUpload(
            $request,
            $paymentVoucher,
            'constancia',
            'constancia',
            'constancia',
            $article,
            false
        );
    }

    private function handleEditableFile(Request $request, Article $article)
    {
        if (!$request->hasFile('editable_file')) {
            return;
        }

        $fileStorage = $request->file('editable_file');
        $relationName = 'editableFile';
        $category = 'editable';

        $existingFile = $article->{$relationName}()->first();

        if ($existingFile && Storage::disk('private')->exists($existingFile->path)) {
            Storage::disk('private')->delete($existingFile->path);
        }

        $safeBaseName = str_replace(['/', '\\'], '-', $article->article_folio);
        $extension = $fileStorage->getClientOriginalExtension();
        $customFileName = $safeBaseName . '_' . $category . '.' . $extension;
        $folderPath = 'Editables';
        $filePath = $fileStorage->storeAs($folderPath, $customFileName, 'private');
        $fileName = $customFileName;

        $fileData = [
            'name'          => $fileName,
            'original_name' => $fileStorage->getClientOriginalName(),
            'path'          => $filePath,
            'size'          => $fileStorage->getSize(),
            'mime_type'     => $fileStorage->getMimeType(),
            'category'      => $category,
        ];

        $article->{$relationName}()->updateOrCreate([], $fileData);
    }
}