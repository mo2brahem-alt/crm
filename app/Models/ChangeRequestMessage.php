<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChangeRequestMessage extends Model
{
    protected $fillable = [
        'change_request_id',
        'sender_user_id',
        'sender_role',
        'message_type',
        'body',
    ];

    public function changeRequest(): BelongsTo
    {
        return $this->belongsTo(ChangeRequest::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ChangeRequestMessageAttachment::class)->latest();
    }

    public function isFromClient(): bool
    {
        return $this->sender_role === 'client';
    }
}
