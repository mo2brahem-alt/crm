<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        collect([
            [
                'name' => 'Human Resources',
                'code' => 'HR',
                'manager_name' => 'Mona Adel',
                'notes' => 'Handles hiring, onboarding, and employee experience.',
                'is_active' => true,
            ],
            [
                'name' => 'Finance',
                'code' => 'FIN',
                'manager_name' => 'Omar Khaled',
                'notes' => 'Owns budgeting, treasury, and monthly closing.',
                'is_active' => true,
            ],
            [
                'name' => 'Operations',
                'code' => 'OPS',
                'manager_name' => 'Sara Nabil',
                'notes' => 'Coordinates service delivery and internal workflows.',
                'is_active' => true,
            ],
            [
                'name' => 'Research Lab',
                'code' => 'RND',
                'manager_name' => 'Youssef Emad',
                'notes' => 'Pilots future modules before full rollout.',
                'is_active' => false,
            ],
        ])->each(function (array $department): void {
            Department::query()->updateOrCreate(
                ['code' => $department['code']],
                $department,
            );
        });
    }
}
