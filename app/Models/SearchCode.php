<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class SearchCode extends Model
{
    use HasFactory;

    protected $table = 'search_codes';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime', 'expires_at' => 'datetime', 'used_at' => 'datetime'];
    }

    public function pharmacy(): Relations\BelongsTo { return $this->belongsTo(Pharmacy::class); }

    public function isUsable(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }
}
