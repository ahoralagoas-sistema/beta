<?php

use App\Modules\Administration\PlatformController;
use App\Modules\Administration\PortalAdminController;
use App\Modules\AI\AiAdminController;
use App\Modules\AI\AiAssistantController;
use App\Modules\Editorial\ArticleController;
use App\Modules\Editorial\ArticleWorkflowController;
use App\Modules\Editorial\EditorialActivityController;
use App\Modules\Editorial\EditorialNotificationController;
use App\Modules\Editorial\EditorialTaskController;
use App\Modules\Editorial\EditorialTerm;
use App\Modules\Editorial\EditorialTermController;
use App\Modules\Identity\EnsureTenantIdentity;
use App\Modules\Identity\PortalPasswordController;
use App\Modules\Media\MediaController;
use App\Modules\Publishing\HomeAdminController;
use App\Modules\Publishing\PortalController;
use App\Modules\Publishing\PortalFeedController;
use App\Modules\Publishing\PortalNavigation;
use App\Modules\Publishing\PortalRedirectController;
use App\Modules\Publishing\RequirePublicPortal;
use App\Modules\Publishing\SiteAdminController;
use App\Modules\Tenancy\ResolveTenant;
use App\Modules\Tenancy\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function (Request $request, PortalController $portal) {
    $tenant = Tenant::forHost($request->getHost());

    if ($tenant !== null && config('publisher.public_portal')) {
        return $request->header('X-Inertia') ? Inertia::location(route('home')) : $portal->home($tenant);
    }

    return Inertia::render('Home', [
        'name' => $tenant?->name ?? config('app.name'),
        'tagline' => $tenant?->tagline,
        'portalAvailable' => $tenant !== null,
    ]);
})->name('home');

Route::get('/robots.txt', [PortalFeedController::class, 'robots']);

Route::middleware([RequirePublicPortal::class, ResolveTenant::class])->group(function (): void {
    Route::get('/sitemap.xml', [PortalFeedController::class, 'index']);
    Route::get('/sitemaps/site.xml', [PortalFeedController::class, 'site']);
    Route::get('/sitemaps/artigos-{page}.xml', [PortalFeedController::class, 'articles'])->where('page', '[1-9][0-9]{0,4}');
    Route::get('/sitemap-noticias.xml', [PortalFeedController::class, 'news']);
    Route::get('/sitemap-imagens.xml', [PortalFeedController::class, 'images']);
    Route::get('/sitemaps/imagens-{page}.xml', [PortalFeedController::class, 'images'])->where('page', '[1-9][0-9]{0,4}');
    Route::get('/rss.xml', [PortalFeedController::class, 'rss']);
    Route::get('/mais-lidas', [PortalController::class, 'popular']);
    Route::get('/noticias', [PortalController::class, 'news']);
    Route::get('/noticias/{slug}', [PortalController::class, 'article']);
    Route::get('/{kind}/{slug}', [PortalController::class, 'taxonomy'])->whereIn('kind', array_keys(PortalNavigation::GROUPS));
    Route::get('/busca', [PortalController::class, 'search']);
    Route::get('/paginas/{slug}', [PortalController::class, 'page']);
    Route::get('/imagens/{asset}/{size}/{format}', [PortalController::class, 'media'])
        ->whereNumber('asset')->whereIn('size', ['s', 'm', 'l'])->whereIn('format', ['webp', 'avif']);
});

