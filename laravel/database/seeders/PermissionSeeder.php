<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            [
                'slug' => 'admissions.view',
                'name' => 'View Admissions & Applications',
                'module' => 'admissions',
                'description' => 'View student applications, intake metrics, and admission status records.',
            ],
            [
                'slug' => 'admissions.admit',
                'name' => 'Admit & Enroll Applicants',
                'module' => 'admissions',
                'description' => 'Approve applications, assign student IDs, and trigger SIP provisioning.',
            ],
            [
                'slug' => 'admissions.export',
                'name' => 'Export Applicant Data',
                'module' => 'admissions',
                'description' => 'Export intake applications and demographic records to CSV.',
            ],
            [
                'slug' => 'cases.view',
                'name' => 'View Department Workflow Cases',
                'module' => 'workflow',
                'description' => 'View institutional workflow cases across assigned departments.',
            ],
            [
                'slug' => 'cases.decide',
                'name' => 'Decide Workflow Cases',
                'module' => 'workflow',
                'description' => 'Approve, deny, or escalate departmental workflow cases.',
            ],
            [
                'slug' => 'cases.advance',
                'name' => 'Advance Workflow Stage',
                'module' => 'workflow',
                'description' => 'Move workflow cases between review stages.',
            ],
            [
                'slug' => 'finance.view',
                'name' => 'View Financial Ledgers',
                'module' => 'finance',
                'description' => 'View student tuition balances, invoices, and transaction logs.',
            ],
            [
                'slug' => 'finance.manage',
                'name' => 'Manage Finance & Collections',
                'module' => 'finance',
                'description' => 'Clear payments, issue fee adjustments, and reconcile MoMo receipts.',
            ],
            [
                'slug' => 'instructor.view',
                'name' => 'View Academic Teaching Data',
                'module' => 'academic',
                'description' => 'Access assigned course syllabi, learner rosters, and timetable.',
            ],
            [
                'slug' => 'instructor.grade',
                'name' => 'Submit Grades & Attendance',
                'module' => 'academic',
                'description' => 'Record attendance marks and evaluate student assessments.',
            ],
            [
                'slug' => 'timetable.view',
                'name' => 'View Academic Timetables',
                'module' => 'academic',
                'description' => 'View institutional course schedules, room allocations, and weekly timetables.',
            ],
            [
                'slug' => 'timetable.manage',
                'name' => 'Manage Academic Scheduling & Timetables',
                'module' => 'academic',
                'description' => 'Create and manage academic years, terms, classrooms, course sections, and timetable slots.',
            ],
            [
                'slug' => 'staff.view',
                'name' => 'View Staff Directory',
                'module' => 'staff',
                'description' => 'View institutional staff profiles and department assignments.',
            ],
            [
                'slug' => 'staff.manage',
                'name' => 'Manage Staff & Roles',
                'module' => 'staff',
                'description' => 'Assign staff to departments and manage operational roles.',
            ],
            [
                'slug' => 'audit.view',
                'name' => 'View Institutional Audit Trail',
                'module' => 'audit',
                'description' => 'Inspect immutable security and workflow audit event logs.',
            ],
            [
                'slug' => 'system.manage',
                'name' => 'Manage System Configuration',
                'module' => 'system',
                'description' => 'Full administrative configuration and institutional controls.',
            ],
            [
                'slug' => 'communications.view',
                'name' => 'View Communications & Broadcasts',
                'module' => 'communications',
                'description' => 'View institutional broadcast announcements, audience reach metrics, and SMS gateway logs.',
            ],
            [
                'slug' => 'communications.manage',
                'name' => 'Manage Communications & Dispatch Broadcasts',
                'module' => 'communications',
                'description' => 'Dispatch sitewide and cohort-targeted broadcast announcements and trigger SMS alerts.',
            ],
        ];

        $permissionModels = [];
        foreach ($permissions as $permData) {
            $permissionModels[$permData['slug']] = Permission::updateOrCreate(
                ['slug' => $permData['slug']],
                $permData
            );
        }

        $rolePermissions = [
            'super_admin' => array_keys($permissionModels),
            'academy_director' => [
                'admissions.view',
                'admissions.admit',
                'admissions.export',
                'cases.view',
                'cases.decide',
                'cases.advance',
                'finance.view',
                'finance.manage',
                'instructor.view',
                'timetable.view',
                'timetable.manage',
                'communications.view',
                'communications.manage',
                'staff.view',
                'staff.manage',
                'audit.view',
            ],
            'admissions_leadership' => [
                'admissions.view',
                'admissions.admit',
                'admissions.export',
                'cases.view',
                'cases.decide',
                'cases.advance',
                'finance.view',
                'timetable.view',
                'communications.view',
                'communications.manage',
                'staff.view',
            ],
            'department_lead' => [
                'cases.view',
                'cases.decide',
                'cases.advance',
                'timetable.view',
                'timetable.manage',
                'staff.view',
            ],
            'finance' => [
                'finance.view',
                'finance.manage',
                'cases.view',
            ],
            'department_officer' => [
                'cases.view',
                'cases.advance',
                'timetable.view',
            ],
            'instructor' => [
                'instructor.view',
                'instructor.grade',
                'timetable.view',
            ],
            'student' => [],
        ];

        foreach ($rolePermissions as $roleSlug => $slugs) {
            $role = Role::where('slug', $roleSlug)->first();
            if (! $role) {
                continue;
            }

            $permissionIds = collect($slugs)
                ->map(fn (string $slug) => $permissionModels[$slug]->id ?? null)
                ->filter()
                ->all();

            $role->permissions()->sync($permissionIds);
        }
    }
}
