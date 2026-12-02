<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'chat_session_id',
        'role',
        'content',
    ];

    /**
     * Get the chat session that owns the message
     */
    public function chatSession()
    {
        return $this->belongsTo(ChatSession::class);
    }
}
