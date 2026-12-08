<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class WalletTransaction extends Model
{
    protected $table = 'wallet_transactions';

    protected $guarded = ['id'];

    public function client(): Relations\BelongsTo { return $this->belongsTo(Client::class); }
}
