<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Tenancy\ResolveTenant;
use App\Modules\Tenancy\Tenant;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_provisioning_is_atomic_and_normalizes_the_domain(): void
    {
        $this->artisan('publisher:tenant-create', ['name' => 'Portal Norte', 'host' => 'NORTE.example.test.'])
            ->assertSuccessful();
        $this->assertDatabaseHas('domains', ['host' => 'norte.example.test']);
        $this->artisan('publisher:tenant-create', ['name' => 'Outro portal', 'host' => 'norte.example.test'])
            ->assertFailed();
        $this->artisan('publisher:tenant-create', ['name' => 'Outro portal', 'host' => 'https://example.test'])
            ->assertFailed();
        $this->assertDatabaseCount('tenants', 1);
    }

    public function test_the_request_host_selects_only_its_active_tenant(): void
    {
        Route::get('/tenant-test', fn (Request $request) => $request->attributes->get(Tenant::class)->name)
            ->middleware(ResolveTenant::class);
        $this->artisan('publisher:tenant-create', ['name' => 'Norte', 'host' => 'norte.example.test']);
        $this->artisan('publisher:tenant-create', ['name' => 'Sul', 'host' => 'sul.example.test']);
        $southId = DB::table('tenants')->where('name', 'Sul')->value('id');

        $this->get("http://norte.example.test/tenant-test?tenant_id={$southId}", [
            'X-Forwarded-Host' => 'sul.example.test',
        ])->assertOk()->assertSeeText('Norte');
        $this->get('http://sul.example.test/tenant-test')->assertOk()->assertSeeText('Sul');
        $this->get('http://outro.example.test/tenant-test')->assertNotFound();
        DB::table('tenants')->where('id', $southId)->update(['active' => false]);
        $this->get('http://sul.example.test/tenant-test')->assertNotFound();
    }

    public function test_roles_and_permissions_are_scoped_to_the_membership_tenant(): void
    {
        $north = Tenant::create(['name' => 'Norte']);
        $south = Tenant::create(['name' => 'Sul']);
        $user = User::factory()->create();
        $role = DB::table('roles')->insertGetId(['tenant_id' => $north->id, 'name' => 'editor']);
        $permission = DB::table('permissions')->insertGetId(['name' => 'articles.publish']);
        DB::table('permission_role')->insert(['role_id' => $role, 'permission_id' => $permission]);
        DB::table('memberships')->insert(['tenant_id' => $north->id, 'user_id' => $user->id, 'role_id' => $role]);

        $this->assertTrue($user->hasTenantPermission($north, 'articles.publish'));
        $this->assertFalse($user->hasTenantPermission($north, 'portals.manage'));
        $this->assertFalse($user->hasTenantPermission($south, 'articles.publish'));

        $this->expectException(QueryException::class);
        DB::table('memberships')->insert(['tenant_id' => $south->id, 'user_id' => $user->id, 'role_id' => $role]);
    }
}
