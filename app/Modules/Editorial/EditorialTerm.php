<?php

namespace App\Modules\Editorial;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'slug'])]
class EditorialTerm extends Model
{
    public const KINDS = [
        'autores' => 'Autores',
        'editorias' => 'Editorias',
        'tags' => 'Tags',
        'municipios' => 'Municípios',
    ];

    public $timestamps = false;
}
