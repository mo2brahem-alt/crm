<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompanyAccount extends Model
{
    protected $fillable = [
        'name',
        'account_type',
        'account_number',
        'iban',
        'beneficiary_name',
        'bank_name',
        'currency',
        'opening_balance',
        'current_balance',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'current_balance' => 'decimal:2',
        ];
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class)->latest('issue_date');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest('issue_date');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(PaymentReceipt::class)->latest('receipt_date');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CompanyAccountTransaction::class)->orderByDesc('transaction_date')->orderByDesc('id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
