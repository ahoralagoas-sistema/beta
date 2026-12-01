<?php

use App\Modules\Identity\EnsureTenantIdentity;
use App\Modules\Tenancy\ResolveTenant;
use Laravel\Fortify\Features;

return [
    'middleware' => ['web', ResolveTenant::class, EnsureTenantIdentity::class, 'auth.session'],
    'prefix' => 'admin',
    'home' => '/admin',
    'lowercase_usernames' => true,
    'limiters' => ['login' => 'portal-login', 'two-factor' => 'portal-two-factor'],
    'redirects' => ['logout' => '/', 'password-confirmation' => '/admin/seguranca'],
    'features' => [Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true])],
];
