<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDepartmentRequest;
use App\Http\Requests\UpdateDepartmentRequest;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DepartmentController extends Controller
{
    public function index(Request $request): Response
    {
        $this->ensureInternalUser();

        $search = trim((string) $request->string('search'));
        $status = trim((string) $request->string('status'));

        $departments = Department::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($departmentQuery) use ($search) {
                    $departmentQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%")
                        ->orWhere('manager_name', 'like', "%{$search}%");
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Department $department) => [
                'id' => $department->id,
                'name' => $department->name,
                'code' => $department->code,
                'manager_name' => $department->manager_name,
                'notes' => $department->notes,
                'is_active' => $department->is_active,
                'created_at' => $department->created_at?->format('M d, Y'),
            ]);

        return Inertia::render('Departments/Index', [
            'departments' => $departments,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'stats' => [
                'total' => Department::query()->count(),
                'active' => Department::query()->where('is_active', true)->count(),
                'inactive' => Department::query()->where('is_active', false)->count(),
            ],
        ]);
    }

    public function create(): Response
    {
        $this->ensureInternalUser();

        return Inertia::render('Departments/Create');
    }

    public function store(StoreDepartmentRequest $request): RedirectResponse
    {
        $this->ensureInternalUser();

        Department::query()->create($request->validated());

        return to_route('departments.index')
            ->with('success', 'Department created successfully.');
    }

    public function edit(Department $department): Response
    {
        $this->ensureInternalUser();

        return Inertia::render('Departments/Edit', [
            'department' => [
                'id' => $department->id,
                'name' => $department->name,
                'code' => $department->code,
                'manager_name' => $department->manager_name,
                'notes' => $department->notes,
                'is_active' => $department->is_active,
            ],
        ]);
    }

    public function update(UpdateDepartmentRequest $request, Department $department): RedirectResponse
    {
        $this->ensureInternalUser();

        $department->update($request->validated());

        return to_route('departments.index')
            ->with('success', 'Department updated successfully.');
    }

    public function destroy(Department $department): RedirectResponse
    {
        $this->ensureInternalUser();

        $department->delete();

        return to_route('departments.index')
            ->with('success', 'Department deleted successfully.');
    }
}
