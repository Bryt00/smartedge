<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Cohort;
use App\Models\Department;
use App\Models\Program;
use App\Models\Setting;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Throwable;

class PublicController extends Controller
{
    public function home(Request $request): InertiaResponse
    {
        $programs = $this->loadPrograms();
        $departments = $this->loadDepartments(6);

        return Inertia::render('Public/Home', [
            'activeNav' => 'home',
            'pageId' => 'home',
            'title' => 'SmartEdge Tech Academy | Build Your Future in Technology',
            'programs' => $programs,
            'departments' => $departments,
            'contact' => Setting::getContact(),
        ]);
    }

    public function programs(Request $request): InertiaResponse
    {
        return Inertia::render('Public/Programs', [
            'activeNav' => 'programs',
            'pageId' => 'programs',
            'title' => 'Programs | SmartEdge Tech Academy',
            'programs' => $this->loadPrograms(),
            'contact' => Setting::getContact(),
        ]);
    }

    public function portals(Request $request): InertiaResponse
    {
        $departments = $this->loadDepartments();
        $groupOrder = config('smartedge.department_group_order', []);
        $journeyOrder = array_flip(config('smartedge.department_journey_order', []));

        $groupedDepartments = [];
        foreach ($groupOrder as $group) {
            $items = array_filter($departments, static fn (array $d): bool => ($d['category'] ?? '') === $group);
            usort($items, static fn (array $a, array $b): int => ($journeyOrder[$a['slug']] ?? 999) <=> ($journeyOrder[$b['slug']] ?? 999));
            if ($items !== []) {
                $groupedDepartments[$group] = array_values($items);
            }
        }

        if ($groupedDepartments === [] && $departments !== []) {
            foreach ($departments as $d) {
                $cat = $d['category'] ?? 'Services';
                $groupedDepartments[$cat][] = $d;
            }
        }

        return Inertia::render('Public/Portals', [
            'activeNav' => 'portals',
            'pageId' => 'portals',
            'title' => 'Department Services & Portals | SmartEdge Tech Academy',
            'groupedDepartments' => $groupedDepartments,
            'journeyCards' => config('smartedge.student_journey_cards', []),
            'contact' => Setting::getContact(),
        ]);
    }

    public function contact(Request $request): InertiaResponse
    {
        return Inertia::render('Public/Contact', [
            'activeNav' => 'contact',
            'pageId' => 'contact',
            'title' => 'Contact | SmartEdge Tech Academy',
            'contact' => Setting::getContact(),
            'contactDirectory' => Setting::getContactDirectory(),
        ]);
    }

    public function policies(Request $request): InertiaResponse
    {
        return Inertia::render('Public/Policies', [
            'activeNav' => 'policies',
            'pageId' => 'policies',
            'title' => 'Institutional Policies & Governance | SmartEdge Tech Academy',
            'contact' => Setting::getContact(),
            'policies' => [
                'academicConduct' => Setting::get('policy_academic_conduct'),
                'workstationLab' => Setting::get('policy_workstation_lab'),
                'tuitionAndRefunds' => Setting::get('policy_tuition_and_refunds'),
                'privacyAndData' => Setting::get('policy_privacy_and_data'),
                'credentialVerification' => Setting::get('policy_credential_verification'),
                'applicantDeclaration' => Setting::get('policy_applicant_declaration'),
                'passingGrade' => Setting::get('passing_grade_percentage', 70),
                'minAttendance' => Setting::get('attendance_minimum_percentage', 80),
                'latePenalty' => Setting::get('late_submission_penalty'),
                'gradingScale' => Setting::get('grading_scale_scheme'),
                'refundSummary' => Setting::get('tuition_refund_policy_summary'),
                'labRules' => Setting::get('workstation_conduct_rules'),
                'powerProtocol' => Setting::get('power_backup_protocol'),
            ],
        ]);
    }

