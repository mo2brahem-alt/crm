<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmailContract
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'client_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function uploadedAttachments(): HasMany
    {
        return $this->hasMany(ProjectAttachment::class, 'uploaded_by');
    }

    public function uploadedChangeRequestAttachments(): HasMany
    {
        return $this->hasMany(ChangeRequestAttachment::class, 'uploaded_by');
    }

    public function changeRequestMessages(): HasMany
    {
        return $this->hasMany(ChangeRequestMessage::class, 'sender_user_id');
    }

    public function uploadedChangeRequestMessageAttachments(): HasMany
    {
        return $this->hasMany(ChangeRequestMessageAttachment::class, 'uploaded_by');
    }

    public function uploadedStudyFiles(): HasMany
    {
        return $this->hasMany(ProjectStudyFile::class, 'uploaded_by');
    }

    public function studyFileActivities(): HasMany
    {
        return $this->hasMany(ProjectStudyFileActivity::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }

    public function isClient(): bool
    {
        return $this->role === 'client';
    }

    public function isInternal(): bool
    {
        return $this->isAdmin() || $this->isStaff();
    }
}
