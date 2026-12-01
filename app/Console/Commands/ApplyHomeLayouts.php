<?php

namespace App\Console\Commands;

use App\Modules\Publishing\HomeLayout;
use App\Modules\Tenancy\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ApplyHomeLayouts extends Command
{
    protected $signature = 'publisher:apply-home-layouts';

    protected $description = 'Ativa versões de home no horário programado';

    public function handle(): int
    {
        $due = HomeLayout::query()->where('scheduled_for', '<=', now())
            ->whereIn('tenant_id', Tenant::where('active', true)->select('id'))
            ->orderBy('scheduled_for')->orderBy('id')->limit(250)->get(['id', 'tenant_id']);

        foreach ($due as $item) {
            DB::transaction(function () use ($item): void {
                $tenant = Tenant::where('active', true)->lockForUpdate()->find($item->tenant_id);
                if ($tenant !== null) {
                    $version = HomeLayout::forPortal($tenant)->where('scheduled_for', '<=', now())->find($item->id);
                    $version?->activate($tenant);
                }
            }, attempts: 3);
        }

        return self::SUCCESS;
    }
}
