<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Academic\ScheduleTimetableSlotAction;
use App\Http\Requests\Academic\StoreClassroomRequest;
use App\Http\Requests\Academic\StoreCourseSectionRequest;
use App\Http\Requests\Academic\StoreTimetableSlotRequest;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\InstructorProfile;
use App\Models\TimetableSlot;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

class TimetableController extends Controller
{
    public function __construct(
        private readonly ScheduleTimetableSlotAction $scheduleSlotAction
    ) {}

    /**
     * Display the Academic Scheduling & Timetable Builder hub.
     */
    public function index(Request $request): InertiaResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->can('timetable.view') && ! $user->hasAnyRole(['super_admin', 'academy_director', 'admissions_leadership', 'department_lead', 'department_officer', 'instructor'])) {
            abort(Response::HTTP_FORBIDDEN, 'Unauthorized to view the Academic Timetable Builder.');
        }

        $academicYears = AcademicYear::with('terms')->orderByDesc('start_date')->get();
        $terms = AcademicTerm::with('academicYear')->orderByDesc('start_date')->get();

        $selectedTermId = (int) $request->query('term_id', 0);
        $activeTerm = $selectedTermId > 0
            ? $terms->firstWhere('id', $selectedTermId)
            : ($terms->firstWhere('is_current', true) ?? $terms->first());

        $filterClassroomId = $request->query('classroom_id');
        $filterInstructorId = $request->query('instructor_id');
        $filterDay = $request->query('day_of_week');

        $classrooms = Classroom::orderBy('code')->get();
        $courses = Course::where('status', 'active')->orderBy('code')->get();
        $instructors = InstructorProfile::with('user')->where('status', 'active')->get();

        $sectionsQuery = CourseSection::with(['course', 'instructor.user', 'academicTerm', 'timetableSlots.classroom'])
            ->withCount('enrollments')
            ->orderBy('section_code');

        if ($activeTerm) {
            $sectionsQuery->where('academic_term_id', $activeTerm->id);
        }

        $sections = $sectionsQuery->get();

        $slotsQuery = TimetableSlot::with([
            'courseSection.course',
            'courseSection.instructor.user',
            'courseSection.academicTerm',
            'classroom',
        ]);

        if ($activeTerm) {
            $slotsQuery->whereHas('courseSection', function ($q) use ($activeTerm): void {
                $q->where('academic_term_id', $activeTerm->id);
            });
        }

        if ($filterClassroomId) {
            $slotsQuery->where('classroom_id', (int) $filterClassroomId);
        }

        if ($filterInstructorId) {
            $slotsQuery->whereHas('courseSection', function ($q) use ($filterInstructorId): void {
                $q->where('instructor_id', (int) $filterInstructorId);
            });
        }

        if ($filterDay) {
            $slotsQuery->where('day_of_week', $filterDay);
        }

        $slots = $slotsQuery->orderBy('start_time')->get()->sortBy(fn (TimetableSlot $s): string => $s->day_order . '-' . $s->start_time)->values();

        $slotsByDay = [];
        foreach (array_keys(TimetableSlot::DAYS_ORDER) as $day) {
            $slotsByDay[$day] = $slots->where('day_of_week', $day)->values();
        }

        $canManage = $user->can('timetable.manage') || $user->hasAnyRole(['super_admin', 'academy_director', 'department_lead']);

        $props = [
            'user' => $user,
            'userSession' => $user->toSessionPayload(),
            'academicYears' => $academicYears,
            'terms' => $terms,
            'activeTerm' => $activeTerm,
            'classrooms' => $classrooms,
            'courses' => $courses,
            'instructors' => $instructors,
            'sections' => $sections,
            'slots' => $slots,
            'slotsByDay' => $slotsByDay,
            'canManage' => $canManage,
            'filters' => [
                'term_id' => $activeTerm?->id,
                'classroom_id' => $filterClassroomId,
                'instructor_id' => $filterInstructorId,
                'day_of_week' => $filterDay,
            ],
            'title' => 'Academic Scheduling & Timetable Builder | SmartEdge Tech Academy',
            'headerTitle' => 'Academic Timetable Builder',
            'headerSubtitle' => 'Course sections, room allocations, clash detection, and master weekly schedule',
            'activeSidebar' => 'timetable',
            'pageId' => 'timetable',
            'gridHeading' => 'Master Weekly Timetable Grid',
        ];

        return Inertia::render('Staff/Timetable', $props);
    }

    /**
     * Store a new timetable slot with automatic clash detection.
     */
    public function storeSlot(StoreTimetableSlotRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $slot = $this->scheduleSlotAction->execute($request->validated(), $user);

        return redirect()
            ->route('workspace.timetable', ['term_id' => $slot->courseSection?->academic_term_id])
            ->with('timetable_success', "Scheduled {$slot->courseSection?->section_code} on {$slot->day_of_week} ({$slot->formatted_time_range}) in {$slot->classroom?->code}.");
    }

    /**
     * Delete a timetable slot.
     */
    public function destroySlot(Request $request, TimetableSlot $slot): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->can('timetable.manage') && ! $user->hasAnyRole(['super_admin', 'academy_director', 'department_lead'])) {
            abort(Response::HTTP_FORBIDDEN, 'Unauthorized to modify timetable slots.');
        }

        $slot->load(['courseSection', 'classroom']);
        $summary = "{$slot->courseSection?->section_code} ({$slot->day_of_week} {$slot->formatted_time_range})";
        $slotId = (string) $slot->id;

        $slot->delete();

        AuditLog::record(
            'timetable_slot_removed',
            'timetable_slot',
            $slotId,
            ['summary' => $summary],
            $user->id
        );

        return back()->with('timetable_success', "Removed timetable slot: {$summary}.");
    }

    /**
     * Create a new course section for an academic term.
     */
    public function storeSection(StoreCourseSectionRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validated();

        $section = CourseSection::query()->create([
            'course_id' => (int) $validated['course_id'],
            'academic_term_id' => (int) $validated['academic_term_id'],
            'instructor_id' => ! empty($validated['instructor_id']) ? (int) $validated['instructor_id'] : null,
            'section_code' => strtoupper(trim((string) $validated['section_code'])),
            'cohort_name' => $validated['cohort_name'] ?? '2026 Cohort B',
            'delivery_mode' => $validated['delivery_mode'],
            'max_capacity' => (int) $validated['max_capacity'],
            'status' => 'active',
        ]);

        AuditLog::record(
            'course_section_created',
            'course_section',
            $section->section_code,
            [
                'course_id' => $section->course_id,
                'academic_term_id' => $section->academic_term_id,
                'instructor_id' => $section->instructor_id,
                'delivery_mode' => $section->delivery_mode,
            ],
            $user->id
        );

        return redirect()
            ->route('workspace.timetable', ['term_id' => $section->academic_term_id])
            ->with('timetable_success', "Course section {$section->section_code} created.");
    }

    /**
     * Create a new classroom or laboratory facility.
     */
    public function storeClassroom(StoreClassroomRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validated();

        $classroom = Classroom::query()->create([
            'code' => strtoupper(trim((string) $validated['code'])),
            'name' => trim((string) $validated['name']),
            'building' => $validated['building'] ?? 'Main Innovation Campus',
            'capacity' => (int) $validated['capacity'],
            'room_type' => $validated['room_type'],
            'facilities' => $validated['facilities'] ?? null,
            'status' => 'active',
        ]);

        AuditLog::record(
            'classroom_created',
            'classroom',
            $classroom->code,
            [
                'name' => $classroom->name,
                'room_type' => $classroom->room_type,
                'capacity' => $classroom->capacity,
            ],
            $user->id
        );

        return back()->with('timetable_success', "Classroom {$classroom->code} ({$classroom->name}) registered.");
    }
}