Route::prefix('admin')->middleware([ResolveTenant::class, EnsureTenantIdentity::class, 'auth.session'])->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/forgot-password', function (Request $request) {
            abort_unless(config('publisher.password_reset'), 404);

            return Inertia::render('Auth/Form', [
                'mode' => 'forgot',
                'portal' => $request->attributes->get(Tenant::class)->name,
                'status' => $request->session()->get('status'),
            ]);
        })->name('password.request');
        Route::get('/reset-password/{token}', function (Request $request, string $token) {
            abort_unless(config('publisher.password_reset'), 404);

            return Inertia::render('Auth/Form', [
                'mode' => 'reset',
                'portal' => $request->attributes->get(Tenant::class)->name,
                'email' => is_string($request->query('email')) ? $request->query('email') : '',
                'token' => $token,
            ])->toResponse($request)->header('Referrer-Policy', 'no-referrer');
        })->name('password.reset');
        Route::post('/forgot-password', [PortalPasswordController::class, 'send'])->middleware('throttle:5,1')->name('password.email');
        Route::post('/reset-password', [PortalPasswordController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
    });

    Route::middleware('auth')->group(function (): void {
        Route::get('/', [PortalAdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/ia', [AiAdminController::class, 'index'])->name('admin.ai');
        Route::patch('/ia/provedores/{engine}', [AiAdminController::class, 'provider'])->middleware('throttle:20,1');
        Route::post('/ia/provedores/{engine}/testar', [AiAdminController::class, 'test'])->middleware('throttle:10,1');
        Route::post('/ia/prompts', [AiAdminController::class, 'prompt'])->middleware('throttle:20,1');

        Route::get('/configuracoes', [PortalAdminController::class, 'settings'])->name('admin.settings');
        Route::patch('/configuracoes', [PortalAdminController::class, 'update']);
        Route::get('/plataforma', [PlatformController::class, 'index'])->name('admin.platform');
        Route::patch('/plataforma/{portal}', [PlatformController::class, 'update'])->whereNumber('portal');

        Route::get('/home', [HomeAdminController::class, 'index'])->name('portal.home-manager');
        Route::post('/home', [HomeAdminController::class, 'store']);
        Route::get('/home/noticias', [HomeAdminController::class, 'options'])->middleware('throttle:60,1');
        Route::get('/home/{version}/previa', [HomeAdminController::class, 'preview'])->whereNumber('version');
        Route::post('/home/{version}/ativar', [HomeAdminController::class, 'activate'])->whereNumber('version');
        Route::get('/redirecionamentos', [PortalRedirectController::class, 'index']);
        Route::post('/redirecionamentos', [PortalRedirectController::class, 'save']);
        Route::patch('/redirecionamentos/{item}', [PortalRedirectController::class, 'save'])->whereNumber('item');
        Route::delete('/redirecionamentos/{item}', [PortalRedirectController::class, 'destroy'])->whereNumber('item');
        Route::get('/site', [SiteAdminController::class, 'index']);
        Route::post('/site/paginas', [SiteAdminController::class, 'savePage']);
        Route::patch('/site/paginas/{page}', [SiteAdminController::class, 'savePage'])->whereNumber('page');
        Route::patch('/site/menu', [SiteAdminController::class, 'menu']);
        Route::get('/midia', [MediaController::class, 'index'])->name('media.library');
        Route::post('/midia', [MediaController::class, 'store'])->middleware('throttle:15,1');
        Route::get('/midia-opcoes', [MediaController::class, 'options'])->middleware('throttle:60,1');
        Route::patch('/midia/{asset}', [MediaController::class, 'update'])->whereNumber('asset');
        Route::patch('/midia/{asset}/recorte', [MediaController::class, 'crop'])->whereNumber('asset')->middleware('throttle:20,1');
        Route::get('/midia/{asset}/arquivo/{size}/{format}', [MediaController::class, 'file'])
            ->whereNumber('asset')->whereIn('size', ['s', 'm', 'l', 'recorte'])->whereIn('format', ['webp', 'avif']);
        Route::get('/artigos', [ArticleController::class, 'index'])->name('editorial.articles');
        Route::get('/artigos/novo', [ArticleController::class, 'create']);
        Route::post('/artigos', [ArticleController::class, 'store']);
        Route::get('/artigos/{article}', [ArticleController::class, 'show'])->whereNumber('article')->name('editorial.article');
        Route::patch('/artigos/{article}', [ArticleController::class, 'update'])->whereNumber('article');
        Route::patch('/artigos/{article}/conteudo', [ArticleController::class, 'content'])->whereNumber('article')->middleware('throttle:60,1');
        Route::get('/artigos/{article}/assistente', [AiAssistantController::class, 'index'])->whereNumber('article')->name('editorial.ai');
        Route::post('/artigos/{article}/assistente', [AiAssistantController::class, 'generate'])->whereNumber('article')->middleware('throttle:10,1');
        Route::patch('/artigos/{article}/assistente/{suggestion}', [AiAssistantController::class, 'review'])->whereNumber(['article', 'suggestion']);
        Route::get('/artigos/{article}/previa', [ArticleController::class, 'preview'])->whereNumber('article');
        Route::delete('/artigos/{article}', [ArticleController::class, 'destroy'])->whereNumber('article');
        Route::post('/artigos/lote', [ArticleWorkflowController::class, 'bulk']);
        Route::get('/artigos/{article}/fluxo', [ArticleWorkflowController::class, 'show'])->whereNumber('article')->name('editorial.workflow');
        Route::post('/artigos/{article}/fluxo', [ArticleWorkflowController::class, 'update'])->whereNumber('article');
        Route::get('/notificacoes', [EditorialNotificationController::class, 'index']);
        Route::patch('/notificacoes/{notification}', [EditorialNotificationController::class, 'read'])->whereNumber('notification');
        Route::get('/artigos/{article}/historico', [EditorialActivityController::class, 'index'])->whereNumber('article')->name('editorial.history');
        Route::get('/artigos/{article}/historico/{version}', [EditorialActivityController::class, 'compare'])->whereNumber(['article', 'version']);
        Route::post('/artigos/{article}/historico/{version}/restaurar', [EditorialActivityController::class, 'restore'])->whereNumber(['article', 'version']);
        Route::post('/artigos/{article}/comentarios', [EditorialActivityController::class, 'comment'])->whereNumber('article');
        Route::get('/pautas', [EditorialTaskController::class, 'index'])->name('editorial.tasks');
        Route::post('/pautas', [EditorialTaskController::class, 'store']);
        Route::patch('/pautas/{task}', [EditorialTaskController::class, 'update'])->whereNumber('task');
        Route::get('/calendario', [EditorialTaskController::class, 'calendar']);
        Route::prefix('classificacao/{kind}')->whereIn('kind', array_keys(EditorialTerm::KINDS))->group(function (): void {
            Route::get('/', [EditorialTermController::class, 'index']);
            Route::post('/', [EditorialTermController::class, 'store']);
            Route::patch('/{term}', [EditorialTermController::class, 'update'])->whereNumber('term');
            Route::delete('/{term}', [EditorialTermController::class, 'destroy'])->whereNumber('term');
        });

        Route::get('/seguranca', fn (Request $request) => Inertia::render('Admin/Security', [
            'portal' => $request->attributes->get(Tenant::class)->name,
            'canManage' => Gate::allows('update', $request->attributes->get(Tenant::class)),
            'canManagePlatform' => Gate::allows('manage-platform'),
            'enabled' => $request->user()->hasEnabledTwoFactorAuthentication(),
            'pending' => (bool) $request->user()->two_factor_secret && ! $request->user()->hasEnabledTwoFactorAuthentication(),
            'confirmedPassword' => now()->timestamp - (int) $request->session()->get('auth.password_confirmed_at', 0) < config('auth.password_timeout'),
        ]))->name('admin.security');
    });
});
