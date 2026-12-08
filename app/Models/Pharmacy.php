<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class Pharmacy extends Model
{
    use HasFactory;

    protected $table = 'pharmacies';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['hours' => 'array', 'services' => 'array', 'available' => 'boolean', 'validated_at' => 'datetime'];
    }

    public function documents(): Relations\HasMany { return $this->hasMany(PharmacyDocument::class); }

    public function users(): Relations\HasMany { return $this->hasMany(PharmacyUser::class); }

    public function organismes(): Relations\BelongsToMany { return $this->belongsToMany(Organisme::class)->withTimestamps(); }

    public function box(): Relations\HasOne { return $this->hasOne(CollectionBox::class); }

    public function responses(): Relations\HasMany { return $this->hasMany(SearchResponse::class); }

    public function fullAddress(): string
    {
        return trim($this->name.', '.$this->quartier.' · '.$this->commune.', '.$this->ville, ' ,·');
    }
}
