<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectAttachmentRequest;
use App\Http\Requests\UpdateProjectAttachmentRequest;
use App\Models\Project;
use App\Models\ProjectAttachment;
use App\Support\ErpOptions;
use App\Support\PublicAssetStorage;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProjectAttachmentController extends Controller
{
    public function create(Project $project): Response
    {
        $this->ensureInternalUser();

        return Inertia::render('Projects/Attachments/Create', [
            'project' => [
                'id' => $project->id,
                'name' => $project->name,
            ],
            'attachmentCategories' => ErpOptions::select('attachment_categories'),
        ]);
    }

    public function store(StoreProjectAttachmentRequest $request, Project $project): RedirectResponse
    {
        $this->ensureInternalUser();

        $file = $request->file('file');
        $path = PublicAssetStorage::store($file, "projects/attachments/{$project->id}");

        $project->attachments()->create([
            'title' => (string) $request->string('title'),
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_type' => $file->getMimeType() ?: $file->getClientMimeType(),
            'file_size' => $file->getSize(),
            'category' => (string) $request->string('category'),
            'notes' => (string) $request->string('notes'),
            'uploaded_by' => auth()->id(),
        ]);

        return to_route('projects.show', $project)->with('success', 'تم رفع المرفق بنجاح.');
    }

    public function edit(ProjectAttachment $projectAttachment): Response
    {
        $this->ensureInternalUser();
        $projectAttachment->load('project');

        return Inertia::render('Projects/Attachments/Edit', [
            'project' => [
                'id' => $projectAttachment->project->id,
                'name' => $projectAttachment->project->name,
            ],
            'attachment' => [
                'id' => $projectAttachment->id,
                'title' => $projectAttachment->title,
                'file_name' => $projectAttachment->file_name,
                'file_type' => $projectAttachment->file_type,
                'file_size' => $projectAttachment->file_size,
                'category' => $projectAttachment->category,
                'notes' => $projectAttachment->notes,
                'url' => $projectAttachment->fileUrl(),
                'is_image' => $projectAttachment->isImage(),
            ],
            'attachmentCategories' => ErpOptions::select('attachment_categories'),
        ]);
    }

    public function update(UpdateProjectAttachmentRequest $request, ProjectAttachment $projectAttachment): RedirectResponse
    {
        $this->ensureInternalUser();

        $payload = [
            'title' => (string) $request->string('title'),
            'category' => (string) $request->string('category'),
            'notes' => (string) $request->string('notes'),
        ];

        if ($request->hasFile('file')) {
            PublicAssetStorage::delete($projectAttachment->file_path);

            $file = $request->file('file');
            $path = PublicAssetStorage::store($file, "projects/attachments/{$projectAttachment->project_id}");

            $payload = [
                ...$payload,
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'file_type' => $file->getMimeType() ?: $file->getClientMimeType(),
                'file_size' => $file->getSize(),
                'uploaded_by' => auth()->id(),
            ];
        }

        $projectAttachment->update($payload);

        return to_route('projects.show', $projectAttachment->project_id)->with('success', 'تم تحديث المرفق بنجاح.');
    }

    public function destroy(ProjectAttachment $projectAttachment): RedirectResponse
    {
        $this->ensureInternalUser();

        $projectId = $projectAttachment->project_id;

        PublicAssetStorage::delete($projectAttachment->file_path);
        $projectAttachment->delete();

        return to_route('projects.show', $projectId)->with('success', 'تم حذف المرفق بنجاح.');
    }
}
