<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreChangeRequestMessageRequest;
use App\Models\ChangeRequest;
use App\Models\ChangeRequestMessage;
use App\Support\PublicAssetStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ChangeRequestMessageController extends Controller
{
    public function store(StoreChangeRequestMessageRequest $request, ChangeRequest $changeRequest): RedirectResponse
    {
        $changeRequest->loadMissing('project.client');

        if ($this->isClientPortalUser()) {
            $this->ensureClientAccess($changeRequest->project?->client_id);
        } else {
            $this->ensureInternalUser();
        }

        $message = DB::transaction(function () use ($request, $changeRequest): ChangeRequestMessage {
            $message = $changeRequest->messages()->create([
                'sender_user_id' => $this->currentUser()?->id,
                'sender_role' => $this->currentUser()?->role ?? 'staff',
                'message_type' => $request->string('message_type')->toString(),
                'body' => $request->string('body')->trim()->toString(),
            ]);

            $this->storeAttachments($message, $request->file('attachments', []));

            return $message;
        });

        if ($this->currentUser()?->isClient()) {
            $this->portalNotifications()->notifyInternalChangeRequestMessagePosted($changeRequest, $message, $this->currentUser());
        } else {
            $this->portalNotifications()->notifyClientChangeRequestMessagePosted($changeRequest, $message, $this->currentUser());
        }

        return to_route('change-requests.show', $changeRequest)->with('success', 'تم إرسال الرسالة بنجاح.');
    }

    private function storeAttachments(ChangeRequestMessage $message, array $files): void
    {
        collect($files)
            ->filter(fn ($file) => $file instanceof UploadedFile)
            ->each(function (UploadedFile $file) use ($message): void {
                $path = PublicAssetStorage::store($file, 'change-requests/messages');
                $originalName = $file->getClientOriginalName();

                $message->attachments()->create([
                    'title' => pathinfo($originalName, PATHINFO_FILENAME),
                    'file_name' => $originalName,
                    'file_path' => $path,
                    'file_type' => $file->getClientMimeType() ?: 'application/octet-stream',
                    'file_size' => $file->getSize() ?: 0,
                    'uploaded_by' => $this->currentUser()?->id,
                ]);
            });
    }
}
