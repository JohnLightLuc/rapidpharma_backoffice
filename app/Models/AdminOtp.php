<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class AdminOtp extends Model
{
    protected $table = 'admin_otps';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'locked_until' => 'datetime', 'consumed_at' => 'datetime'];
    }

    public function admin(): Relations\BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
