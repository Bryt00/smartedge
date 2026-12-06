<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Cohort;
use App\Models\Program;
use App\Models\StudentProfile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CohortSeeder extends Seeder
{
    public function run(): void
    {
        $programs = Program::all()->keyBy('name');

        $cohortsData = [
            [
                'program' => 'Software Engineering',
                'name' => '2026 Cohort B — Day Intensive',
                'code' => 'SE-2026-B-DAY',
                'delivery_mode' => 'In-person',
                'study_schedule' => 'Day',
                'start_date' => now()->addDays(20)->toDateString(),
                'end_date' => now()->addDays(110)->toDateString(),
                'application_open_date' => now()->subDays(30)->toDateString(),
                'application_close_date' => now()->addDays(15)->toDateString(),
                'intake_capacity' => 40,
                'status' => 'open',
                'description' => 'Full-time immersive day laboratory track covering modern Python, full-stack architecture, algorithms, and microservices.',
            ],
            [
                'program' => 'Software Engineering',
                'name' => '2026 Q3 Evening Bootcamp',
                'code' => 'SE-2026-Q3-EVE',
                'delivery_mode' => 'Hybrid',
                'study_schedule' => 'Evening',
                'start_date' => now()->addDays(40)->toDateString(),
                'end_date' => now()->addDays(130)->toDateString(),
                'application_open_date' => now()->subDays(10)->toDateString(),
                'application_close_date' => now()->addDays(35)->toDateString(),
                'intake_capacity' => 30,
                'status' => 'open',
                'description' => 'Tailored for working professionals. Focuses on full-stack web and backend microservices with weekend hands-on coding clinics.',
            ],
            [
                'program' => 'Web Development',
                'name' => '2026 Cohort B — Full Stack Track',
                'code' => 'WD-2026-B-WEB',
                'delivery_mode' => 'In-person',
                'study_schedule' => 'Day',
                'start_date' => now()->addDays(18)->toDateString(),
                'end_date' => now()->addDays(90)->toDateString(),
                'application_open_date' => now()->subDays(25)->toDateString(),
                'application_close_date' => now()->addDays(14)->toDateString(),
                'intake_capacity' => 35,
                'status' => 'open',
                'description' => 'Modern responsive web interfaces, TypeScript, Vue 3, API design, and cloud deployments.',
            ],
            [
                'program' => 'IT Network System Administration',
                'name' => '2026 Cohort B — Enterprise SysAdmin',
                'code' => 'IT-2026-B-SYS',
                'delivery_mode' => 'In-person',
                'study_schedule' => 'Day',
                'start_date' => now()->addDays(22)->toDateString(),
                'end_date' => now()->addDays(105)->toDateString(),
                'application_open_date' => now()->subDays(20)->toDateString(),
                'application_close_date' => now()->addDays(18)->toDateString(),
                'intake_capacity' => 30,
                'status' => 'open',
                'description' => 'Enterprise Linux server management, Cisco routing/switching, active directory, and hybrid cloud virtualization.',
            ],
            [
                'program' => 'Low Voltage Cabling',
                'name' => '2026 Structured Cabling Hands-On Lab',
                'code' => 'LVC-2026-LAB',
                'delivery_mode' => 'In-person',
                'study_schedule' => 'Weekend',
                'start_date' => now()->addDays(10)->toDateString(),
                'end_date' => now()->addDays(52)->toDateString(),
                'application_open_date' => now()->subDays(40)->toDateString(),
                'application_close_date' => now()->addDays(5)->toDateString(),
                'intake_capacity' => 25,
                'status' => 'closing_soon',
                'description' => 'Physical infrastructure laboratory: CAT5e/CAT6 termination, OTDR fiber testing, and patch panel racking.',
            ],
            [
                'program' => 'Database Systems & Data Analytics',
                'name' => '2026 Data & Business Intelligence Sprint',
                'code' => 'DB-2026-DATA',
                'delivery_mode' => 'Hybrid',
                'study_schedule' => 'Evening',
                'start_date' => now()->addDays(25)->toDateString(),
                'end_date' => now()->addDays(95)->toDateString(),
                'application_open_date' => now()->subDays(15)->toDateString(),
                'application_close_date' => now()->addDays(20)->toDateString(),
                'intake_capacity' => 30,
                'status' => 'open',
                'description' => 'Relational database architecture, PostgreSQL, complex SQL reporting, ETL pipelines, and interactive BI dashboards.',
            ],
            [
                'program' => 'Digital Foundations & Career Launch',
                'name' => '2026 Cohort B — Digital Foundations',
                'code' => 'DF-2026-B-FDN',
                'delivery_mode' => 'In-person',
                'study_schedule' => 'Day',
                'start_date' => now()->addDays(15)->toDateString(),
                'end_date' => now()->addDays(70)->toDateString(),
                'application_open_date' => now()->subDays(30)->toDateString(),
                'application_close_date' => now()->addDays(10)->toDateString(),
                'intake_capacity' => 40,
                'status' => 'open',
                'description' => 'Essential computer systems literacy, office productivity suites, cloud collaboration, and career readiness.',
            ],
            [
                'program' => 'Cybersecurity',
                'name' => '2026 Ethical Hacking & Defense Masterclass',
                'code' => 'CYB-2026-HACK',
                'delivery_mode' => 'In-person',
                'study_schedule' => 'Evening',
                'start_date' => now()->addDays(12)->toDateString(),
                'end_date' => now()->addDays(80)->toDateString(),
                'application_open_date' => now()->subDays(45)->toDateString(),
                'application_close_date' => now()->subDays(1)->toDateString(),
                'intake_capacity' => 20,
                'status' => 'waitlisting',
                'description' => 'Advanced penetration testing, network packet inspection, security event auditing, and defense forensics.',
            ],
            [
                'program' => 'Hardware & Maintenance',
                'name' => '2026 Hardware Maintenance & Electronics',
                'code' => 'HW-2026-MAINT',
                'delivery_mode' => 'In-person',
                'study_schedule' => 'Day',
                'start_date' => now()->addDays(30)->toDateString(),
                'end_date' => now()->addDays(100)->toDateString(),
                'application_open_date' => now()->subDays(10)->toDateString(),
                'application_close_date' => now()->addDays(25)->toDateString(),
                'intake_capacity' => 25,
                'status' => 'open',
                'description' => 'Component-level troubleshooting, motherboard diagnostics, power distribution, and equipment servicing.',
            ],
            [
                'program' => 'Artificial Intelligence & Productivity',
                'name' => '2026 AI Prompt Engineering & Automation Lab',
                'code' => 'AI-2026-AUTO',
                'delivery_mode' => 'Hybrid',
                'study_schedule' => 'Weekend',
                'start_date' => now()->addDays(28)->toDateString(),
                'end_date' => now()->addDays(84)->toDateString(),
                'application_open_date' => now()->subDays(20)->toDateString(),
                'application_close_date' => now()->addDays(24)->toDateString(),
                'intake_capacity' => 35,
                'status' => 'open',
                'description' => 'Applied Generative AI workflows, LLM automation, agentic frameworks, and developer productivity tooling.',
            ],
        ];

        foreach ($cohortsData as $data) {
            $program = $programs->get($data['program']);
            Cohort::query()->updateOrCreate(
                ['code' => $data['code']],
                [
                    'uuid' => (string) Str::uuid(),
                    'program_id' => $program?->id,
                    'name' => $data['name'],
                    'delivery_mode' => $data['delivery_mode'],
                    'study_schedule' => $data['study_schedule'],
                    'start_date' => $data['start_date'],
                    'end_date' => $data['end_date'],
                    'application_open_date' => $data['application_open_date'],
                    'application_close_date' => $data['application_close_date'],
                    'intake_capacity' => $data['intake_capacity'],
                    'status' => $data['status'],
                    'description' => $data['description'],
                ]
            );
        }

        // Link existing student profiles to their program's primary cohort if empty
        $defaultCohort = Cohort::query()->where('status', 'open')->first();
        if ($defaultCohort) {
            StudentProfile::query()->whereNull('cohort_id')->each(function (StudentProfile $stu) use ($programs): void {
                $matchedProgram = $programs->get($stu->program_name);
                if ($matchedProgram) {
                    $cohort = Cohort::query()->where('program_id', $matchedProgram->id)->first();
                    if ($cohort) {
                        $stu->update(['cohort_id' => $cohort->id]);
                    }
                }
            });
        }
    }
}

