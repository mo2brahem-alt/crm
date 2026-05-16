<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectStudyFile extends Model
{
    protected $fillable = [
        'project_id',
        'uploaded_by',
        'title',
        'description',
        'original_file_name',
        'stored_file_path',
        'mime_type',
        'file_size',
        'visibility_type',
        'is_client_viewable',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'is_client_viewable' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ProjectStudyFileActivity::class)->latest();
    }

    public function previewType(): string
    {
        if (str_starts_with((string) $this->mime_type, 'image/')) {
            return 'image';
        }

        if ($this->mime_type === 'application/pdf') {
            return 'pdf';
        }

        return 'unsupported';
    }

    public function supportsPreview(): bool
    {
        return $this->previewType() !== 'unsupported';
    }
}
