<?php

namespace Database\Seeders;

use App\Modules\Tenancy\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoPortalSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Os dados demonstrativos exigem ambiente local ou de testes.');
        }

        DB::transaction(function (): void {
            foreach ([
                'norte.publisher.test' => 'Demonstração — Portal Norte',
                'sul.publisher.test' => 'Demonstração — Portal Sul',
            ] as $host => $name) {
                if (DB::table('domains')->where('host', $host)->exists()) {
                    continue;
                }
                Tenant::create(['name' => $name])->domains()->create(['host' => $host]);
            }
        });
    }
}
