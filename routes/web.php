<?php

declare(strict_types=1);

use App\Http\Controllers\Portal\CongregationController;
use App\Http\Controllers\Portal\ContactController;
use App\Http\Controllers\Portal\EventController;
use App\Http\Controllers\Portal\HomeController;
use App\Http\Controllers\Portal\PageController;
use App\Http\Controllers\Portal\PostController;
use App\Http\Controllers\Portal\SearchController;
use App\Http\Controllers\Portal\SitemapController;
use App\Http\Controllers\Portal\VideoController;
use Illuminate\Support\Facades\Route;

Route::middleware('track.visit')->group(function (): void {
    Route::get('/', HomeController::class)->name('portal.home');

    // Notícias
    Route::get('/noticias', [PostController::class, 'index'])
        ->defaults('type', 'news')
        ->name('portal.news.index');
    Route::get('/noticias/categoria/{slug}', [PostController::class, 'byCategory'])
        ->name('portal.news.category');
    Route::get('/noticias/{slug}', [PostController::class, 'show'])
        ->defaults('type', 'news')
        ->name('portal.news.show');

    // Artigos
    Route::get('/artigos', [PostController::class, 'index'])
        ->defaults('type', 'article')
        ->name('portal.articles.index');
    Route::get('/artigos/{slug}', [PostController::class, 'show'])
        ->defaults('type', 'article')
        ->name('portal.articles.show');

    // Missões
    Route::get('/missoes', [PostController::class, 'index'])
        ->defaults('type', 'mission')
        ->name('portal.missions.index');
    Route::get('/missoes/{slug}', [PostController::class, 'show'])
        ->defaults('type', 'mission')
        ->name('portal.missions.show');

    // Lições Bíblicas
    Route::get('/licoes', [PostController::class, 'index'])
        ->defaults('type', 'bible_lesson')
        ->name('portal.bible-lessons.index');
    Route::get('/licoes/{slug}', [PostController::class, 'show'])
        ->defaults('type', 'bible_lesson')
        ->name('portal.bible-lessons.show');

    // Congregações
    Route::get('/congregacoes', [CongregationController::class, 'index'])->name('portal.congregations.index');
    Route::get('/congregacoes/{slug}', [CongregationController::class, 'show'])->name('portal.congregations.show');

    // Eventos
    Route::get('/eventos', [EventController::class, 'index'])->name('portal.events.index');
    Route::get('/eventos/{slug}', [EventController::class, 'show'])->name('portal.events.show');

    // TV AD / Vídeos
    Route::get('/videos', [VideoController::class, 'index'])->name('portal.videos.index');
    Route::get('/tv-ad/{video:youtube_id}', [VideoController::class, 'show'])->name('portal.videos.show');

    // Páginas Institucionais Dinâmicas
    Route::get('/pagina/{slug}', [PageController::class, 'show'])->name('portal.pages.show');

    // Busca Global
    Route::get('/busca', SearchController::class)->name('portal.search');

    // Contato
    Route::get('/contato', [ContactController::class, 'create'])->name('portal.contact');
    Route::post('/contato', [ContactController::class, 'store'])
        ->middleware('throttle:contact-form')
        ->name('portal.contact.store');
});

// SEO — Sitemap Dinâmico
Route::get('/sitemap.xml', SitemapController::class)->name('portal.sitemap');

require __DIR__.'/admin.php';
