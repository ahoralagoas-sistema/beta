<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_uses_the_publisher_inertia_shell(): void
    {
        $this->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertSee('lang="pt-BR"', false)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->where('name', 'Publisher')
            );
    }

    public function test_laravel_health_endpoint_responds(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_local_migrations_create_the_required_infrastructure_tables(): void
    {
        foreach (['users', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }
    }

    public function test_unknown_routes_return_not_found(): void
    {
        $this->get('/inexistente')->assertNotFound();
    }
}
