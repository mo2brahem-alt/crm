<?php

namespace App\Http\Controllers;

use App\Models\ChangeRequestMessageAttachment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ChangeRequestMessageAttachmentController extends Controller
{
    public function show(ChangeRequestMessageAttachment $changeRequestMessageAttachment): BinaryFileResponse
    {
        $changeRequestMessageAttachment->loadMissing('message.changeRequest.project.client');

        $changeRequest = $changeRequestMessageAttachment->message?->changeRequest;
        abort_unless($changeRequest, 404);

        if ($this->isClientPortalUser()) {
            $this->ensureClientAccess($changeRequest->project?->client_id);
        } else {
            $this->ensureInternalUser();
        }

        abort_unless(Storage::disk('public')->exists($changeRequestMessageAttachment->file_path), 404);

        $path = Storage::disk('public')->path($changeRequestMessageAttachment->file_path);
        $fileName = $changeRequestMessageAttachment->file_name;
        $mimeType = $changeRequestMessageAttachment->file_type ?: 'application/octet-stream';

        return response()->file($path, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="'.addslashes($fileName).'"',
        ]);
    }
}
