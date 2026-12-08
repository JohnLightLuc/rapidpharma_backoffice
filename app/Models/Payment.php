<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class Payment extends Model
{
    protected $table = 'payments';

    protected $guarded = ['id'];

    public function client(): Relations\BelongsTo { return $this->belongsTo(Client::class); }
}
