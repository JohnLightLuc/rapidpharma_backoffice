<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class ClientAddress extends Model
{
    protected $table = 'client_addresses';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function client(): Relations\BelongsTo { return $this->belongsTo(Client::class); }
}
