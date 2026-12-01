<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class IdentityTest extends TestCase
{
    use RefreshDatabase;

    private const NORTH = 'http://norte.example.test';

    private const SOUTH = 'http://sul.example.test';

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('publisher:tenant-create', ['name' => 'Norte', 'host' => 'norte.example.test']);
        $this->artisan('publisher:tenant-create', ['name' => 'Sul', 'host' => 'sul.example.test']);
    }

    public function test_login_requires_portal_permission_and_records_session_events(): void
    {
        $user = $this->member();
        $credentials = ['email' => $user->email, 'password' => 'password'];
        $this->postJson(self::SOUTH.'/admin/login', $credentials)->assertUnprocessable();
        $this->assertGuest();

        $this->post(self::NORTH.'/admin/login', $credentials)->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
        $this->get(self::SOUTH.'/admin')->assertForbidden();
        $this->post(self::NORTH.'/admin/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'event' => 'identity.login']);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'event' => 'identity.logout']);
    }

    public function test_a_confirmed_second_factor_is_required_to_finish_login(): void
    {
        $user = $this->member();
        $user->forceFill([
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code'])),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $this->post(self::NORTH.'/admin/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.login', absolute: false));
        $this->assertGuest();
        $this->postJson(self::SOUTH.'/admin/two-factor-challenge', ['recovery_code' => 'recovery-code'])
            ->assertForbidden();
        $this->post(self::NORTH.'/admin/two-factor-challenge', ['recovery_code' => 'recovery-code'])
            ->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
        $this->assertNotContains('recovery-code', $user->refresh()->recoveryCodes());
    }

    public function test_password_reset_link_is_sent_only_from_a_member_portal(): void
    {
        config(['publisher.password_reset' => true]);
        Notification::fake();
        $user = $this->member();

        $this->post(self::SOUTH.'/admin/forgot-password', ['email' => $user->email])->assertRedirect();
        Notification::assertNothingSent();
        $this->post(self::NORTH.'/admin/forgot-password', ['email' => $user->email])->assertRedirect();
        $token = Notification::sent($user, ResetPassword::class)->sole()->token;

        $payload = ['email' => $user->email, 'token' => $token, 'password' => 'senha-nova-1234', 'password_confirmation' => 'senha-nova-1234'];
        $this->postJson(self::SOUTH.'/admin/reset-password', $payload)->assertUnprocessable();
        $this->post(self::NORTH.'/admin/reset-password', $payload)->assertRedirect('/admin/login');
        $this->post(self::NORTH.'/admin/login', ['email' => $user->email, 'password' => $payload['password']])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_rate_limits_invalid_credentials(): void
    {
        $payload = ['email' => 'invalid@example.test', 'password' => 'incorrect'];
        foreach (range(1, 5) as $attempt) {
            $this->postJson(self::NORTH.'/admin/login', $payload)->assertUnprocessable();
        }
        $this->postJson(self::NORTH.'/admin/login', $payload)->assertTooManyRequests();
        $this->assertGuest();
    }

    private function member(): User
    {
        $user = User::factory()->create();
        $id = DB::table('tenants')->where('name', 'Norte')->value('id');
        $role = DB::table('roles')->insertGetId(['tenant_id' => $id, 'name' => 'editor']);
        $permission = DB::table('permissions')->insertGetId(['name' => 'portal.access']);
        DB::table('permission_role')->insert(['role_id' => $role, 'permission_id' => $permission]);
        DB::table('memberships')->insert(['tenant_id' => $id, 'user_id' => $user->id, 'role_id' => $role]);

        return $user;
    }
}
