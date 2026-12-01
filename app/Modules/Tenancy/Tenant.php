<?php

namespace App\Modules\Tenancy;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class Tenant extends Model
{
    protected function casts(): array
    {
        return ['active' => 'boolean', 'portal_menu' => 'array'];
    }

    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class);
    }

    public static function forHost(string $host): ?self
    {
        $host = Hostname::normalize($host);

        if ($host === null) {
            return null;
        }

        return static::query()
            ->where('active', true)
            ->whereHas('domains', fn ($domains) => $domains->where('host', $host))
            ->first();
    }
}
