<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class Ticket extends Model
{
    use HasFactory;

    protected $table = 'tickets';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['first_response_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public const STATUSES = ['new' => 'Nouveau', 'in_progress' => 'En cours', 'waiting' => 'En attente du demandeur', 'solved' => 'Résolu', 'closed' => 'Clôturé'];

    public const CLOSE_REASONS = ['Résolu', 'Recrédit effectué', 'Sans suite', 'Doublon'];

    public function messages(): Relations\HasMany { return $this->hasMany(TicketMessage::class)->oldest(); }

    public function assignee(): Relations\BelongsTo { return $this->belongsTo(Admin::class, 'assigned_to'); }

    public function requester(): Client|Pharmacy|null
    {
        return $this->origin === 'client' ? Client::find($this->requester_id) : Pharmacy::find($this->requester_id);
    }

    public function isOpen(): bool
    {
        return $this->status !== 'closed';
    }
}
