<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiConversation extends Model
{
    protected $fillable = [
        'visitor_token',
        'title',
        'status',
        'message_count',
        'last_message_at',
    ];

    protected $casts = [
        'message_count' => 'integer',
        'last_message_at' => 'datetime',
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(AiMessage::class, 'conversation_id')->orderBy('id');
    }

    public function getMaskedSessionAttribute(): string
    {
        $token = (string) $this->visitor_token;
        if (strlen($token) <= 10) {
            return 'vis_' . substr(sha1($token), 0, 8);
        }

        return substr($token, 0, 6) . '…' . substr($token, -4);
    }
}
