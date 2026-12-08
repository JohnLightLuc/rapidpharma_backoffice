<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class PharmacyDocument extends Model
{
    protected $table = 'pharmacy_documents';

    protected $guarded = ['id'];

    public function pharmacy(): Relations\BelongsTo { return $this->belongsTo(Pharmacy::class); }
}
