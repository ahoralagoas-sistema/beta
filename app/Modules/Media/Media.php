<?php

namespace App\Modules\Media;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['alt', 'credit', 'license', 'folder', 'tags'])]
class Media extends Model
{
    protected $table = 'media';

    protected function casts(): array
    {
        return ['variants' => 'array', 'tags' => 'array', 'crop' => 'array'];
    }
}
