<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPassword = Hash::make('SmartEdge@2026!');

        $users = [
            [
                'name' => 'System Administrator',
                'email' => 'admin@smartedgetech-academy.net',
                'role' => 'super_admin',
                'dept_slug' => null,
            ],
            [
                'name' => 'Academy Director',
                'email' => 'director@smartedgetech-academy.net',
                'role' => 'academy_director',
                'dept_slug' => null,
            ],
            [
                'name' => 'Admissions Lead',
                'email' => 'admissions@smartedgetech-academy.net',
                'role' => 'admissions_leadership',
                'dept_slug' => 'admissions-enrollment',
            ],
            [
                'name' => 'Finance Director',
                'email' => 'finance@smartedgetech-academy.net',
                'role' => 'finance',
                'dept_slug' => 'finance-student-accounts',
            ],
            [
                'name' => 'Academic Lead',
                'email' => 'academic@smartedgetech-academy.net',
                'role' => 'department_lead',
                'dept_slug' => 'academic-advising',
            ],
            [
                'name' => 'Lead Instructor',
                'email' => 'instructor@smartedgetech-academy.net',
                'role' => 'instructor',
                'dept_slug' => null,
            ],
            [
                'name' => 'Sample Student',
                'email' => 'student@smartedgetech-academy.net',
                'role' => 'student',
                'dept_slug' => null,
            ],
        ];

        foreach ($users as $data) {
            $user = User::query()->updateOrCreate(
                ['email' => $data['email']],
                [
                    'full_name' => $data['name'],
                    'password_hash' => $defaultPassword,
                    'status' => 'active',
                    'force_password_change' => false,
                ]
            );

            $role = Role::query()->where('slug', $data['role'])->first();
            $deptId = null;
            if ($data['dept_slug']) {
                $dept = Department::query()->where('slug', $data['dept_slug'])->first();
                $deptId = $dept?->id;
            }

            if ($role) {
                $user->roles()->sync([
                    $role->id => [
                        'department_id' => $deptId,
                        'is_primary' => true,
                    ]
                ]);
            }
        }
    }
}
