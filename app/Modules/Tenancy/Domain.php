<?php

namespace App\Modules\Tenancy;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

#[Fillable(['host'])]
class Domain extends Model
{
    public $timestamps = false;

    protected function host(): Attribute
    {
        return Attribute::set(fn (string $host) => Hostname::normalize($host)
            ?? throw new InvalidArgumentException('Domínio inválido.'));
    }
}
