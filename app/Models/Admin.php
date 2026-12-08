<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Admin extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $guarded = ['id'];

    protected $hidden = ['remember_token', 'invite_token'];

    protected function casts(): array
    {
        return ['last_login_at' => 'datetime', 'invite_expires_at' => 'datetime'];
    }

    public function roleConfig(): array
    {
        return config('roles.'.$this->role, []);
    }

    /** Retourne 'w', 'r' ou null pour un module. */
    public function accessTo(string $module): ?string
    {
        $access = $this->roleConfig()['access'] ?? [];

        return $access === '*' ? 'w' : ($access[$module] ?? null);
    }

    public function canRead(string $module): bool
    {
        return $this->accessTo($module) !== null;
    }

    public function canWrite(string $module): bool
    {
        return $this->accessTo($module) === 'w';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class, 'assigned_to');
    }
}
