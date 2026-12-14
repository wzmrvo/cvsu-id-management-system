<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'program',
    'years',
    'is_confirmed',
])]
class ProgramDuration extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'years' => 'integer',
            'is_confirmed' => 'boolean',
        ];
    }
}
