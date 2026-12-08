<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class Subscription extends Model
{
    protected $table = 'subscriptions';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_at' => 'date', 'ends_at' => 'date'];
    }

    public function client(): Relations\BelongsTo { return $this->belongsTo(Client::class); }
}
