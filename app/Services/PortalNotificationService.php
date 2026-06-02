<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\ChangeRequest;
use App\Models\ChangeRequestMessage;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\PaymentReceipt;
use App\Models\ProjectStudyFile;
use App\Models\Quotation;
use App\Models\User;
use App\Notifications\PortalNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class PortalNotificationService
{
    public function summaryFor(?User $user, int $limit = 10): array
    {
        if (! $user || ! Schema::hasTable('notifications')) {
            return [
                'items' => [],
                'unread_count' => 0,
                'sound_url' => $this->soundUrl(),
            ];
        }

        $notifications = $user->notifications()
            ->latest()
            ->limit(max(1, min($limit, 20)))
            ->get();

        return [
            'items' => $notifications->map(fn (DatabaseNotification $notification) => $this->format($notification))
                ->values()
                ->all(),
            'unread_count' => $user->unreadNotifications()->count(),
            'sound_url' => $this->soundUrl(),
        ];
    }

    public function markAsRead(User $user, string $notificationId): ?DatabaseNotification
    {
        if (! Schema::hasTable('notifications')) {
            return null;
        }

        /** @var DatabaseNotification|null $notification */
        $notification = $user->notifications()->whereKey($notificationId)->first();

        if (! $notification) {
            return null;
        }

        if (! $notification->read_at) {
            $notification->markAsRead();
        }

        return $notification->fresh();
    }

    public function markAllAsRead(User $user): int
    {
        if (! Schema::hasTable('notifications')) {
            return 0;
        }

        $notifications = $user->unreadNotifications()->get();
        $count = $notifications->count();

        if ($count > 0) {
            $notifications->markAsRead();
        }

        return $count;
    }

    public function notifyClientQuotationPublished(Quotation $quotation, ?User $actor = null): void
    {
        $quotation->loadMissing(['project', 'client']);

        $this->notifyClientUsers(
            (int) $quotation->client_id,
            $this->payload(
                title: 'عرض سعر جديد',
                message: 'تمت مشاركة عرض السعر '.$quotation->quotation_number.' للمشروع '.($quotation->project?->name ?: $quotation->title).'.',
                type: 'quotation',
                level: 'info',
                icon: 'file-text',
                actionUrl: route('quotations.show', $quotation),
                entityId: $quotation->id,
                actor: $actor,
            ),
            $actor,
        );
    }

    public function notifyClientContractCreated(Contract $contract, ?User $actor = null): void
    {
        $contract->loadMissing(['project', 'client']);

        $this->notifyClientUsers(
            (int) $contract->client_id,
            $this->payload(
                title: 'عقد جديد',
                message: 'تم إنشاء العقد '.$contract->contract_number.' وربطه بالمشروع '.($contract->project?->name ?: $contract->title).'.',
                type: 'contract',
                level: 'info',
                icon: 'file-signature',
                actionUrl: route('contracts.show', $contract),
                entityId: $contract->id,
                actor: $actor,
            ),
            $actor,
        );
    }

    public function notifyClientContractApproved(Contract $contract, ?User $actor = null): void
    {
        $contract->loadMissing(['project', 'client']);

        $this->notifyClientUsers(
            (int) $contract->client_id,
            $this->payload(
                title: 'تم اعتماد العقد',
                message: 'تم اعتماد العقد '.$contract->contract_number.' وإنشاء المطالبات والفواتير المرتبطة به.',
                type: 'contract',
                level: 'success',
                icon: 'badge-check',
                actionUrl: route('contracts.show', $contract),
                entityId: $contract->id,
                actor: $actor,
            ),
            $actor,
        );
    }

    public function notifyClientContractActivated(Contract $contract, ?User $actor = null): void
    {
        $contract->loadMissing(['project', 'client']);

        $this->notifyClientUsers(
            (int) $contract->client_id,
            $this->payload(
                title: 'تم تفعيل العقد',
                message: 'تم تفعيل العقد '.$contract->contract_number.' وأصبح المشروع جاهزًا للمتابعة داخل البوابة.',
                type: 'contract',
                level: 'success',
                icon: 'rocket',
                actionUrl: route('contracts.show', $contract),
                entityId: $contract->id,
                actor: $actor,
            ),
            $actor,
        );
    }

    public function notifyClientClaimIssued(Claim $claim, ?User $actor = null): void
    {
        $claim->loadMissing(['project', 'client']);

        $this->notifyClientUsers(
            (int) $claim->client_id,
            $this->payload(
                title: 'مطالبة جديدة',
                message: 'تم إصدار المطالبة '.$claim->claim_number.' بقيمة '.number_format((float) $claim->total, 2).' '.($claim->currency ?: 'EGP').'.',
                type: 'claim',
                level: 'warning',
                icon: 'hand-coins',
                actionUrl: route('claims.show', $claim),
                entityId: $claim->id,
                actor: $actor,
            ),
            $actor,
        );
    }

    public function notifyClientInvoiceIssued(Invoice $invoice, ?User $actor = null): void
    {
        $invoice->loadMissing(['project', 'client']);

        $this->notifyClientUsers(
            (int) $invoice->client_id,
            $this->payload(
                title: 'فاتورة جديدة',
                message: 'تم إصدار الفاتورة '.$invoice->invoice_number.' بقيمة '.number_format((float) $invoice->total, 2).' '.($invoice->currency ?: 'EGP').'.',
                type: 'invoice',
                level: 'warning',
                icon: 'receipt-text',
                actionUrl: route('invoices.show', $invoice),
                entityId: $invoice->id,
                actor: $actor,
            ),
            $actor,
        );
    }

    public function notifyClientReceiptRecorded(PaymentReceipt $receipt, ?User $actor = null): void
    {
        $receipt->loadMissing(['project', 'client']);

        $this->notifyClientUsers(
            (int) $receipt->client_id,
            $this->payload(
                title: 'تم تسجيل تحصيل',
                message: 'تم تسجيل إيصال '.$receipt->receipt_number.' بمبلغ '.number_format((float) $receipt->amount_received, 2).' '.($receipt->currency ?: 'EGP').'.',
                type: 'receipt',
                level: 'success',
                icon: 'wallet-cards',
                actionUrl: route('payment-receipts.show', $receipt),
                entityId: $receipt->id,
                actor: $actor,
            ),
            $actor,
        );
    }

    public function notifyClientStudyFileShared(ProjectStudyFile $studyFile, ?User $actor = null, bool $isUpdate = false): void
    {
        if (! $studyFile->is_client_viewable) {
            return;
        }

        $studyFile->loadMissing(['project.client']);

        $this->notifyClientUsers(
            (int) $studyFile->project?->client_id,
            $this->payload(
                title: $isUpdate ? 'تحديث ملف دراسة المشروع' : 'ملف دراسة مشروع جديد',
                message: $isUpdate
                    ? 'تم تحديث الملف "'.$studyFile->title.'" وأصبح متاحًا لك داخل المشروع '.$studyFile->project?->name.'.'
                    : 'تمت إضافة الملف "'.$studyFile->title.'" ضمن ملفات دراسة المشروع '.$studyFile->project?->name.'.',
                type: 'study_file',
                level: 'info',
                icon: 'shield-check',
                actionUrl: route('projects.show', $studyFile->project),
                entityId: $studyFile->id,
                actor: $actor,
            ),
            $actor,
        );
    }

    public function notifyInternalChangeRequestSubmitted(ChangeRequest $changeRequest, User $actor): void
    {
        $changeRequest->loadMissing(['project.client']);

        $this->notifyInternalUsers(
            $this->payload(
                title: 'مهمة / طلب تعديل جديد من العميل',
                message: 'أرسل العميل '.$actor->name.' مهمة جديدة على المشروع '.$changeRequest->project?->name.' وتم تسجيلها كطلب تعديل بعنوان "'.$changeRequest->title.'".',
                type: 'change-request',
                level: 'warning',
                icon: 'messages-square',
                actionUrl: route('change-requests.show', $changeRequest),
                entityId: $changeRequest->id,
                actor: $actor,
            ),
            $actor,
        );
    }

    public function notifyClientChangeRequestUpdated(
        ChangeRequest $changeRequest,
        ?User $actor = null,
        ?string $previousStatus = null,
        ?int $previousProgress = null,
    ): void {
        $changeRequest->loadMissing(['project.client']);

        $statusChanged = $previousStatus !== null && $previousStatus !== $changeRequest->status;
        $progressChanged = $previousProgress !== null && $previousProgress !== (int) $changeRequest->progress_percentage;

        if (! $statusChanged && ! $progressChanged) {
            return;
        }

        $title = 'تحديث على طلب التعديل';
        $message = 'تم تحديث طلب التعديل '.$changeRequest->cr_number.' على المشروع '.$changeRequest->project?->name.'.';

        if ($statusChanged && $changeRequest->status === 'approved') {
            $title = 'تم اعتماد طلب التعديل';
            $message = 'تم اعتماد طلب التعديل '.$changeRequest->cr_number.' وبدء تجهيزه للعمل على المشروع '.$changeRequest->project?->name.'.';
        } elseif ($statusChanged && $changeRequest->status === 'in_progress') {
            $title = 'بدء العمل على طلب التعديل';
            $message = 'بدأ الفريق تنفيذ طلب التعديل '.$changeRequest->cr_number.'، ونسبة الإنجاز الحالية '.$changeRequest->progress_percentage.'%.';
        } elseif ($statusChanged && in_array($changeRequest->status, ['completed', 'invoiced', 'closed'], true)) {
            $title = 'اكتمل طلب التعديل';
            $message = 'اكتمل تنفيذ طلب التعديل '.$changeRequest->cr_number.' وأصبحت نسبة الإنجاز '.$changeRequest->progress_percentage.'%.';
        } elseif ($statusChanged && in_array($changeRequest->status, ['rejected', 'cancelled'], true)) {
            $title = 'تحديث حالة طلب التعديل';
            $message = 'تم تحديث حالة طلب التعديل '.$changeRequest->cr_number.' إلى '.$this->changeRequestStatusLabel($changeRequest->status).'.';
        } elseif ($progressChanged) {
            $title = 'تحديث نسبة إنجاز طلب التعديل';
            $message = 'تم تحديث نسبة إنجاز طلب التعديل '.$changeRequest->cr_number.' إلى '.$changeRequest->progress_percentage.'%.';
        }

        $this->notifyClientUsers(
            (int) $changeRequest->project?->client_id,
            $this->payload(
                title: $title,
                message: $message,
                type: 'change-request',
                level: 'info',
                icon: 'git-branch-plus',
                actionUrl: route('change-requests.show', $changeRequest),
                entityId: $changeRequest->id,
                actor: $actor,
            ),
            $actor,
        );
    }

    public function notifyClientChangeRequestMessagePosted(
        ChangeRequest $changeRequest,
        ChangeRequestMessage $message,
        ?User $actor = null,
    ): void {
        $changeRequest->loadMissing(['project.client']);

        $title = match ($message->message_type) {
            'requirements_request' => 'طلب متطلبات لاستكمال طلب التعديل',
            'attachments_request' => 'طلب مرفقات لاستكمال طلب التعديل',
            default => 'رسالة جديدة على طلب التعديل',
        };

        $this->notifyClientUsers(
            (int) $changeRequest->project?->client_id,
            $this->payload(
                title: $title,
                message: 'أرسلت الإدارة رسالة جديدة بخصوص طلب التعديل '.$changeRequest->cr_number.' على المشروع '.$changeRequest->project?->name.'.',
                type: 'change-request-message',
                level: 'info',
                icon: 'messages-square',
                actionUrl: route('change-requests.show', $changeRequest),
                entityId: $changeRequest->id,
                actor: $actor,
            ),
            $actor,
        );
    }

    public function notifyInternalChangeRequestMessagePosted(
        ChangeRequest $changeRequest,
        ChangeRequestMessage $message,
        ?User $actor = null,
    ): void {
        $changeRequest->loadMissing(['project.client']);

        $title = 'رد جديد من العميل على طلب التعديل';
        $messageText = 'أرسل العميل '.($actor?->name ?: 'العميل').' ردًا جديدًا على طلب التعديل '.$changeRequest->cr_number.' في المشروع '.$changeRequest->project?->name.'.';

        if ($message->attachments->isNotEmpty()) {
            $messageText .= ' يتضمن الرد مرفقات مضافة من العميل.';
        }

        $this->notifyInternalUsers(
            $this->payload(
                title: $title,
                message: $messageText,
                type: 'change-request-message',
                level: 'warning',
                icon: 'messages-square',
                actionUrl: route('change-requests.show', $changeRequest),
                entityId: $changeRequest->id,
                actor: $actor,
            ),
            $actor,
        );
    }

    public function notifyInternalStudyFileViewed(ProjectStudyFile $studyFile, User $actor): void
    {
        $studyFile->loadMissing(['project.client']);

        $this->notifyInternalUsers(
            $this->payload(
                title: 'تمت معاينة ملف دراسة المشروع',
                message: 'قام العميل '.$actor->name.' بمعاينة الملف "'.$studyFile->title.'" في المشروع '.$studyFile->project?->name.'.',
                type: 'client-activity',
                level: 'info',
                icon: 'eye',
                actionUrl: route('projects.show', $studyFile->project),
                entityId: $studyFile->id,
                actor: $actor,
            ),
            $actor,
        );
    }

    private function notifyClientUsers(int $clientId, array $payload, ?User $actor = null): void
    {
        if ($clientId <= 0) {
            return;
        }

        $recipients = User::query()
            ->where('role', 'client')
            ->where('client_id', $clientId)
            ->when($actor?->id, fn ($query) => $query->whereKeyNot($actor->id))
            ->get();

        $this->dispatch($recipients, $payload);
    }

    private function notifyInternalUsers(array $payload, ?User $actor = null): void
    {
        $recipients = User::query()
            ->whereIn('role', ['admin', 'staff'])
            ->when($actor?->id, fn ($query) => $query->whereKeyNot($actor->id))
            ->get();

        $this->dispatch($recipients, $payload);
    }

    private function dispatch(Collection $recipients, array $payload): void
    {
        if ($recipients->isEmpty() || ! Schema::hasTable('notifications')) {
            return;
        }

        foreach ($recipients as $recipient) {
            $recipient->notify(new PortalNotification($payload));
        }
    }

    private function payload(
        string $title,
        string $message,
        string $type,
        string $level,
        string $icon,
        ?string $actionUrl,
        int|string|null $entityId,
        ?User $actor = null,
    ): array {
        return [
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'level' => $level,
            'icon' => $icon,
            'action_url' => $actionUrl,
            'entity_id' => $entityId,
            'sender_name' => $actor?->name,
            'sender_role' => $actor?->role,
        ];
    }

    private function format(DatabaseNotification $notification): array
    {
        $data = $notification->data;

        return [
            'id' => $notification->id,
            'title' => $data['title'] ?? 'إشعار جديد',
            'message' => $data['message'] ?? '',
            'type' => $data['type'] ?? 'general',
            'level' => $data['level'] ?? 'info',
            'icon' => $data['icon'] ?? 'bell',
            'action_url' => $data['action_url'] ?? null,
            'entity_id' => $data['entity_id'] ?? null,
            'sender_name' => $data['sender_name'] ?? null,
            'sender_role' => $data['sender_role'] ?? null,
            'created_at' => $notification->created_at?->toIso8601String(),
            'read_at' => $notification->read_at?->toIso8601String(),
            'is_unread' => $notification->read_at === null,
        ];
    }

    private function soundUrl(): string
    {
        return asset('audio/universfield-new-notification.mp3');
    }

    private function changeRequestStatusLabel(string $status): string
    {
        return match ($status) {
            'draft' => 'مسودة',
            'new' => 'جديد',
            'under_review' => 'قيد المراجعة',
            'awaiting_pricing' => 'بانتظار التسعير',
            'priced' => 'تم التسعير',
            'sent' => 'تم الإرسال',
            'approved' => 'معتمد',
            'rejected' => 'مرفوض',
            'in_progress' => 'جارٍ التنفيذ',
            'completed' => 'مكتمل',
            'invoiced' => 'تمت فوترته',
            'closed' => 'مغلق',
            'cancelled' => 'ملغي',
            default => $status,
        };
    }
}
