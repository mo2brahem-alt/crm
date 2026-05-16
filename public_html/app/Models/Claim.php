<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Claim extends Model
{
    protected $fillable = [
        'client_id',
        'quotation_id',
        'contract_id',
        'contract_payment_schedule_id',
        'company_account_id',
        'project_id',
        'change_request_id',
        'parent_claim_id',
        'claim_number',
        'title',
        'issue_date',
        'due_date',
        'subtotal',
        'discount',
        'tax',
        'total',
        'paid_amount',
        'remaining_amount',
        'currency',
        'status',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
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

    public function contractPaymentSchedule(): BelongsTo
    {
        return $this->belongsTo(ContractPaymentSchedule::class);
    }

    public function companyAccount(): BelongsTo
    {
        return $this->belongsTo(CompanyAccount::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function changeRequest(): BelongsTo
    {
        return $this->belongsTo(ChangeRequest::class);
    }

    public function parentClaim(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_claim_id');
    }

    public function childClaims(): HasMany
    {
        return $this->hasMany(self::class, 'parent_claim_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ClaimItem::class);
    }

    public function projectPayments(): HasMany
    {
        return $this->hasMany(ProjectPayment::class)->latest('due_date');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(PaymentReceipt::class)->latest('receipt_date');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest('issue_date');
    }

    public function accountTransactions(): HasMany
    {
        return $this->hasMany(CompanyAccountTransaction::class)->latest('transaction_date');
    }

    public function invoiceBySchedule(): HasOne
    {
        return $this->hasOne(Invoice::class, 'contract_payment_schedule_id', 'contract_payment_schedule_id')
            ->latest('issue_date');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
