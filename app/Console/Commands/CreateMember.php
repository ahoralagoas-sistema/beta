<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Modules\Tenancy\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateMember extends Command
{
    protected $signature = 'publisher:member-create {host} {email} {role : membro ou gestor} {--platform-admin : Concede administração da plataforma no domínio configurado}';

    protected $description = 'Cria um vínculo com o portal e, se necessário, cadastra a conta';

    public function handle(): int
    {
        $email = Str::lower(trim($this->argument('email')));
        $role = $this->argument('role');
        $tenant = Tenant::forHost($this->argument('host'));
        $platform = $this->option('platform-admin');
        if ($tenant === null || Validator::make(['email' => $email], ['email' => 'required|email|max:254'])->fails() ||
            ! in_array($role, ['membro', 'gestor'], true)) {
            $this->error('Informe um domínio cadastrado, e-mail válido e papel membro ou gestor.');

            return self::FAILURE;
        }
        if ($platform && Tenant::forHost((string) config('publisher.platform_host'))?->id !== $tenant->id) {
            $this->error('Cadastre o domínio da administração da plataforma e configure PUBLISHER_PLATFORM_HOST.');

            return self::FAILURE;
        }

        $data = ['email' => $email];
        if (! User::where('email', $email)->exists()) {
            $data['name'] = trim((string) $this->ask('Nome da conta'));
            $data['password'] = $this->secret('Senha inicial (mínimo de 12 caracteres)');
            if (Validator::make($data, ['name' => 'required|string|max:120', 'password' => 'required|string|min:12'])->fails() ||
                strlen($data['password'] ?? '') > 72) {
                $this->error('Informe um nome e uma senha entre 12 caracteres e 72 bytes.');

                return self::FAILURE;
            }
        }

        $changed = DB::transaction(function () use ($tenant, $data, $role, $platform): bool {
            Tenant::query()->lockForUpdate()->findOrFail($tenant->id);
            $user = User::firstOrCreate(['email' => $data['email']], $data);
            $membership = DB::table('memberships')->where(['tenant_id' => $tenant->id, 'user_id' => $user->id]);
            if ($membership->exists() && ! $platform) {
                return false;
            }
            if (! $membership->exists()) {
                DB::table('roles')->insertOrIgnore(['tenant_id' => $tenant->id, 'name' => $role]);
                $roleId = DB::table('roles')->where(['tenant_id' => $tenant->id, 'name' => $role])->value('id');
                foreach ($role === 'gestor' ? ['portal.access', 'portal.manage'] : ['portal.access'] as $permission) {
                    DB::table('permissions')->insertOrIgnore(['name' => $permission]);
                    $permissionId = DB::table('permissions')->where('name', $permission)->value('id');
                    DB::table('permission_role')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId]);
                }
                $membership->insert(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role_id' => $roleId]);
            }
            if ($platform) {
                DB::table('platform_admins')->insertOrIgnore(['user_id' => $user->id]);
            }

            return true;
        });

        if (! $changed) {
            $this->error('A conta já tem um vínculo com este portal.');

            return self::FAILURE;
        }
        $this->info('Acesso provisionado.');

        return self::SUCCESS;
    }
}
