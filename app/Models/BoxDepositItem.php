<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class BoxDepositItem extends Model
{
    protected $table = 'box_deposit_items';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['expiry_date' => 'date'];
    }

    public $timestamps = false;
}
