<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\EnsureTenantIdentity;
use Database\Seeders\DemoPortalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_update_only_the_current_portal(): void
    {
        [$north, $south, $user] = $this->portals('gestor');

        $this->actingAs($user)->withSession([EnsureTenantIdentity::SESSION_TENANT => $north]);
        $this->patchJson('http://norte.example.test/admin/configuracoes', ['name' => ''])->assertUnprocessable();
        $this->patchJson('http://sul.example.test/admin/configuracoes', ['name' => 'Invasão'])->assertForbidden();
        $this->patch('http://norte.example.test/admin/configuracoes', ['name' => 'Novo Norte', 'tenant_id' => $south])
            ->assertRedirect('/admin/configuracoes');
        $this->assertDatabaseHas('tenants', ['id' => $north, 'name' => 'Novo Norte']);
        $this->assertDatabaseHas('tenants', ['id' => $south, 'name' => 'Sul']);
        $this->assertDatabaseHas('audit_logs', ['tenant_id' => $north, 'user_id' => $user->id, 'event' => 'portal.settings_updated']);
    }

    public function test_dashboard_counts_only_members_visible_to_the_manager(): void
    {
        [$north, , $user] = $this->portals('gestor');

        $this->withoutVite()->actingAs($user)->withSession([EnsureTenantIdentity::SESSION_TENANT => $north]);
        $this->get('http://norte.example.test/admin')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->where('memberCount', 1)
        );
    }

    public function test_member_cannot_change_settings_and_platform_requires_a_distinct_grant(): void
    {
        [$north, , $user] = $this->portals('membro');
        config(['publisher.platform_host' => 'norte.example.test']);

        $this->actingAs($user)->withSession([EnsureTenantIdentity::SESSION_TENANT => $north]);
        $this->patchJson('http://norte.example.test/admin/configuracoes', ['name' => 'Mudança'])->assertForbidden();
        $this->get('http://norte.example.test/admin/plataforma')->assertForbidden();
    }

    public function test_platform_actions_require_two_factor_in_the_session_and_a_dedicated_grant(): void
    {
        [$north, $south, $user] = $this->portals('gestor');
        config(['publisher.platform_host' => 'norte.example.test']);
        $this->artisan('publisher:member-create', [
            'host' => 'norte.example.test',
            'email' => $user->email,
            'role' => 'gestor',
            '--platform-admin' => true,
        ])->assertSuccessful();

        $user->forceFill([
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $this->actingAs($user)->withSession([EnsureTenantIdentity::SESSION_TENANT => $north]);
        $this->patchJson("http://norte.example.test/admin/plataforma/{$south}", ['active' => false])->assertForbidden();
        $this->withSession(['publisher.second_factor' => $user->id]);
        $this->patchJson("http://norte.example.test/admin/plataforma/{$north}", ['active' => false])->assertForbidden();
        $this->patch("http://norte.example.test/admin/plataforma/{$south}", ['active' => false])->assertRedirect();
        $this->assertDatabaseHas('tenants', ['id' => $south, 'active' => false]);
        $this->assertDatabaseHas('audit_logs', ['tenant_id' => $south, 'event' => 'platform.portal_suspended']);
    }

    public function test_demo_seed_can_be_run_twice_with_no_unmarked_accounts(): void
    {
        $this->seed(DemoPortalSeeder::class);
        $this->seed(DemoPortalSeeder::class);
        $this->assertDatabaseCount('tenants', 2);
        $this->assertDatabaseHas('tenants', ['name' => 'Demonstração — Portal Norte']);
        $this->assertDatabaseHas('tenants', ['name' => 'Demonstração — Portal Sul']);
        $this->assertDatabaseCount('users', 0);
    }

    private function portals(string $role): array
    {
        $this->artisan('publisher:tenant-create', ['name' => 'Norte', 'host' => 'norte.example.test'])->assertSuccessful();
        $this->artisan('publisher:tenant-create', ['name' => 'Sul', 'host' => 'sul.example.test'])->assertSuccessful();
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->artisan('publisher:member-create', ['host' => 'norte.example.test', 'email' => $user->email, 'role' => $role])->assertSuccessful();
        $this->artisan('publisher:member-create', ['host' => 'sul.example.test', 'email' => $otherUser->email, 'role' => 'gestor'])->assertSuccessful();

        return [DB::table('domains')->where('host', 'norte.example.test')->value('tenant_id'),
            DB::table('domains')->where('host', 'sul.example.test')->value('tenant_id'), $user];
    }
}
