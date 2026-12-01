<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\Editorial\Article;
use App\Modules\Editorial\ArticlePolicy;
use App\Modules\Identity\EnsureTenantIdentity;
use App\Modules\Tenancy\Hostname;
use App\Modules\Tenancy\Tenant;
use App\Modules\Tenancy\TenantPolicy;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;
use Laravel\Fortify\Fortify;

class IdentityServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Article::class, ArticlePolicy::class);
        Gate::policy(Tenant::class, TenantPolicy::class);
        Gate::define('manage-platform', function (User $user): bool {
            $host = Hostname::normalize((string) config('publisher.platform_host'));

            return $host !== null && Hostname::normalize(request()->getHost()) === $host
                && $user->hasEnabledTwoFactorAuthentication()
                && request()->session()->get('publisher.second_factor') === $user->id
                && DB::table('platform_admins')->where('user_id', $user->id)->exists();
        });

        Fortify::authenticateUsing(function (Request $request): ?User {
            $user = User::where('email', $request->input('email'))->first();
            $tenant = $request->attributes->get(Tenant::class);

            if (strlen($request->input('password')) > 72) {
                return null;
            }

            return $user?->hasTenantPermission($tenant, 'portal.access') && Hash::check($request->input('password'), $user->password)
                ? $user
                : null;
        });

        Fortify::loginView(fn (Request $request) => $this->authPage($request, 'login'));
        Fortify::twoFactorChallengeView(fn (Request $request) => $this->authPage($request, 'challenge'));
        Fortify::confirmPasswordView(fn (Request $request) => $this->authPage($request, 'confirm'));

        RateLimiter::for('portal-login', fn (Request $request) => [
            Limit::perMinute(5)->by('login:'.hash('sha256', $request->getHost().'|'.strtolower(is_string($request->input('email')) ? $request->input('email') : '').'|'.$request->ip())),
            Limit::perMinute(40)->by('login-ip:'.$request->ip()),
        ]);
        RateLimiter::for('portal-two-factor', fn (Request $request) => Limit::perMinute(5)->by('two-factor:'.($request->session()->get('login.id') ?? $request->ip())));

        Event::listen(TwoFactorAuthenticationChallenged::class, function (): void {
            $request = request();
            $tenant = $request->attributes->get(Tenant::class);
            $request->session()->put(EnsureTenantIdentity::CHALLENGE_TENANT, $tenant->id);
        });

        Event::listen(ValidTwoFactorAuthenticationCodeProvided::class, function (ValidTwoFactorAuthenticationCodeProvided $event): void {
            request()->session()->put('publisher.second_factor', $event->user->getAuthIdentifier());
        });

        Event::listen(Login::class, function (Login $event): void {
            $request = request();
            $tenant = $request->attributes->get(Tenant::class);

            if ($tenant !== null) {
                $request->session()->put(EnsureTenantIdentity::SESSION_TENANT, $tenant->id);
                $request->session()->forget(EnsureTenantIdentity::CHALLENGE_TENANT);
                $this->audit('identity.login', $event->user->getAuthIdentifier());
            }
        });

        foreach ([
            Failed::class => 'identity.failed',
            Logout::class => 'identity.logout',
            PasswordReset::class => 'identity.password_reset',
            TwoFactorAuthenticationConfirmed::class => 'identity.two_factor_confirmed',
            TwoFactorAuthenticationFailed::class => 'identity.two_factor_failed',
            TwoFactorAuthenticationDisabled::class => 'identity.two_factor_disabled',
        ] as $event => $action) {
            Event::listen($event, fn ($payload) => $this->audit($action, $payload->user?->getAuthIdentifier()));
        }
    }

    private function authPage(Request $request, string $mode): Response
    {
        return Inertia::render('Auth/Form', [
            'mode' => $mode,
            'portal' => $request->attributes->get(Tenant::class)->name,
            'status' => $request->session()->get('status'),
            'passwordReset' => config('publisher.password_reset'),
        ]);
    }

    private function audit(string $event, ?int $userId): void
    {
        $tenant = request()->attributes->get(Tenant::class);

        if ($tenant !== null) {
            DB::table('audit_logs')->insert([
                'tenant_id' => $tenant->id,
                'user_id' => $userId,
                'event' => $event,
                'created_at' => now(),
            ]);
        }
    }
}
