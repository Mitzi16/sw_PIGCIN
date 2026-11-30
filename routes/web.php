<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\ArticleReviewController;
use App\Http\Controllers\ArticleTypeController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\CallController;
use App\Http\Controllers\CriterionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InstitutionController;
use App\Http\Controllers\KnowledgeAreaController;
use App\Http\Controllers\KnowledgeSubAreaController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\PaymentVoucherController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\ConstanciaController;
use App\Http\Controllers\TemplateDownloadController;
use App\Http\Controllers\ArticleGraphController;
use App\Http\Controllers\DiapositivaController;
use App\Http\Controllers\GenerateGafetesController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\GenerateParticipationController;
use App\Http\Controllers\ReconocimientoController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\AdminAssignmentController;
use App\Http\Controllers\RecordController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\Auth\VerifyCodeController;
use App\Http\Controllers\Admin\AuthController;

use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Notifications\TestNotification;

use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [WelcomeController::class, 'welcome'])->name('welcome');
Route::get('/comite', [WelcomeController::class, 'committee'])->name('welcome.committee');
Route::get('/lugar', [WelcomeController::class, 'place'])->name('welcome.place');
Route::get('/programa', [WelcomeController::class, 'program'])->name('welcome.program');
Route::get('/welcome/article/show/{code?}', [WelcomeController::class, 'showArticle'])->name('welcome.show.article');
Route::get('/welcome/article/search/{code?}', action: [WelcomeController::class, 'searchArticle'])->name('welcome.search.article');
Route::get('/welcome/article/search-live', [WelcomeController::class, 'searchArticleLive'])->name('welcome.search.article.live');
Route::get('/conoce-mas/sobre/CITCA-2025', [WelcomeController::class, 'info'])->name('welcome.info');

Route::get('/download/{filename}', [TemplateDownloadController::class, 'download'])
    ->where('filename', '.*')
    ->name('download');

Route::get('/programa/CITCA2025/{user_id}', [GenerateGafetesController::class, 'download'])->name('gafete.download');
Route::get('/verificar/{folio}', [VerificationController::class, 'verifyConstancia'])->name('constancia.verify');
Route::get('/verifica/reconocimiento/{id}', [VerificationController::class, 'verifyReconocimiento'])->name('certificate.verify');
Route::get('/reconocimiento/verify/{folio}', [GenerateParticipationController::class, 'verify'])->name('reconocimiento.verify');

