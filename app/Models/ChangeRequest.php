<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChangeRequest extends Model
{
    protected $fillable = [
        'project_id',
        'cr_number',
        'title',
        'description',
        'request_type',
        'requested_by',
        'request_date',
        'project_status_at_creation',
        'execution_context',
        'cost',
        'selling_price',
        'profit',
        'profit_percentage',
        'estimated_delivery_date',
        'actual_delivery_date',
        'status',
        'progress_percentage',
        'notes',
        'approved_at',
        'rejected_at',
        'closed_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'request_date' => 'date',
            'estimated_delivery_date' => 'date',
            'actual_delivery_date' => 'date',
            'cost' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'profit' => 'decimal:2',
            'profit_percentage' => 'decimal:2',
            'progress_percentage' => 'integer',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ChangeRequestAttachment::class)->latest();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChangeRequestMessage::class)->oldest();
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class)->latest('issue_date');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class)->latest('issue_date');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest('issue_date');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isApprovedForBilling(): bool
    {
        return in_array($this->status, ['approved', 'in_progress', 'completed', 'invoiced', 'closed'], true);
    }

    public function isRejected(): bool
    {
        return in_array($this->status, ['rejected', 'cancelled'], true);
    }

    public function allowsClaimStatus(string $status): bool
    {
        if ($this->isRejected()) {
            return $status === 'draft';
        }

        if ($this->isApprovedForBilling()) {
            return true;
        }

        return $status === 'draft';
    }
}
