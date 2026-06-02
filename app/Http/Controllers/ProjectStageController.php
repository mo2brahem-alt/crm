<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectStageRequest;
use App\Http\Requests\UpdateProjectStageRequest;
use App\Models\Project;
use App\Models\ProjectStage;
use App\Support\ErpOptions;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProjectStageController extends Controller
{
    public function create(Project $project): Response
    {
        $this->ensureInternalUser();

        return Inertia::render('Projects/Stages/Create', [
            'project' => [
                'id' => $project->id,
                'name' => $project->name,
            ],
            'defaults' => [
                'status' => 'not_started',
                'progress_percentage' => 0,
                'sort_order' => ((int) $project->stages()->max('sort_order')) + 1,
            ],
            'stageStatuses' => ErpOptions::select('stage_statuses'),
        ]);
    }

    public function store(StoreProjectStageRequest $request, Project $project): RedirectResponse
    {
        $this->ensureInternalUser();

        $project->stages()->create($request->validated());

        return to_route('projects.show', $project)->with('success', 'تمت إضافة المرحلة بنجاح.');
    }

    public function edit(ProjectStage $projectStage): Response
    {
        $this->ensureInternalUser();
        $projectStage->load('project');

        return Inertia::render('Projects/Stages/Edit', [
            'project' => [
                'id' => $projectStage->project->id,
                'name' => $projectStage->project->name,
            ],
            'stage' => [
                'id' => $projectStage->id,
                'name' => $projectStage->name,
                'description' => $projectStage->description,
                'start_date' => $projectStage->start_date?->toDateString(),
                'expected_end_date' => $projectStage->expected_end_date?->toDateString(),
                'actual_completion_date' => $projectStage->actual_completion_date?->toDateString(),
                'status' => $projectStage->status,
                'progress_percentage' => $projectStage->progress_percentage,
                'sort_order' => $projectStage->sort_order,
                'notes' => $projectStage->notes,
            ],
            'stageStatuses' => ErpOptions::select('stage_statuses'),
        ]);
    }

    public function update(UpdateProjectStageRequest $request, ProjectStage $projectStage): RedirectResponse
    {
        $this->ensureInternalUser();

        $projectStage->update($request->validated());

        return to_route('projects.show', $projectStage->project_id)->with('success', 'تم تحديث المرحلة بنجاح.');
    }

    public function destroy(ProjectStage $projectStage): RedirectResponse
    {
        $this->ensureInternalUser();

        $projectId = $projectStage->project_id;
        $projectStage->delete();

        return to_route('projects.show', $projectId)->with('success', 'تم حذف المرحلة بنجاح.');
    }
}
