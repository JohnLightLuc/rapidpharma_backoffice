<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class BoxDeposit extends Model
{
    protected $table = 'box_deposits';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['scanned_at' => 'datetime'];
    }

    public function box(): Relations\BelongsTo { return $this->belongsTo(CollectionBox::class, 'collection_box_id'); }

    public function client(): Relations\BelongsTo { return $this->belongsTo(Client::class); }

    public function items(): Relations\HasMany { return $this->hasMany(BoxDepositItem::class); }
}
