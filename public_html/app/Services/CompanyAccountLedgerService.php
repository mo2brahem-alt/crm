<?php

namespace App\Services;

use App\Models\CompanyAccount;
use App\Models\CompanyAccountTransaction;
use App\Models\PaymentReceipt;
use App\Support\ErpOptions;
use Illuminate\Support\Facades\DB;

class CompanyAccountLedgerService
{
    public function createAccount(array $payload, ?int $userId = null): CompanyAccount
    {
        return DB::transaction(function () use ($payload, $userId): CompanyAccount {
            $account = CompanyAccount::query()->create([
                ...$payload,
                'opening_balance' => round((float) $payload['opening_balance'], 2),
                'current_balance' => 0,
            ]);

            $this->syncOpeningBalanceTransaction($account, (float) $account->opening_balance, $userId);
            $this->recalculateBalances($account);

            return $account->fresh();
        });
    }

    public function updateAccount(CompanyAccount $account, array $payload, ?int $userId = null): CompanyAccount
    {
        return DB::transaction(function () use ($account, $payload, $userId): CompanyAccount {
            $openingBalance = round((float) $payload['opening_balance'], 2);

            $account->fill([
                ...$payload,
                'opening_balance' => $openingBalance,
            ])->save();

            $this->syncOpeningBalanceTransaction($account, $openingBalance, $userId);
            $this->recalculateBalances($account);

            return $account->fresh();
        });
    }

    public function syncReceiptCollection(PaymentReceipt $receipt, ?int $userId = null): void
    {
        $receipt->loadMissing(['companyAccount', 'claim', 'invoice', 'project', 'client']);

        if (! $receipt->company_account_id) {
            return;
        }

        DB::transaction(function () use ($receipt, $userId): void {
            $existingTransaction = CompanyAccountTransaction::query()
                ->where('receipt_id', $receipt->id)
                ->where('transaction_type', 'customer_collection')
                ->first();

            $previousAccountId = $existingTransaction?->company_account_id;

            if ($existingTransaction && (int) $existingTransaction->company_account_id !== (int) $receipt->company_account_id) {
                $existingTransaction->delete();

                if ($previousAccountId) {
                    $previousAccount = CompanyAccount::query()->find($previousAccountId);

                    if ($previousAccount) {
                        $this->recalculateBalances($previousAccount);
                    }
                }

                $existingTransaction = null;
            }

            CompanyAccountTransaction::query()->updateOrCreate(
                [
                    'receipt_id' => $receipt->id,
                    'transaction_type' => 'customer_collection',
                ],
                [
                    'company_account_id' => $receipt->company_account_id,
                    'direction' => 'in',
                    'amount' => round((float) $receipt->amount_received, 2),
                    'reference_type' => PaymentReceipt::class,
                    'reference_id' => $receipt->id,
                    'claim_id' => $receipt->claim_id,
                    'invoice_id' => $receipt->invoice_id,
                    'project_id' => $receipt->project_id,
                    'client_id' => $receipt->client_id,
                    'transaction_date' => $receipt->receipt_date,
                    'description' => $receipt->notes ?: 'تحصيل فعلي مرتبط بإيصال '.$receipt->receipt_number,
                    'created_by' => $existingTransaction?->created_by ?: $userId,
                ],
            );

            $this->recalculateBalances($receipt->companyAccount()->firstOrFail());
        });
    }

    public function deleteReceiptCollection(PaymentReceipt $receipt): void
    {
        DB::transaction(function () use ($receipt): void {
            $transaction = CompanyAccountTransaction::query()
                ->where('receipt_id', $receipt->id)
                ->where('transaction_type', 'customer_collection')
                ->first();

            if (! $transaction) {
                return;
            }

            $accountId = $transaction->company_account_id;
            $transaction->delete();

            if ($accountId) {
                $account = CompanyAccount::query()->find($accountId);

                if ($account) {
                    $this->recalculateBalances($account);
                }
            }
        });
    }

    public function selectionOptions(?string $currency = null, ?int $selectedId = null): array
    {
        return CompanyAccount::query()
            ->when($selectedId, function ($query) use ($selectedId) {
                $query->where(function ($innerQuery) use ($selectedId) {
                    $innerQuery
                        ->where('status', 'active')
                        ->orWhere('id', $selectedId);
                });
            }, fn ($query) => $query->where('status', 'active'))
            ->orderByRaw("case when status = 'active' then 0 else 1 end")
            ->orderByRaw($currency ? "case when currency = ? then 0 else 1 end" : '0', $currency ? [$currency] : [])
            ->orderBy('name')
            ->get()
            ->map(fn (CompanyAccount $account) => [
                'id' => $account->id,
                'name' => $account->name,
                'account_type' => $account->account_type,
                'account_type_label' => ErpOptions::labels('company_account_types')[$account->account_type] ?? $account->account_type,
                'account_number' => $account->account_number,
                'account_suffix' => $account->account_number ? substr($account->account_number, -4) : null,
                'iban' => $account->iban,
                'beneficiary_name' => $account->beneficiary_name,
                'bank_name' => $account->bank_name,
                'currency' => $account->currency,
                'currency_label' => ErpOptions::labels('project_currencies')[$account->currency] ?? $account->currency,
                'status' => $account->status,
                'status_label' => ErpOptions::labels('company_account_statuses')[$account->status] ?? $account->status,
                'current_balance' => (float) $account->current_balance,
                'notes' => $account->notes,
            ])
            ->values()
            ->all();
    }

    public function recalculateBalances(CompanyAccount $account): void
    {
        $balance = 0.0;

        $transactions = CompanyAccountTransaction::query()
            ->where('company_account_id', $account->id)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        foreach ($transactions as $transaction) {
            $before = round($balance, 2);
            $signedAmount = $transaction->direction === 'out'
                ? -1 * round((float) $transaction->amount, 2)
                : round((float) $transaction->amount, 2);

            $balance = round($before + $signedAmount, 2);

            if (
                round((float) $transaction->balance_before, 2) !== $before
                || round((float) $transaction->balance_after, 2) !== $balance
            ) {
                $transaction->forceFill([
                    'balance_before' => $before,
                    'balance_after' => $balance,
                ])->save();
            }
        }

        if (round((float) $account->current_balance, 2) !== round($balance, 2)) {
            $account->forceFill([
                'current_balance' => $balance,
            ])->save();
        }
    }

    private function syncOpeningBalanceTransaction(CompanyAccount $account, float $openingBalance, ?int $userId = null): void
    {
        $existing = $account->transactions()
            ->where('transaction_type', 'opening_balance')
            ->whereNull('receipt_id')
            ->orderBy('id')
            ->first();

        if (round($openingBalance, 2) === 0.0) {
            $existing?->delete();

            return;
        }

        $payload = [
            'company_account_id' => $account->id,
            'transaction_type' => 'opening_balance',
            'direction' => $openingBalance >= 0 ? 'in' : 'out',
            'amount' => abs(round($openingBalance, 2)),
            'reference_type' => CompanyAccount::class,
            'reference_id' => $account->id,
            'transaction_date' => optional($account->created_at)->toDateString() ?: now()->toDateString(),
            'description' => 'الرصيد الافتتاحي للحساب '.$account->name,
            'created_by' => $existing?->created_by ?: $userId,
        ];

        if ($existing) {
            $existing->update($payload);

            return;
        }

        $account->transactions()->create($payload);
    }
}
