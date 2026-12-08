<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conversation extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime'];
    }

    public function client() { return $this->belongsTo(Client::class); }

    public function reservation() { return $this->belongsTo(Reservation::class); }

    public function messages() { return $this->hasMany(ConversationMessage::class)->oldest(); }
}
