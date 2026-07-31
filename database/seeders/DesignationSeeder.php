<?php

namespace Database\Seeders;

use App\Models\Designation;
use Illuminate\Database\Seeder;

class DesignationSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Software Engineer', 'Senior Software Engineer', 'HR Manager', 'Sales Executive', 'Marketing Lead', 'Accountant', 'Operations Manager', 'Team Lead'] as $title) {
            Designation::firstOrCreate(['title' => $title]);
        }
    }
}
