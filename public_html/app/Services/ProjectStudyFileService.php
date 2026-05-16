<?php

namespace App\Services;

use App\Models\ProjectStudyFile;
use App\Models\ProjectStudyFileActivity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProjectStudyFileService
{
    public function canManage(?User $user): bool
    {
        return (bool) $user?->isAdmin();
    }

    public function canView(?User $user, ProjectStudyFile $studyFile): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isInternal()) {
            return true;
        }

        return $user->isClient()
            && $user->client_id !== null
            && (int) $user->client_id === (int) $studyFile->project?->client_id
            && $studyFile->is_client_viewable;
    }

    public function storeFile(UploadedFile $file, int $projectId): array
    {
        $directory = 'project-study-files/'.$projectId;
        $path = $file->store($directory, 'local');

        return [
            'original_file_name' => $file->getClientOriginalName(),
            'stored_file_path' => $path,
            'mime_type' => $file->getClientMimeType() ?: $file->getMimeType() ?: 'application/octet-stream',
            'file_size' => $file->getSize() ?: 0,
        ];
    }

    public function deleteFile(?string $path): void
    {
        if (! $path) {
            return;
        }

        Storage::disk('local')->delete($path);
    }

    public function temporaryViewerUrl(ProjectStudyFile $studyFile, int $minutes = 10): string
    {
        return URL::temporarySignedRoute(
            'project-study-files.viewer',
            now()->addMinutes($minutes),
            ['projectStudyFile' => $studyFile->id],
        );
    }

    public function temporaryStreamUrl(ProjectStudyFile $studyFile, int $minutes = 15): string
    {
        return URL::temporarySignedRoute(
            'project-study-files.stream',
            now()->addMinutes($minutes),
            ['projectStudyFile' => $studyFile->id],
        );
    }

    public function viewerPayload(ProjectStudyFile $studyFile, User $user, Request $request): array
    {
        $previewType = $studyFile->previewType();
        $watermarkLines = [
            $studyFile->project?->client?->name ?: 'عميل البوابة',
            $user->email ?: 'client-portal',
            $studyFile->project?->name ?: 'Project',
            now()->format('Y-m-d H:i:s'),
            'U'.$user->id.' / F'.$studyFile->id.' / '.Str::upper(Str::random(6)),
        ];

        return [
            'id' => $studyFile->id,
            'title' => $studyFile->title,
            'description' => $studyFile->description,
            'original_file_name' => $studyFile->original_file_name,
            'mime_type' => $studyFile->mime_type,
            'preview_type' => $previewType,
            'supports_preview' => $studyFile->supportsPreview(),
            'project' => [
                'id' => $studyFile->project?->id,
                'name' => $studyFile->project?->name,
            ],
            'viewer_url' => $request->fullUrl(),
            'stream_url' => $studyFile->supportsPreview() ? $this->temporaryStreamUrl($studyFile) : null,
            'watermark_lines' => $watermarkLines,
            'security_notice' => 'المعاينة محمية بقدر عملي عبر مسارات موقعة قصيرة العمر وعلامة مائية ومنع التنزيل والطباعة من الواجهة، لكن لا يمكن منع لقطات الشاشة 100% على الويب.',
        ];
    }

    public function streamInline(ProjectStudyFile $studyFile): BinaryFileResponse
    {
        $path = Storage::disk('local')->path($studyFile->stored_file_path);

        return response()->file($path, [
            'Content-Type' => $studyFile->mime_type,
            'Content-Disposition' => 'inline; filename="'.rawurlencode($studyFile->original_file_name).'"',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function log(ProjectStudyFile $studyFile, string $action, ?User $user, ?Request $request = null, array $properties = []): ProjectStudyFileActivity
    {
        return ProjectStudyFileActivity::query()->create([
            'project_study_file_id' => $studyFile->id,
            'project_id' => $studyFile->project_id,
            'user_id' => $user?->id,
            'action' => $action,
            'file_title' => $studyFile->title,
            'visibility_type' => $studyFile->visibility_type,
            'properties' => $properties ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }
}
