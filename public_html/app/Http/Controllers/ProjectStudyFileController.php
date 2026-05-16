<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectStudyFileRequest;
use App\Http\Requests\UpdateProjectStudyFileRequest;
use App\Models\Project;
use App\Models\ProjectStudyFile;
use App\Services\ProjectStudyFileService;
use App\Support\ErpOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class ProjectStudyFileController extends Controller
{
    public function __construct(
        private readonly ProjectStudyFileService $studyFileService,
    ) {
    }

    public function create(Project $project): Response
    {
        $this->ensureAdminUser();

        return Inertia::render('Projects/StudyFiles/Create', [
            'project' => [
                'id' => $project->id,
                'name' => $project->name,
            ],
            'visibilityTypes' => ErpOptions::select('project_study_file_visibility_types'),
        ]);
    }

    public function store(StoreProjectStudyFileRequest $request, Project $project): RedirectResponse
    {
        $this->ensureAdminUser();

        $studyFile = DB::transaction(function () use ($request, $project): ProjectStudyFile {
            $validated = $request->validated();
            $fileData = $this->studyFileService->storeFile($request->file('file'), $project->id);

            $studyFile = $project->studyFiles()->create([
                'uploaded_by' => $this->currentUser()?->id,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                ...$fileData,
                'visibility_type' => $validated['visibility_type'],
                'is_client_viewable' => $validated['visibility_type'] === 'client_portal'
                    ? (bool) ($validated['is_client_viewable'] ?? false)
                    : false,
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
            ]);

            $this->studyFileService->log($studyFile, 'uploaded', $this->currentUser(), $request, [
                'is_client_viewable' => $studyFile->is_client_viewable,
            ]);

            return $studyFile;
        });

        $this->portalNotifications()->notifyClientStudyFileShared(
            $studyFile->fresh(['project.client']),
            $this->currentUser(),
        );

        return to_route('projects.show', $project)->with('success', 'تم رفع ملف دراسة المشروع بنجاح.');
    }

    public function edit(ProjectStudyFile $projectStudyFile): Response
    {
        $this->ensureAdminUser();
        $projectStudyFile->load(['project', 'uploader']);

        return Inertia::render('Projects/StudyFiles/Edit', [
            'project' => [
                'id' => $projectStudyFile->project?->id,
                'name' => $projectStudyFile->project?->name,
            ],
            'studyFile' => [
                'id' => $projectStudyFile->id,
                'title' => $projectStudyFile->title,
                'description' => $projectStudyFile->description,
                'original_file_name' => $projectStudyFile->original_file_name,
                'mime_type' => $projectStudyFile->mime_type,
                'file_size' => $projectStudyFile->file_size,
                'visibility_type' => $projectStudyFile->visibility_type,
                'is_client_viewable' => $projectStudyFile->is_client_viewable,
                'sort_order' => $projectStudyFile->sort_order,
                'preview_type' => $projectStudyFile->previewType(),
                'viewer_url' => $this->studyFileService->temporaryViewerUrl($projectStudyFile),
            ],
            'visibilityTypes' => ErpOptions::select('project_study_file_visibility_types'),
        ]);
    }


    public function update(UpdateProjectStudyFileRequest $request, ProjectStudyFile $projectStudyFile): RedirectResponse
    {
        $this->ensureAdminUser();

        DB::transaction(function () use ($request, $projectStudyFile): void {
            $validated = $request->validated();
            $originalVisibility = $projectStudyFile->visibility_type;
            $originalClientViewable = $projectStudyFile->is_client_viewable;
            $oldPath = $projectStudyFile->stored_file_path;

            $payload = [
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'visibility_type' => $validated['visibility_type'],
                'is_client_viewable' => $validated['visibility_type'] === 'client_portal'
                    ? (bool) ($validated['is_client_viewable'] ?? false)
                    : false,
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
            ];

            if ($request->hasFile('file')) {
                $fileData = $this->studyFileService->storeFile($request->file('file'), $projectStudyFile->project_id);
                $payload = [...$payload, ...$fileData];
            }

            $projectStudyFile->update($payload);

            if ($request->hasFile('file')) {
                $this->studyFileService->deleteFile($oldPath);
            }

            $this->studyFileService->log($projectStudyFile->fresh(), 'updated', $this->currentUser(), $request, [
                'replaced_file' => $request->hasFile('file'),
            ]);

            if ($originalVisibility !== $projectStudyFile->visibility_type || $originalClientViewable !== $projectStudyFile->is_client_viewable) {
                $this->studyFileService->log($projectStudyFile->fresh(), 'visibility_changed', $this->currentUser(), $request, [
                    'from' => [
                        'visibility_type' => $originalVisibility,
                        'is_client_viewable' => $originalClientViewable,
                    ],
                    'to' => [
                        'visibility_type' => $projectStudyFile->visibility_type,
                        'is_client_viewable' => $projectStudyFile->is_client_viewable,
                    ],
                ]);
            }
        });

        $this->portalNotifications()->notifyClientStudyFileShared(
            $projectStudyFile->fresh(['project.client']),
            $this->currentUser(),
            true,
        );

        return to_route('projects.show', $projectStudyFile->project_id)->with('success', 'تم تحديث ملف الدراسة بنجاح.');
    }

    public function destroy(ProjectStudyFile $projectStudyFile, Request $request): RedirectResponse
    {
        $this->ensureAdminUser();
        $projectId = $projectStudyFile->project_id;
        $storedPath = $projectStudyFile->stored_file_path;

        DB::transaction(function () use ($projectStudyFile, $request): void {
            $this->studyFileService->log($projectStudyFile, 'deleted', $this->currentUser(), $request);
            $projectStudyFile->delete();
        });

        $this->studyFileService->deleteFile($storedPath);

        return to_route('projects.show', $projectId)->with('success', 'تم حذف ملف الدراسة بنجاح.');
    }

    public function viewer(Request $request, ProjectStudyFile $projectStudyFile): Response
    {
        $projectStudyFile->loadMissing('project.client');
        abort_unless($this->studyFileService->canView($this->currentUser(), $projectStudyFile), SymfonyResponse::HTTP_FORBIDDEN);

        $this->studyFileService->log($projectStudyFile, 'viewed', $this->currentUser(), $request);

        if ($this->isClientPortalUser() && $this->currentUser()) {
            $this->portalNotifications()->notifyInternalStudyFileViewed($projectStudyFile, $this->currentUser());
        }

        return Inertia::render('Projects/StudyFiles/Viewer', [
            'studyFile' => $this->studyFileService->viewerPayload(
                $projectStudyFile,
                $this->currentUser(),
                $request,
            ),
        ]);
    }

    public function stream(Request $request, ProjectStudyFile $projectStudyFile): SymfonyResponse
    {
        $projectStudyFile->loadMissing('project.client');
        abort_unless($request->hasValidSignature(), SymfonyResponse::HTTP_FORBIDDEN);
        abort_unless($this->studyFileService->canView($this->currentUser(), $projectStudyFile), SymfonyResponse::HTTP_FORBIDDEN);
        abort_unless($projectStudyFile->supportsPreview(), SymfonyResponse::HTTP_UNSUPPORTED_MEDIA_TYPE);

        return $this->studyFileService->streamInline($projectStudyFile);
    }
}
