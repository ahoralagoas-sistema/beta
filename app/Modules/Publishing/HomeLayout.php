<?php

namespace App\Modules\Publishing;

use App\Modules\Editorial\Article;
use App\Modules\Tenancy\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class HomeLayout extends Model
{
    protected $table = 'home_layout_versions';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['blocks' => 'array', 'created_at' => 'datetime', 'scheduled_for' => 'datetime', 'activated_at' => 'datetime'];
    }

    public static function forPortal(Tenant $tenant): Builder
    {
        return self::where('tenant_id', $tenant->id);
    }

    public function activate(Tenant $tenant): void
    {
        $tenant->forceFill(['home_layout_id' => $this->id])->save();
        $this->forceFill(['activated_at' => now(), 'scheduled_for' => null])->save();
    }

    public static function displayTime(?Carbon $time): ?string
    {
        return $time?->timezone(Article::EDITORIAL_TIMEZONE)->format('d/m/Y H:i');
    }
}
