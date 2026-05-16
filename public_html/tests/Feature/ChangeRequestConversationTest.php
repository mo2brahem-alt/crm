<?php

namespace Tests\Feature;

use App\Models\ChangeRequest;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Notifications\PortalNotification;
use App\Support\ProjectMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ChangeRequestConversationTest extends TestCase
{
    use RefreshDatabase;

    public function test_internal_user_can_send_requirements_request_and_client_is_notified(): void
    {
        Notification::fake();

        [$client, $project, $clientUser, $admin, $changeRequest] = $this->seedConversationActors();

        $response = $this->actingAs($admin)->post(route('change-requests.messages.store', $changeRequest), [
            'message_type' => 'requirements_request',
            'body' => 'نحتاج وصفًا أدق للسيناريو المطلوب قبل بدء التنفيذ، مع توضيح نقاط الاستخدام الأساسية.',
        ]);

        $response->assertRedirect(route('change-requests.show', $changeRequest));

        $this->assertDatabaseHas('change_request_messages', [
            'change_request_id' => $changeRequest->id,
            'sender_user_id' => $admin->id,
            'sender_role' => 'admin',
            'message_type' => 'requirements_request',
        ]);

        Notification::assertSentTo($clientUser, PortalNotification::class);
    }

    public function test_client_can_reply_with_attachment_and_internal_users_are_notified(): void
    {
        Notification::fake();

        [$client, $project, $clientUser, $admin, $changeRequest] = $this->seedConversationActors();

        $response = $this->actingAs($clientUser)->post(route('change-requests.messages.store', $changeRequest), [
            'message_type' => 'client_reply',
            'body' => 'أرفقت ملف المتطلبات المحدث، ونحتاج اعتماد نفس التدفق المذكور داخله.',
            'attachments' => [
                UploadedFile::fake()->create('requirements.pdf', 200, 'application/pdf'),
            ],
        ]);

        $response->assertRedirect(route('change-requests.show', $changeRequest));

        $messageId = (int) \DB::table('change_request_messages')
            ->where('change_request_id', $changeRequest->id)
            ->where('sender_user_id', $clientUser->id)
            ->value('id');

        $this->assertDatabaseHas('change_request_message_attachments', [
            'change_request_message_id' => $messageId,
            'uploaded_by' => $clientUser->id,
            'file_name' => 'requirements.pdf',
        ]);

        Notification::assertSentTo($admin, PortalNotification::class);
    }

    public function test_client_cannot_reply_to_change_request_of_another_client(): void
    {
        [$client, $project, $clientUser, $admin, $changeRequest] = $this->seedConversationActors();

        $otherClient = Client::query()->create([
            'name' => 'عميل آخر',
            'company_name' => 'شركة أخرى',
            'email' => 'other-client@example.test',
        ]);

        $otherClientUser = User::query()->create([
            'name' => 'بوابة عميل آخر',
            'email' => 'other-portal@example.test',
            'password' => 'password',
            'role' => 'client',
            'client_id' => $otherClient->id,
        ]);

        $this->actingAs($otherClientUser)
            ->post(route('change-requests.messages.store', $changeRequest), [
                'message_type' => 'client_reply',
                'body' => 'محاولة غير مصرح بها.',
            ])
            ->assertForbidden();
    }

    private function seedConversationActors(): array
    {
        $client = Client::query()->create([
            'name' => 'عميل المحادثة',
            'company_name' => 'شركة المحادثة',
            'email' => 'conversation-client@example.test',
        ]);

        $project = Project::query()->create([
            'client_id' => $client->id,
            'name' => 'مشروع المحادثة',
            'slug' => 'conversation-project',
            'type' => 'website',
            'status' => 'in_progress',
            ...ProjectMetrics::financials(30000, 15000),
        ]);

        $clientUser = User::query()->create([
            'name' => 'بوابة العميل',
            'email' => 'conversation-portal@example.test',
            'password' => 'password',
            'role' => 'client',
            'client_id' => $client->id,
        ]);

        $admin = User::query()->create([
            'name' => 'مدير المشروع',
            'email' => 'conversation-admin@example.test',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $changeRequest = ChangeRequest::query()->create([
            'project_id' => $project->id,
            'cr_number' => 'CR-20260509-001',
            'title' => 'تعديل تدفق المهمة',
            'description' => 'طلب مبدئي من العميل.',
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

        return [$client, $project, $clientUser, $admin, $changeRequest];
    }
}
