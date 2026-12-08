<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class Search extends Model
{
    use HasFactory;

    protected $table = 'searches';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['products' => 'array', 'with_coverage' => 'boolean'];
    }

    public function client(): Relations\BelongsTo { return $this->belongsTo(Client::class); }

    public function code(): Relations\BelongsTo { return $this->belongsTo(SearchCode::class, 'search_code_id'); }

    public function responses(): Relations\HasMany { return $this->hasMany(SearchResponse::class); }

    public function reservation(): Relations\HasOne { return $this->hasOne(Reservation::class); }
}
