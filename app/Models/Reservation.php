<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class Reservation extends Model
{
    protected $table = 'reservations';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function pharmacy(): Relations\BelongsTo { return $this->belongsTo(Pharmacy::class); }

    public function client(): Relations\BelongsTo { return $this->belongsTo(Client::class); }
}
