<?php

namespace App\Modules\Identity;

use App\Models\User;
use App\Modules\Tenancy\Tenant;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class PortalPasswordController
{
    public function send(Request $request): RedirectResponse
    {
        abort_unless(config('publisher.password_reset'), 404);
        $input = $request->validate(['email' => ['required', 'email', 'max:254']]);

        Password::sendResetLink($this->credentials($request, $input));

        return back()->with('status', 'Se o e-mail puder acessar este portal, ele receberá um link de recuperação.');
    }

    public function reset(Request $request): RedirectResponse
    {
        abort_unless(config('publisher.password_reset'), 404);
        $input = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'token' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:72', 'confirmed', PasswordRule::min(12)],
        ]);

        $status = Password::reset($this->credentials($request, $input), function (User $user, #[\SensitiveParameter] string $password): void {
            DB::transaction(function () use ($user, $password): void {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                if (config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))->table(config('session.table'))->where('user_id', $user->id)->delete();
                }
                event(new PasswordReset($user));
            });
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'O link de recuperação é inválido ou expirou.']);
        }

        return redirect()->route('login')->with('status', 'Senha atualizada. Entre com a nova senha.');
    }

    private function credentials(Request $request, array $input): array
    {
        $input['email'] = Str::lower($input['email']);
        $tenant = $request->attributes->get(Tenant::class);
        $input[] = fn (Builder $users) => $users->whereIn('id', User::tenantPermissionQuery($tenant, 'portal.access')->select('memberships.user_id'));

        return $input;
    }
}
