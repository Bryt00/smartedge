<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseSection;
use App\Models\InstructorProfile;
use App\Models\StudentProfile;
use App\Models\TimetableSlot;
use App\Models\User;
use Illuminate\Database\Seeder;

class AcademicSchedulingSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Academic Years
        $year2026 = AcademicYear::query()->updateOrCreate(
            ['name' => '2026/2027 Academic Year'],
            [
                'start_date' => '2026-09-01',
                'end_date' => '2027-07-31',
                'is_current' => true,
                'status' => 'active',
            ]
        );

        AcademicYear::query()->updateOrCreate(
            ['name' => '2025/2026 Academic Year'],
            [
                'start_date' => '2025-09-01',
                'end_date' => '2026-07-31',
                'is_current' => false,
                'status' => 'completed',
            ]
        );

        // 2. Academic Terms
        $term1 = AcademicTerm::query()->updateOrCreate(
            ['code' => '2026-T1'],
            [
                'academic_year_id' => $year2026->id,
                'name' => 'Term 1 (Fall / Harmattan Semester)',
                'start_date' => '2026-09-07',
                'end_date' => '2026-12-18',
                'is_current' => true,
                'status' => 'active',
            ]
        );

        AcademicTerm::query()->updateOrCreate(
            ['code' => '2026-T2'],
            [
                'academic_year_id' => $year2026->id,
                'name' => 'Term 2 (Spring / Rainy Semester)',
                'start_date' => '2027-01-11',
                'end_date' => '2027-05-07',
                'is_current' => false,
                'status' => 'upcoming',
            ]
        );

        AcademicTerm::query()->updateOrCreate(
            ['code' => '2026-SUM'],
            [
                'academic_year_id' => $year2026->id,
                'name' => 'Summer Intensive Practicum',
                'start_date' => '2027-05-24',
                'end_date' => '2027-07-30',
                'is_current' => false,
                'status' => 'upcoming',
            ]
        );

        // 3. Classrooms & Labs
        $roomsData = [
            [
                'code' => 'LAB-101',
                'name' => 'Software & Cloud Engineering Lab A',
                'building' => 'Innovation Block A',
                'capacity' => 36,
                'room_type' => 'computer_lab',
                'facilities' => '36 Dual-Monitor Workstations, Gigabit Fiber, Interactive 4K Display',
                'status' => 'active',
            ],
            [
                'code' => 'LAB-102',
                'name' => 'Full-Stack & Database Systems Lab B',
                'building' => 'Innovation Block A',
                'capacity' => 32,
                'room_type' => 'computer_lab',
                'facilities' => '32 Linux/PostgreSQL Workstations, Smart Projector, UPS Backup',
                'status' => 'active',
            ],
            [
                'code' => 'NET-201',
                'name' => 'Cisco Networking & Cybersecurity Operations Lab',
                'building' => 'Engineering Annex',
                'capacity' => 28,
                'room_type' => 'network_lab',
                'facilities' => 'Cisco Catalyst Racks, Patch Panels, Firewall Appliances, Fiber Splicers',
                'status' => 'active',
            ],
            [
                'code' => 'HW-202',
                'name' => 'Hardware Diagnostics & Cabling Workshop',
                'building' => 'Engineering Annex',
                'capacity' => 25,
                'room_type' => 'hardware_workshop',
                'facilities' => 'ESD Workbenches, Oscilloscopes, CAT6 Certification Testers',
                'status' => 'active',
            ],
            [
                'code' => 'HALL-301',
                'name' => 'SmartEdge Main Auditorium',
                'building' => 'Central Administration Building',
                'capacity' => 120,
                'room_type' => 'lecture_hall',
                'facilities' => 'PA System, Dual Laser Projectors, Lecture Capture Cameras',
                'status' => 'active',
            ],
            [
                'code' => 'VIRT-01',
                'name' => 'SmartEdge Hybrid Broadcast Studio 1',
                'building' => 'Online / Cloud Campus',
                'capacity' => 200,
                'room_type' => 'virtual_room',
                'facilities' => 'Zoom/WebRTC Bridge, Digital Whiteboard, Auto-Recording',
                'status' => 'active',
            ],
        ];

        $rooms = [];
        foreach ($roomsData as $rData) {
            $rooms[$rData['code']] = Classroom::query()->updateOrCreate(
                ['code' => $rData['code']],
                $rData
            );
        }

        // 4. Ensure Instructor Profiles exist
        $instructorUser = User::query()->where('email', 'instructor@smartedgetech-academy.net')->first();
        $leadInstructor = null;
        if ($instructorUser) {
            $leadInstructor = InstructorProfile::query()->firstOrCreate(
                ['user_id' => $instructorUser->id],
                [
                    'staff_id' => 'SEA-STF-006',
                    'specialization' => 'Software Engineering & Enterprise Architecture',
                    'status' => 'active',
                ]
            );
        }

        // 5. Create Course Sections for Term 1 and Schedule Timetable Slots
        $allCourses = Course::query()->where('status', 'active')->orderBy('id')->get();

        // Schedule Blueprint for core courses to ensure zero clashes across instructors & rooms
        $scheduleBlueprint = [
            'SE-101' => [
                'delivery_mode' => 'Hybrid',
                'slots' => [
                    ['day' => 'Monday', 'start' => '09:00', 'end' => '11:00', 'room' => 'LAB-101', 'type' => 'Lecture', 'notes' => 'Clean Code & Core Syntax'],
                    ['day' => 'Wednesday', 'start' => '09:00', 'end' => '11:00', 'room' => 'LAB-101', 'type' => 'Practical Lab', 'notes' => 'Pair Programming & Git Workflow'],
                ],
            ],
            'SE-102' => [
                'delivery_mode' => 'In-person',
                'slots' => [
                    ['day' => 'Tuesday', 'start' => '09:00', 'end' => '11:00', 'room' => 'LAB-101', 'type' => 'Lecture', 'notes' => 'Trees, Graphs & Complexity Analysis'],
                    ['day' => 'Thursday', 'start' => '09:00', 'end' => '11:00', 'room' => 'LAB-101', 'type' => 'Practical Lab', 'notes' => 'Algorithmic Problem Solving Lab'],
                ],
            ],
            'SE-103' => [
                'delivery_mode' => 'Hybrid',
                'slots' => [
                    ['day' => 'Friday', 'start' => '09:00', 'end' => '12:00', 'room' => 'HALL-301', 'type' => 'Seminar', 'notes' => 'Enterprise MVC & Domain-Driven Design'],
                ],
            ],
            'WD-101' => [
                'delivery_mode' => 'Hybrid',
                'slots' => [
                    ['day' => 'Monday', 'start' => '11:30', 'end' => '13:30', 'room' => 'LAB-102', 'type' => 'Lecture', 'notes' => 'CSS Grid, Flexbox & Accessibility'],
                    ['day' => 'Wednesday', 'start' => '11:30', 'end' => '13:30', 'room' => 'LAB-102', 'type' => 'Practical Lab', 'notes' => 'Responsive Component Studio'],
                ],
            ],
            'WD-102' => [
                'delivery_mode' => 'In-person',
                'slots' => [
                    ['day' => 'Tuesday', 'start' => '11:30', 'end' => '13:30', 'room' => 'LAB-102', 'type' => 'Lecture', 'notes' => 'Laravel 11 MVC, Blade & PostgreSQL'],
                    ['day' => 'Thursday', 'start' => '11:30', 'end' => '13:30', 'room' => 'LAB-102', 'type' => 'Practical Lab', 'notes' => 'Full-Stack Capstone Sprint'],
                ],
            ],
            'WD-103' => [
                'delivery_mode' => 'Online',
                'slots' => [
                    ['day' => 'Friday', 'start' => '14:00', 'end' => '16:30', 'room' => 'VIRT-01', 'type' => 'Workshop', 'notes' => 'Linux Production Deployment & CI/CD'],
                ],
            ],
            'NT-101' => [
                'delivery_mode' => 'In-person',
                'slots' => [
                    ['day' => 'Monday', 'start' => '14:00', 'end' => '16:00', 'room' => 'NET-201', 'type' => 'Practical Lab', 'notes' => 'Ubuntu Server & Active Directory'],
                ],
            ],
            'DB-101' => [
                'delivery_mode' => 'Hybrid',
                'slots' => [
                    ['day' => 'Wednesday', 'start' => '14:00', 'end' => '16:00', 'room' => 'LAB-102', 'type' => 'Practical Lab', 'notes' => 'PostgreSQL 18 Indexing & Transactions'],
                ],
            ],
            'CS-101' => [
                'delivery_mode' => 'In-person',
                'slots' => [
                    ['day' => 'Tuesday', 'start' => '14:00', 'end' => '16:00', 'room' => 'NET-201', 'type' => 'Practical Lab', 'notes' => 'Packet Analysis & Firewall Hardening'],
                ],
            ],
        ];

        $sectionsByCourseId = [];

        foreach ($allCourses as $course) {
            $sectionCode = $course->code . '-A';
            $bp = $scheduleBlueprint[$course->code] ?? null;

            $section = CourseSection::query()->updateOrCreate(
                ['section_code' => $sectionCode],
                [
                    'course_id' => $course->id,
                    'academic_term_id' => $term1->id,
                    'instructor_id' => $course->instructor_id ?? $leadInstructor?->id,
                    'cohort_name' => '2026 Cohort B',
                    'delivery_mode' => $bp['delivery_mode'] ?? 'Hybrid',
                    'max_capacity' => 35,
                    'status' => 'active',
                ]
            );

            $sectionsByCourseId[$course->id] = $section;

            if ($bp && ! empty($bp['slots'])) {
                foreach ($bp['slots'] as $sData) {
                    $room = $rooms[$sData['room']] ?? reset($rooms);
                    if (! $room) {
                        continue;
                    }

                    TimetableSlot::query()->updateOrCreate(
                        [
                            'course_section_id' => $section->id,
                            'day_of_week' => $sData['day'],
                            'start_time' => $sData['start'] . ':00',
                        ],
                        [
                            'classroom_id' => $room->id,
                            'end_time' => $sData['end'] . ':00',
                            'session_type' => $sData['type'],
                            'notes' => $sData['notes'],
                        ]
                    );
                }
            }
        }

        // 6. Ensure sample student profile & enrollments exist and link to CourseSections
        $studentUser = User::query()->where('email', 'student@smartedgetech-academy.net')->first();
        if ($studentUser) {
            $sampleStudent = StudentProfile::query()
                ->where('user_id', $studentUser->id)
                ->orWhere('email', $studentUser->email)
                ->first();

            if (! $sampleStudent) {
                $sampleStudent = StudentProfile::query()->create([
                    'user_id' => $studentUser->id,
                    'student_number' => 'SEA-STU-2026-00999',
                    'first_name' => 'Sample',
                    'last_name' => 'Student',
                    'email' => $studentUser->email,
                    'phone' => '+231-77-000-1111',
                    'program_name' => 'Software Engineering',
                    'cohort' => '2026 Cohort B',
                    'status' => 'active',
                ]);
            } elseif (! $sampleStudent->user_id) {
                $sampleStudent->update(['user_id' => $studentUser->id]);
            }

            $seCourses = Course::query()->whereIn('code', ['SE-101', 'SE-102', 'SE-103'])->get();
            foreach ($seCourses as $seCourse) {
                $sec = $sectionsByCourseId[$seCourse->id] ?? null;
                CourseEnrollment::query()->updateOrCreate(
                    [
                        'course_id' => $seCourse->id,
                        'student_id' => $sampleStudent->id,
                    ],
                    [
                        'course_section_id' => $sec?->id,
                        'progress_percent' => 35,
                        'status' => 'enrolled',
                    ]
                );
            }
        }

        // Link any existing enrollments missing a course_section_id
        $unlinkedEnrollments = CourseEnrollment::query()->whereNull('course_section_id')->get();
        foreach ($unlinkedEnrollments as $enrollment) {
            $sec = $sectionsByCourseId[$enrollment->course_id] ?? null;
            if ($sec) {
                $enrollment->update(['course_section_id' => $sec->id]);
            }
        }
    }
}
