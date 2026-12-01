<?php

namespace App\Modules\AI;

use App\Modules\Tenancy\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AiProvider extends Model
{
    protected $hidden = ['secret'];

    public static function forPortal(Tenant $tenant): Builder
    {
        return self::where('tenant_id', $tenant->id);
    }

    protected function casts(): array
    {
        return [
            'engine' => AiEngine::class,
            'enabled' => 'boolean',
            'secret' => 'encrypted',
        ];
    }
}
