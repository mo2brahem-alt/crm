<?php

namespace App\Http\Controllers;

use App\Models\ChangeRequestAttachment;
use App\Support\PublicAssetStorage;
use Illuminate\Http\RedirectResponse;

class ChangeRequestAttachmentController extends Controller
{
    public function destroy(ChangeRequestAttachment $changeRequestAttachment): RedirectResponse
    {
        $this->ensureInternalUser();

        $changeRequest = $changeRequestAttachment->changeRequest;

        PublicAssetStorage::delete($changeRequestAttachment->file_path);
        $changeRequestAttachment->delete();

        return to_route('change-requests.show', $changeRequest)->with('success', 'تم حذف مرفق طلب التغيير بنجاح.');
    }
}
