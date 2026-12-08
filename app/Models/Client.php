<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class Client extends Model
{
    use HasFactory;

    protected $table = 'clients';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['birth_date' => 'date'];
    }

    public function addresses(): Relations\HasMany { return $this->hasMany(ClientAddress::class); }

    public function defaultAddress(): Relations\HasOne { return $this->hasOne(ClientAddress::class)->where('is_default', true); }

    public function organismes(): Relations\BelongsToMany { return $this->belongsToMany(Organisme::class); }

    public function subscriptions(): Relations\HasMany { return $this->hasMany(Subscription::class); }

    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()->where('status', 'active')->whereDate('ends_at', '>=', now())->latest('ends_at')->first();
    }

    public function walletTransactions(): Relations\HasMany { return $this->hasMany(WalletTransaction::class); }

    public function searches(): Relations\HasMany { return $this->hasMany(Search::class); }
}
