<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class PharmacyUser extends Model
{
    protected $table = 'pharmacy_users';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['rights' => 'array', 'active' => 'boolean'];
    }

    public function pharmacy(): Relations\BelongsTo { return $this->belongsTo(Pharmacy::class); }
}
