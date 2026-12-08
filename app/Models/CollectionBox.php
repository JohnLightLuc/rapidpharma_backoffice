<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class CollectionBox extends Model
{
    protected $table = 'collection_boxes';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['installed_at' => 'datetime', 'last_collected_at' => 'datetime'];
    }

    public function pharmacy(): Relations\BelongsTo { return $this->belongsTo(Pharmacy::class); }

    public function deposits(): Relations\HasMany { return $this->hasMany(BoxDeposit::class); }

    public function collections(): Relations\HasMany { return $this->hasMany(BoxCollection::class); }

    public function fillPercent(): int
    {
        return (int) min(100, round($this->fill / max(1, $this->capacity) * 100));
    }

    public function needsEmptying(): bool
    {
        return $this->status === 'active' && $this->fillPercent() >= config('rapidpharma.box.alert_threshold');
    }

    /** L'adresse de la box est toujours celle de sa pharmacie. */
    public function address(): string
    {
        return $this->pharmacy->fullAddress();
    }
}