// RUTA PARA FILTRO DINÁMICO DE INSTITUCIONES (Nombre corregido)
Route::get('/instituciones/filtrar', [InstitutionController::class, 'filter'])->name('web.institution.filter');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'dashboard'])->name('dashboard');

    // Verificación de correo
    Route::get('/email/verify', function () {
        return Inertia::render('Auth/VerifyEmail');
    })->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();
        return redirect('/profile');
    })->middleware(['signed'])->name('verification.verify');

    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();
        return back()->with('status', 'verification-link-sent');
    })->middleware(['throttle:6,1'])->name('verification.send');

    Route::get('/verify-code', [VerifyCodeController::class, 'show'])->name('verification.code.form');
    Route::post('/verify-code', [VerifyCodeController::class, 'verify'])->name('verification.code.verify');

    Route::get('/constancias/article', [ConstanciaController::class, 'constancia'])->name('constancia.name');
    Route::get('/articles/{article}/certificate', [ConstanciaController::class, 'generateCertificate'])->name('article.certificate');
    Route::get('/articles/{article}/acceptance-letter-data', [ConstanciaController::class, 'getAcceptanceLetterData'])->name('article.acceptanceLetterData');

    Route::get('/generate/gafetes', [GenerateGafetesController::class, 'generate'])->name('generate.gafetes');
    Route::get('/generate/gafetes-data', [GenerateGafetesController::class, 'getGafetesData'])->name('generate.gafetes.data')->middleware(['role:Admin']);

    Route::get('/diapositivas', [DiapositivaController::class, 'index'])->name('diapositivas.index');
    Route::get('/diapositivas/create-general', [DiapositivaController::class, 'createGeneral'])->name('diapositivas.create-general');
    Route::get('/diapositivas/{article}/create', [DiapositivaController::class, 'create'])->name('diapositivas.create');
    Route::post('/diapositivas', [DiapositivaController::class, 'store'])->name('diapositivas.store');
    Route::get('/diapositivas/{article}', [DiapositivaController::class, 'show'])->name('diapositivas.show');

    Route::get('/generate/participation', [GenerateParticipationController::class, 'generateParticipation'])->name('constancia.generate');
    Route::get('/generate/participation/data', [GenerateParticipationController::class, 'getReconocimientoData'])->name('reconocimiento.data');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile-photo', [ProfileController::class, 'destroyPhoto'])->name('profile.destroyPhoto');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // API para obtener catálogos según la convocatoria seleccionada
    Route::get('/api/calls/{call}/catalogs', [ArticleController::class, 'getCatalogsByCall'])->name('api.calls.catalogs');

    // SEGURIDAD Y CONFIGURACIÓN GLOBAL (Exclusivo SuperAdmin)
    Route::middleware(['role:SuperAdmin|Super Admin'])->group(function () {
        Route::resource('module', ModuleController::class)->parameters(['module' => 'module']);
        Route::resource('permission', PermissionController::class)->names('permission');
        Route::resource('role', RoleController::class)->parameters(['role' => 'role']);
        Route::resource('user', UserController::class)->parameters(['user' => 'user']);

        // INSTITUCIONES (Solo SuperAdmin puede crear/editar/eliminar)
        Route::resource('institution', InstitutionController::class)->parameters(['institution' => 'institution']);
        // Exportación de Instituciones
        Route::get('institution/export', [InstitutionController::class, 'export'])->name('institution.export');

        Route::get('reconocimientos', [ReconocimientoController::class, 'index'])->name('reconocimiento.index');
        Route::patch('reconocimientos/{user}', [ReconocimientoController::class, 'update'])->name('reconocimiento.update');

        Route::get('/admin-assignments', [AdminAssignmentController::class, 'index'])->name('admin.assignments.index');
        Route::get('/admin-assignments/create', [AdminAssignmentController::class, 'create'])->name('admin.assignments.create');
        Route::post('/admin-assignments', [AdminAssignmentController::class, 'store'])->name('admin.assignments.store');
        Route::get('/api/admin-assignments/{user}/calls', [AdminAssignmentController::class, 'getUserCalls'])->name('api.admin.assignments.calls');
        Route::get('/admin-assignments/{user}/edit', [AdminAssignmentController::class, 'edit'])->name('admin.assignments.edit');
        Route::put('/admin-assignments/{user}', [AdminAssignmentController::class, 'update'])->name('admin.assignments.update');
    });

    // GRÁFICAS (Protegido solo para SuperAdmin)
    Route::middleware(['role:SuperAdmin|Super Admin'])->group(function () {
        Route::get('/graficas/article/institution', [ArticleGraphController::class, 'institution'])->name('article.graphs.institution');
        Route::get('/graficas/article/articleType', [ArticleGraphController::class, 'articleType'])->name('article.graphs.articleType');
        Route::get('/graficas/article/status', [ArticleGraphController::class, 'status'])->name('article.graphs.status');
        Route::get('/graficas/article/date', [ArticleGraphController::class, 'date'])->name('article.graphs.date');
        Route::get('/graficas/article/user', [ArticleGraphController::class, 'articlesByRole'])->name('article.graphs.user');
        Route::get('/graficas/article/program', [ArticleGraphController::class, 'articlesByProgram'])->name('article.graphs.program');
        Route::get('/graficas/article/area', [ArticleGraphController::class, 'areasByArticle'])->name('article.graphs.area');
    });

    // CONVOCATORIAS (Accesible para Admin y SuperAdmin)
    Route::resource('call', CallController::class)->parameters(['call' => 'call']);
    // Exportación de Convocatorias
    Route::get('call/export', [CallController::class, 'export'])->name('call.export');


    // RUTAS PARA ADMIN Y SUPERADMIN (Catálogos y Gestión)
    Route::middleware(['role:Admin|SuperAdmin|Super Admin'])->group(function () {
        Route::resource('knowledgeArea', KnowledgeAreaController::class)->parameters(['knowledgeArea' => 'knowledgeArea']);
        Route::resource('criterion', CriterionController::class)->parameters(['criterion' => 'criterion']);
        Route::resource('knowledgeSubArea', KnowledgeSubAreaController::class)->parameters(['knowledgeSubArea' => 'knowledgeSubArea']);
        Route::resource('articleTypes', ArticleTypeController::class)->names('articleType')->except(['show']);

        // Exportaciones de Catálogos
        Route::get('articleTypes/export', [ArticleTypeController::class, 'export'])->name('articleType.export');
        Route::get('knowledgeArea/export', [KnowledgeAreaController::class, 'export'])->name('knowledgeArea.export');
        Route::get('knowledgeSubArea/export', [KnowledgeSubAreaController::class, 'export'])->name('knowledgeSubArea.export');
        Route::get('criterion/export', [CriterionController::class, 'export'])->name('criterion.export');

        Route::get('/records', [RecordController::class, 'index'])->name('records.index');
        Route::get('/records/export', [RecordController::class, 'export'])->name('records.export');

        // INVITACIONES
        Route::resource('invitation', InvitationController::class)->names('invitation')->only(['index', 'create', 'store']);
    });

    Route::resource('article', ArticleController::class)->parameters(['article' => 'article']);
    Route::get('articles/qualify', [ArticleController::class, 'index'])->name('article.qualify');
    Route::get('articles/diffuse', [ArticleController::class, 'index'])->name('article.diffuse');
    Route::get('/article/{article}/authors', [ArticleController::class, 'getAuthors'])->name('article.getAuthors');

    // Exportación de Artículos
    Route::get('articles/export', [ArticleController::class, 'export'])->name('article.export');

    Route::resource('articleReview', ArticleReviewController::class)->parameters(['articleReview' => 'articleReview']);

    // RESTRICCIÓN DE ROLES PARA COMPROBANTES (PAGOS)
    // RESTRICCIÓN DE ROLES PARA COMPROBANTES (PAGOS)
    Route::middleware(['role:SuperAdmin|Super Admin|Admin|Postulante'])->group(function () {
        // Agregamos ->except(['create']) aquí para que no cree la ruta duplicada
        Route::resource('paymentVoucher', PaymentVoucherController::class)
            ->parameters(['paymentVoucher' => 'paymentVoucher'])
            ->except(['create']);

        // Esta es tu ruta personalizada que sí llevará el nombre
        Route::get('paymentVoucher/create/{article}', [PaymentVoucherController::class, 'create'])->name('paymentVoucher.create');

        Route::get('paymentVoucher/show-validate/{paymentVoucher}', [PaymentVoucherController::class, 'showValidate'])->name('paymentVoucher.showValidate');
        Route::put('paymentVoucher/handle-validate/{paymentVoucher}', [PaymentVoucherController::class, 'handleValidate'])->name('paymentVoucher.handleValidate');
    });

    Route::delete('destroy-author/{author}', [AuthorController::class, 'destroy'])->name('author.destroy');
    Route::patch('evaluate/{article}', [ArticleController::class, 'evaluate'])->name('article.evaluate');

    Route::get('/sign-pdf/{article}', [ArticleController::class, 'signPdf'])->name('article.signPdf');

    Route::middleware(['auth'])->group(function () {

        // 1. Rutas específicas y estáticas (SIEMPRE VAN PRIMERO)
        Route::get('/notifications', [NotificationController::class, 'getUserNotifications'])->name('notifications.user');
        Route::post('/notifications/send', [NotificationController::class, 'sendNotification'])->name('notifications.send');
        Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.markAllAsRead');

        // 2. Rutas con parámetros dinámicos (VAN AL FINAL)
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.markAsRead');
    });
});

require __DIR__ . '/auth.php';
