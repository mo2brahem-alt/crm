<?php

namespace App\Models;

use App\Support\ProjectMetrics;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = [
        'client_id',
        'quotation_id',
        'contract_id',
        'name',
        'slug',
        'type',
        'currency',
        'description',
        'logo',
        'price',
        'cost',
        'profit',
        'profit_percentage',
        'start_date',
        'expected_delivery_date',
        'actual_delivery_date',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'cost' => 'decimal:2',
            'profit' => 'decimal:2',
            'profit_percentage' => 'decimal:2',
            'start_date' => 'date',
            'expected_delivery_date' => 'date',
            'actual_delivery_date' => 'date',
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

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function stages(): HasMany
    {
        return $this->hasMany(ProjectStage::class)->orderBy('sort_order');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ProjectAttachment::class)->latest();
    }

    public function studyFiles(): HasMany
    {
        return $this->hasMany(ProjectStudyFile::class)->orderBy('sort_order')->latest('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ProjectPayment::class)->latest('due_date');
    }

    public function costPayments(): HasMany
    {
        return $this->hasMany(ProjectCostPayment::class)->latest('paid_at');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class)->latest('issue_date');
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(ChangeRequest::class)->latest('request_date');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class)->latest('issue_date');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest('issue_date');
    }

    public function stageProgress(): int
    {
        return ProjectMetrics::progress(
            $this->relationLoaded('stages')
                ? $this->stages
                : $this->stages()->get(),
        );
    }

    public function paymentSummary(): array
    {
        $payments = $this->relationLoaded('payments')
            ? $this->payments
            : $this->payments()->get();

        return [
            'agreed' => round((float) $payments->sum('amount'), 2),
            'received' => round((float) $payments->sum('paid_amount'), 2),
            'remaining' => round((float) $payments->sum('remaining_amount'), 2),
        ];
    }
}
