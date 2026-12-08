<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class GardePlanning extends Model
{
    protected $table = 'garde_plannings';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['weeks' => 'array', 'published_at' => 'datetime'];
    }
}
