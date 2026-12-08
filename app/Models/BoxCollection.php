<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class BoxCollection extends Model
{
    protected $table = 'box_collections';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['collected_at' => 'datetime'];
    }

    public $timestamps = false;
}
