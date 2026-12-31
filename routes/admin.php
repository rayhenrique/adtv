<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Admin\AuthorController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CongregationController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DonationAccountController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\HelpController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ReviewQueueController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VideoController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
        Route::post('/login', [AuthenticatedSessionController::class, 'store'])
            ->middleware('throttle:admin-login')
            ->name('login.store');
    });

    Route::middleware(['auth', 'active'])->group(function (): void {
        Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/perfil/senha', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

        // Central de Ajuda & Controle de Versões (todos os perfis autenticados)
        Route::get('/ajuda', [HelpController::class, 'index'])->name('help.index');
        Route::post('/ajuda/versao-vista', [HelpController::class, 'dismissRelease'])->name('help.dismiss-release');

        // Motor Editorial (Posts)
        Route::resource('posts', PostController::class)->except(['show']);
        Route::post('posts/{post}/submeter', [PostController::class, 'submitForReview'])->name('posts.submit');

        // Fila de Revisão (Admin & Editor)
        Route::get('revisao', [ReviewQueueController::class, 'index'])->name('review.index');
        Route::get('revisao/{post}', [ReviewQueueController::class, 'show'])->name('review.show');
        Route::post('revisao/{post}/aprovar', [ReviewQueueController::class, 'approve'])->name('review.approve');
        Route::post('revisao/{post}/devolver', [ReviewQueueController::class, 'reject'])->name('review.reject');

        // Módulos Editoriais e Agenda
        Route::resource('categorias', CategoryController::class)
            ->parameters(['categorias' => 'category'])
            ->names('categories')
            ->except(['show']);

        Route::resource('autores', AuthorController::class)
            ->parameters(['autores' => 'author'])
            ->names('authors')
            ->except(['show']);

        Route::resource('congregacoes', CongregationController::class)
            ->parameters(['congregacoes' => 'congregation'])
            ->names('congregations')
            ->except(['show']);

        Route::resource('eventos', EventController::class)
            ->parameters(['eventos' => 'event'])
            ->names('events')
            ->except(['show']);

        Route::resource('videos', VideoController::class)->except(['show']);
        Route::post('videos/{video}/destacar', [VideoController::class, 'feature'])->name('videos.feature');
        Route::post('videos/sincronizar', [VideoController::class, 'sync'])->name('videos.sync');

        // Módulos Exclusivos do Admin
        Route::get('banners/link-options', [BannerController::class, 'linkOptions'])->name('banners.link-options');
        Route::patch('banners/hero-posts/{post}/remover', [BannerController::class, 'removeHeroPost'])->name('banners.hero-posts.remove');
        Route::resource('banners', BannerController::class)->except(['show']);

        Route::resource('contas', DonationAccountController::class)
            ->parameters(['contas' => 'donation'])
            ->names('donations')
            ->except(['show']);

        Route::resource('paginas', PageController::class)
            ->parameters(['paginas' => 'page'])
            ->names('pages')
            ->except(['show']);

        Route::resource('usuarios', UserController::class)
            ->parameters(['usuarios' => 'user'])
            ->names('users')
            ->except(['show']);

        Route::get('mensagens', [ContactMessageController::class, 'index'])->name('messages.index');
        Route::get('mensagens/{message}', [ContactMessageController::class, 'show'])->name('messages.show');
        Route::post('mensagens/{message}/arquivar', [ContactMessageController::class, 'archive'])->name('messages.archive');
        Route::delete('mensagens/{message}', [ContactMessageController::class, 'destroy'])->name('messages.destroy');

        Route::get('configuracoes', [SiteSettingController::class, 'edit'])->name('settings.edit');
        Route::put('configuracoes', [SiteSettingController::class, 'update'])->name('settings.update');

        Route::get('auditoria', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });
});
