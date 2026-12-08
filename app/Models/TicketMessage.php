<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations;

class TicketMessage extends Model
{
    protected $table = 'ticket_messages';

    protected $guarded = ['id'];

    public function ticket(): Relations\BelongsTo { return $this->belongsTo(Ticket::class); }

    public function admin(): Relations\BelongsTo { return $this->belongsTo(Admin::class); }
}
