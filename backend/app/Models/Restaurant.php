<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Restaurant extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_healthy_lunch_eligible' => 'boolean',
        ];
    }
}