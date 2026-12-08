<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class SearchResponse extends Model
{
    protected $table = 'search_responses';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['lines' => 'array'];
    }

    public function search(): Relations\BelongsTo { return $this->belongsTo(Search::class); }

    public function pharmacy(): Relations\BelongsTo { return $this->belongsTo(Pharmacy::class); }
}
