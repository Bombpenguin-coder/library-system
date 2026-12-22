<?php

namespace Database\Seeders;

use App\Models\BorrowerType;
use Illuminate\Database\Seeder;

class BorrowerTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'name' => 'Student',
                'max_books' => 3,
                'loan_days' => 5,
                'allow_renewals' => true,
                'max_renewals' => 1,
                'daily_fine_rate' => 0.00,
            ],
            [
                'name' => 'Teacher',
                'max_books' => 5,
                'loan_days' => 7,
                'allow_renewals' => true,
                'max_renewals' => 1,
                'daily_fine_rate' => 0.00,
            ],
        ];

        foreach ($types as $type) {
            BorrowerType::withTrashed()->updateOrCreate(
                ['name' => $type['name']],
                array_merge($type, ['deleted_at' => null])
            );
        }
    }
}