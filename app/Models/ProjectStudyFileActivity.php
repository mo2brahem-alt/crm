<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectStudyFileActivity extends Model
{
    protected $fillable = [
        'project_study_file_id',
        'project_id',
        'user_id',
        'action',
        'file_title',
        'visibility_type',
        'properties',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }

    public function studyFile(): BelongsTo
    {
        return $this->belongsTo(ProjectStudyFile::class, 'project_study_file_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
