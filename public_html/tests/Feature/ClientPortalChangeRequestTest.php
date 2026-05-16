<?php

namespace Tests\Feature;

use App\Models\ChangeRequest;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Notifications\PortalNotification;
use App\Support\ProjectMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ClientPortalChangeRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_submit_a_change_request_on_their_own_project_and_admin_is_notified(): void
    {
        Notification::fake();

        $client = Client::query()->create([
            'name' => 'عميل التجربة',
            'company_name' => 'شركة التجربة',
            'email' => 'client@example.test',
        ]);

        $project = Project::query()->create([
            'client_id' => $client->id,
            'name' => 'مشروع العميل',
            'slug' => 'client-project',
            'type' => 'website',
            'status' => 'in_progress',
            ...ProjectMetrics::financials(25000, 12000),
        ]);

        $admin = User::query()->create([
            'name' => 'مدير النظام',
            'email' => 'admin@example.test',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $clientUser = User::query()->create([
            'name' => 'بوابة العميل',
            'email' => 'portal@example.test',
            'password' => 'password',
            'role' => 'client',
            'client_id' => $client->id,
        ]);

        $response = $this->actingAs($clientUser)->post(route('change-requests.store'), [
            'project_id' => $project->id,
            'title' => 'إضافة لوحة تقارير تنفيذية',
            'description' => 'نحتاج شاشة جديدة لمتابعة المؤشرات داخل المشروع.',
            'request_type' => 'modification',
            'execution_context' => 'during_execution',
            'request_date' => now()->toDateString(),
        ]);

        $changeRequest = ChangeRequest::query()->first();

        $response->assertRedirect(route('change-requests.show', $changeRequest));

        $this->assertNotNull($changeRequest);
        $this->assertSame($project->id, $changeRequest->project_id);
        $this->assertSame('client', $changeRequest->requested_by);
        $this->assertSame('new', $changeRequest->status);
        $this->assertSame(0, (int) $changeRequest->progress_percentage);
        $this->assertSame(0.0, (float) $changeRequest->cost);
        $this->assertSame(0.0, (float) $changeRequest->selling_price);

        Notification::assertSentTo($admin, PortalNotification::class);
    }

    public function test_client_cannot_submit_a_change_request_for_another_clients_project(): void
    {
        $clientA = Client::query()->create([
            'name' => 'العميل الأول',
            'company_name' => 'شركة أولى',
            'email' => 'client-a@example.test',
        ]);

        $clientB = Client::query()->create([
            'name' => 'العميل الثاني',
            'company_name' => 'شركة ثانية',
            'email' => 'client-b@example.test',
        ]);

        $projectB = Project::query()->create([
            'client_id' => $clientB->id,
            'name' => 'مشروع عميل آخر',
            'slug' => 'other-client-project',
            'type' => 'website',
            'status' => 'in_progress',
            ...ProjectMetrics::financials(18000, 7000),
        ]);

        $clientUser = User::query()->create([
            'name' => 'بوابة العميل الأول',
            'email' => 'portal-a@example.test',
            'password' => 'password',
            'role' => 'client',
            'client_id' => $clientA->id,
        ]);

        $this->actingAs($clientUser)
            ->post(route('change-requests.store'), [
                'project_id' => $projectB->id,
                'title' => 'محاولة غير مصرح بها',
                'request_type' => 'modification',
                'execution_context' => 'during_execution',
                'request_date' => now()->toDateString(),
            ])
            ->assertForbidden();
    }

    public function test_internal_update_of_change_request_progress_notifies_the_client(): void
    {
        Notification::fake();

        $client = Client::query()->create([
            'name' => 'عميل التنفيذ',
            'company_name' => 'شركة التنفيذ',
            'email' => 'execution@example.test',
        ]);

        $project = Project::query()->create([
            'client_id' => $client->id,
            'name' => 'مشروع التنفيذ',
            'slug' => 'execution-project',
            'type' => 'mobile_app',
            'status' => 'in_progress',
            ...ProjectMetrics::financials(40000, 22000),
        ]);

        $clientUser = User::query()->create([
            'name' => 'بوابة عميل التنفيذ',
            'email' => 'portal-execution@example.test',
            'password' => 'password',
            'role' => 'client',
            'client_id' => $client->id,
        ]);

        $admin = User::query()->create([
            'name' => 'مدير التنفيذ',
            'email' => 'admin-execution@example.test',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $changeRequest = ChangeRequest::query()->create([
            'project_id' => $project->id,
            'cr_number' => 'CR-20260508-001',
            'title' => 'مهمة تحسين التقارير',
            'request_type' => 'modification',
            'requested_by' => 'client',
            'request_date' => now()->toDateString(),
            'project_status_at_creation' => $project->status,
            'execution_context' => 'during_execution',
            'cost' => 0,
            'selling_price' => 0,
            'profit' => 0,
            'profit_percentage' => 0,
            'status' => 'new',
            'progress_percentage' => 0,
            'created_by' => $clientUser->id,
            'updated_by' => $clientUser->id,
        ]);

        $this->actingAs($admin)
            ->put(route('change-requests.update', $changeRequest), [
                'project_id' => $project->id,
                'cr_number' => $changeRequest->cr_number,
                'title' => $changeRequest->title,
                'description' => 'تمت مراجعة الطلب وبدء العمل عليه.',
                'request_type' => $changeRequest->request_type,
                'requested_by' => 'client',
                'request_date' => $changeRequest->request_date->toDateString(),
                'execution_context' => 'during_execution',
                'cost' => 0,
                'selling_price' => 0,
                'estimated_delivery_date' => now()->addDays(7)->toDateString(),
                'actual_delivery_date' => null,
                'status' => 'in_progress',
                'progress_percentage' => 45,
                'notes' => 'ملاحظة داخلية',
            ])
            ->assertRedirect(route('change-requests.show', $changeRequest));

        $changeRequest->refresh();

        $this->assertSame('in_progress', $changeRequest->status);
        $this->assertSame(45, (int) $changeRequest->progress_percentage);

        Notification::assertSentTo($clientUser, PortalNotification::class);
    }
}
