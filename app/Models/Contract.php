<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Contract extends Model
{
    protected $fillable = [
        'client_id',
        'quotation_id',
        'contract_number',
        'title',
        'description',
        'contract_date',
        'start_date',
        'expected_end_date',
        'total_amount',
        'currency',
        'status',
        'notes',
        'terms',
        'payment_terms',
        'created_by',
        'updated_by',
        'approved_at',
        'activated_at',
    ];

    protected function casts(): array
    {
        return [
            'contract_date' => 'date',
            'start_date' => 'date',
            'expected_end_date' => 'date',
            'total_amount' => 'decimal:2',
            'approved_at' => 'datetime',
            'activated_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function paymentSchedules(): HasMany
    {
        return $this->hasMany(ContractPaymentSchedule::class)->orderBy('sort_order');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class)->latest('issue_date');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest('issue_date');
    }

    public function project(): HasOne
    {
        return $this->hasOne(Project::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isApprovedLike(): bool
    {
        return in_array($this->status, ['approved', 'active', 'completed'], true);
    }

    public function isActivatable(): bool
    {
        return in_array($this->status, ['approved', 'active'], true);
    }
}
