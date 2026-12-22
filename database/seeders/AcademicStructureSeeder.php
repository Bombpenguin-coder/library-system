<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\GradeLevel;
use Illuminate\Database\Seeder;

class AcademicStructureSeeder extends Seeder
{
    public function run(): void
    {
        $structure = [
            [
                'name' => 'Pre-School',
                'code' => 'PRESCHOOL',
                'grades' => ['Nursery', 'Kinder 1', 'Kinder 2'],
            ],
            [
                'name' => 'Elementary',
                'code' => 'ELEM',
                'grades' => ['Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'],
            ],
            [
                'name' => 'Junior High School',
                'code' => 'JHS',
                'grades' => ['Grade 7', 'Grade 8', 'Grade 9', 'Grade 10'],
            ],
            [
                'name' => 'Senior High School',
                'code' => 'SHS',
                'grades' => ['Grade 11', 'Grade 12'],
            ],
            [
                'name' => 'Faculty & Staff',
                'code' => 'FACULTY',
                'grades' => [],
            ],
        ];

        $sortOrder = 1;

        foreach ($structure as $deptData) {
            $department = Department::withTrashed()->updateOrCreate(
                ['code' => $deptData['code']],
                [
                    'name' => $deptData['name'],
                    'deleted_at' => null,
                ]
            );

            foreach ($deptData['grades'] as $gradeName) {
                GradeLevel::withTrashed()->updateOrCreate(
                    [
                        'department_id' => $department->id,
                        'name' => $gradeName,
                    ],
                    [
                        'sort_order' => $sortOrder++,
                        'deleted_at' => null,
                    ]
                );
            }
        }
    }
}