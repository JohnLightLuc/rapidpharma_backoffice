<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class Organisme extends Model
{
    use HasFactory;

    protected $table = 'organismes';

    protected $guarded = ['id'];

    public function pharmacies(): Relations\BelongsToMany { return $this->belongsToMany(Pharmacy::class)->withTimestamps(); }

    public function clients(): Relations\BelongsToMany { return $this->belongsToMany(Client::class); }

    /** Les noms sont toujours stockés en majuscules, espaces normalisés. */
    public function setNameAttribute(string $value): void
    {
        $this->attributes['name'] = mb_strtoupper(preg_replace('/\s+/', ' ', trim($value)));
    }
}