    public function apply(Request $request): InertiaResponse
    {
        $selectedProgram = trim((string) $request->query('program', ''));
        $normalizedSelected = str_replace(' and ', ' & ', $selectedProgram);

        $cohorts = Cohort::query()
            ->whereIn('status', ['open', 'closing_soon', 'in_progress'])
            ->orderBy('start_date')
            ->get(['id', 'name', 'code', 'program_id', 'start_date', 'status'])
            ->map(static fn (Cohort $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'code' => $c->code,
                'program_id' => $c->program_id,
                'start_date' => $c->start_date?->format('M d, Y') ?? 'Upcoming',
                'status' => $c->status,
            ])
            ->all();

        return Inertia::render('Public/Apply', [
            'activeNav' => 'apply',
            'pageId' => 'apply',
            'title' => 'Apply | SmartEdge Tech Academy',
            'programs' => $this->loadPrograms(),
            'cohorts' => $cohorts,
            'selectedProgram' => $selectedProgram,
            'normalizedSelected' => $normalizedSelected,
            'applicantTypes' => config('smartedge.applicant_types', []),
            'programCategories' => config('smartedge.program_categories', []),
            'awardLevels' => config('smartedge.award_levels', []),
            'deliveryModes' => config('smartedge.delivery_modes', []),
            'studySchedules' => config('smartedge.study_schedules', []),
            'fundingTypes' => config('smartedge.funding_types', []),
            'genders' => ['Female', 'Male', 'Prefer not to say'],
            'nationalities' => [
                'Liberian',
                'Ghanaian',
                'Nigerian',
                'Sierra Leonean',
                'Ivorian',
                'Guinean',
                'Gambian',
                'American',
                'British',
                'Canadian',
                'Other',
            ],
            'contact' => Setting::getContact(),
        ]);
    }

    private function loadPrograms(int $limit = 0): array
    {
        try {
            $query = Program::query()->with('courses')->where('status', 'active')->orderBy('id');

            if ($limit > 0) {
                $query->limit($limit);
            }

            $programs = $query->get();

            if ($programs->isNotEmpty()) {
                return $programs->map(static fn (Program $p): array => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'category' => $p->category,
                    'tagline' => $p->tagline,
                    'duration' => $p->duration,
                    'mode' => $p->mode_label ?? $p->duration,
                    'image' => $p->image_url ?? $p->image,
                    'description' => $p->description,
                    'apply' => $p->apply_url ?? $p->name,
                    'intake_capacity' => $p->intake_capacity ?: 25,
                    'enrolled_count' => $p->enrolledStudentsCount(),
                    'capacity_percentage' => $p->capacityPercentage(),
                    'is_at_capacity' => $p->isAtCapacity(),
                    'modules' => $p->courses->map(static fn ($c): array => [
                        'code' => $c->code,
                        'title' => $c->title,
                    ])->values()->all(),
                ])->all();
            }
        } catch (Throwable) {
            // Fall through to config seed data
        }

        $seed = config('smartedge.programs', []);

        return $limit > 0 ? array_slice($seed, 0, $limit) : $seed;
    }

    private function loadDepartments(int $limit = 0): array
    {
        try {
            $query = Department::query()->where('portal_status', 'Active')->orderBy('id');

            if ($limit > 0) {
                $query->limit($limit);
            }

            $departments = $query->get();

            if ($departments->isNotEmpty()) {
                return $departments->map(static fn (Department $d): array => [
                    'id' => $d->id,
                    'slug' => $d->slug,
                    'name' => $d->name,
                    'category' => $d->category,
                    'leadPosition' => $d->lead_position,
                    'email' => $d->email,
                    'image' => $d->image,
                    'mission' => $d->mission,
                    'functions' => $d->functions ?? [],
                    'openCases' => $d->open_cases_count,
                    'pending' => $d->pending_cases_count,
                    'serviceLevel' => $d->service_level,
                    'health' => $d->health,
                ])->all();
            }
        } catch (Throwable) {
            // Fall through to config seed data
        }

        $seed = config('smartedge.departments', []);

        return $limit > 0 ? array_slice($seed, 0, $limit) : $seed;
    }
}
