<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Client;
use App\Models\CompanyAccount;
use App\Models\CompanyAccountTransaction;
use App\Models\Invoice;
use App\Models\PaymentReceipt;
use App\Models\Project;
use App\Models\ProjectPayment;
use App\Models\User;
use App\Services\ClaimInvoiceSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ClaimInvoiceAccountingSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_can_be_issued_from_claim_and_copies_company_account(): void
    {
        [$client, $project, $account] = $this->baseRecords();
        $claim = $this->claim($client, $project, $account);

        $invoice = app(ClaimInvoiceSyncService::class)->createInvoiceFromClaim($claim);

        $this->assertSame($claim->id, $invoice->claim_id);
        $this->assertSame($account->id, $invoice->company_account_id);
        $this->assertSame('invoiced', $claim->fresh()->status);
    }

    public function test_partial_and_full_receipts_update_invoice_claim_and_account_ledger(): void
    {
        [$client, $project, $account] = $this->baseRecords();
        $claim = $this->claim($client, $project, $account);
        $invoice = $this->invoice($client, $project, $claim, $account);
        $payment = $this->projectPayment($project, $claim);

        PaymentReceipt::query()->create([
            'project_payment_id' => $payment->id,
            'project_id' => $project->id,
            'client_id' => $client->id,
            'claim_id' => $claim->id,
            'invoice_id' => $invoice->id,
            'company_account_id' => $account->id,
            'receipt_number' => 'REC-TEST-001',
            'receipt_date' => now()->toDateString(),
            'amount_received' => 40,
            'currency' => 'EGP',
            'payment_method' => 'bank_transfer',
        ]);

        $this->assertSame('partially_paid', $invoice->fresh()->status);
        $this->assertSame(40.0, (float) $invoice->fresh()->paid_amount);
        $this->assertSame(60.0, (float) $invoice->fresh()->due_amount);
        $this->assertSame('partially_paid', $claim->fresh()->status);
        $this->assertSame(40.0, (float) $account->fresh()->current_balance);
        $this->assertSame(1, CompanyAccountTransaction::query()->where('receipt_id', 1)->count());

        PaymentReceipt::query()->create([
            'project_payment_id' => $payment->id,
            'project_id' => $project->id,
            'client_id' => $client->id,
            'claim_id' => $claim->id,
            'invoice_id' => $invoice->id,
            'company_account_id' => $account->id,
            'receipt_number' => 'REC-TEST-002',
            'receipt_date' => now()->toDateString(),
            'amount_received' => 60,
            'currency' => 'EGP',
            'payment_method' => 'bank_transfer',
        ]);

        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('paid', $claim->fresh()->status);
        $this->assertSame(100.0, (float) $account->fresh()->current_balance);
    }

    public function test_cancelling_invoice_recalculates_claim_status(): void
    {
        [$client, $project, $account] = $this->baseRecords();
        $claim = $this->claim($client, $project, $account);
        $invoice = $this->invoice($client, $project, $claim, $account);

        $this->assertSame('invoiced', $claim->fresh()->status);

        $invoice->forceFill(['status' => 'cancelled'])->save();

        $this->assertSame('due', $claim->fresh()->status);
    }

    public function test_client_cannot_see_company_account_data_or_access_other_client_invoice(): void
    {
        [$client, $project, $account] = $this->baseRecords();
        $claim = $this->claim($client, $project, $account);
        $invoice = $this->invoice($client, $project, $claim, $account);

        [$otherClient, $otherProject, $otherAccount] = $this->baseRecords('other');
        $otherClaim = $this->claim($otherClient, $otherProject, $otherAccount, 'CLM-OTHER-001');
        $otherInvoice = $this->invoice($otherClient, $otherProject, $otherClaim, $otherAccount, 'INV-OTHER-001');

        $clientUser = User::query()->create([
            'name' => 'Client User',
            'email' => 'client@example.test',
            'password' => 'password',
            'role' => 'client',
            'client_id' => $client->id,
        ]);

        $this->actingAs($clientUser)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Invoices/Show')
                ->where('invoice.company_account', null)
            );

        $this->actingAs($clientUser)
            ->get(route('invoices.show', $otherInvoice))
            ->assertForbidden();
    }

    public function test_existing_invoice_without_claim_still_syncs_safely(): void
    {
        [$client, $project] = $this->baseRecords();

        $invoice = Invoice::query()->create([
            'client_id' => $client->id,
            'project_id' => $project->id,
            'invoice_number' => 'INV-LEGACY-001',
            'title' => 'Legacy Invoice',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
            'subtotal' => 120,
            'discount' => 0,
            'tax' => 0,
            'total' => 120,
            'paid_amount' => 20,
            'due_amount' => 100,
            'currency' => 'EGP',
            'status' => 'issued',
        ]);

        app(ClaimInvoiceSyncService::class)->syncInvoicePaymentStatus($invoice);

        $this->assertNull($invoice->fresh()->claim_id);
        $this->assertSame('partially_paid', $invoice->fresh()->status);
    }

    private function baseRecords(string $suffix = 'main'): array
    {
        $client = Client::query()->create([
            'name' => "Client {$suffix}",
            'email' => "{$suffix}@example.test",
        ]);

        $project = Project::query()->create([
            'client_id' => $client->id,
            'name' => "Project {$suffix}",
            'slug' => "project-{$suffix}",
            'type' => 'website',
            'currency' => 'EGP',
            'price' => 100,
            'cost' => 0,
            'profit' => 100,
            'profit_percentage' => 100,
            'status' => 'in_progress',
        ]);

        $account = CompanyAccount::query()->create([
            'name' => "Account {$suffix}",
            'account_type' => 'bank',
            'beneficiary_name' => 'Infinity 4Tech',
            'currency' => 'EGP',
            'opening_balance' => 0,
            'current_balance' => 0,
            'status' => 'active',
        ]);

        return [$client, $project, $account];
    }

    private function claim(Client $client, Project $project, CompanyAccount $account, string $number = 'CLM-TEST-001'): Claim
    {
        $claim = Claim::query()->create([
            'client_id' => $client->id,
            'project_id' => $project->id,
            'company_account_id' => $account->id,
            'claim_number' => $number,
            'title' => 'Project Claim',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
            'subtotal' => 100,
            'discount' => 0,
            'tax' => 0,
            'total' => 100,
            'paid_amount' => 0,
            'remaining_amount' => 100,
            'currency' => 'EGP',
            'status' => 'due',
        ]);

        $claim->items()->create([
            'item_name' => 'Service',
            'quantity' => 1,
            'unit_price' => 100,
            'total' => 100,
        ]);

        return $claim;
    }

    private function invoice(Client $client, Project $project, Claim $claim, CompanyAccount $account, string $number = 'INV-TEST-001'): Invoice
    {
        return Invoice::query()->create([
            'client_id' => $client->id,
            'claim_id' => $claim->id,
            'project_id' => $project->id,
            'company_account_id' => $account->id,
            'invoice_number' => $number,
            'title' => 'Project Invoice',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(10)->toDateString(),
            'subtotal' => 100,
            'discount' => 0,
            'tax' => 0,
            'total' => 100,
            'paid_amount' => 0,
            'due_amount' => 100,
            'currency' => 'EGP',
            'status' => 'issued',
        ]);
    }

    private function projectPayment(Project $project, Claim $claim): ProjectPayment
    {
        return ProjectPayment::query()->create([
            'project_id' => $project->id,
            'claim_id' => $claim->id,
            'title' => 'Claim collection',
            'payment_type' => 'claim',
            'amount' => 100,
            'paid_amount' => 0,
            'remaining_amount' => 100,
            'currency' => 'EGP',
            'status' => 'not_due',
        ]);
    }
}
