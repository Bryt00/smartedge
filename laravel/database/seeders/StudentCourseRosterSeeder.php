<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseSection;
use App\Models\InstructorProfile;
use App\Models\Role;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class StudentCourseRosterSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPassword = Hash::make('SmartEdge@2026!');
        $studentRole = Role::firstOrCreate(['slug' => 'student'], ['name' => 'Student']);
        $currentTerm = AcademicTerm::where('is_current', true)->first();

        // 10 realistic students
        $studentsData = [
            [
                'number' => 'SEA-STU-2026-00301',
                'name' => 'Mamadee Kamara',
                'email' => 'm.kamara@student.smartedge.edu.lr',
                'phone' => '+231-770-112233',
                'cohort' => '2026 Cohort B',
                'courses' => ['WD-101', 'WD-102'],
            ],
            [
                'number' => 'SEA-STU-2026-00302',
                'name' => 'Blessing Kollie',
                'email' => 'b.kollie@student.smartedge.edu.lr',
                'phone' => '+231-770-223344',
                'cohort' => '2026 Cohort B',
                'courses' => ['WD-101', 'WD-103'],
            ],
            [
                'number' => 'SEA-STU-2026-00303',
                'name' => 'Emmanuel Tarpeh',
                'email' => 'e.tarpeh@student.smartedge.edu.lr',
                'phone' => '+231-770-334455',
                'cohort' => '2026 Cohort B',
                'courses' => ['CS-101', 'CS-102'],
            ],
            [
                'number' => 'SEA-STU-2026-00304',
                'name' => 'Sando Flomo',
                'email' => 's.flomo@student.smartedge.edu.lr',
                'phone' => '+231-770-445566',
                'cohort' => '2026 Cohort B',
                'courses' => ['CS-101', 'NT-101'],
            ],
            [
                'number' => 'SEA-STU-2026-00305',
                'name' => 'Fatu Sirleaf',
                'email' => 'f.sirleaf@student.smartedge.edu.lr',
                'phone' => '+231-770-556677',
                'cohort' => '2026 Cohort B',
                'courses' => ['AI-101', 'AI-102'],
            ],
            [
                'number' => 'SEA-STU-2026-00306',
                'name' => 'Prince Weah',
                'email' => 'p.weah@student.smartedge.edu.lr',
                'phone' => '+231-770-667788',
                'cohort' => '2026 Cohort B',
                'courses' => ['AI-101', 'SE-101'],
            ],
            [
                'number' => 'SEA-STU-2026-00307',
                'name' => 'Korto Voker',
                'email' => 'k.voker@student.smartedge.edu.lr',
                'phone' => '+231-770-778899',
                'cohort' => '2026 Cohort B',
                'courses' => ['HW-101', 'HW-102'],
            ],
            [
                'number' => 'SEA-STU-2026-00308',
                'name' => 'Moses Nyenpan',
                'email' => 'm.nyenpan@student.smartedge.edu.lr',
                'phone' => '+231-770-889900',
                'cohort' => '2026 Cohort B',
                'courses' => ['NT-101', 'NT-102'],
            ],
            [
                'number' => 'SEA-STU-2026-00309',
                'name' => 'Rebecca Cooper',
                'email' => 'r.cooper@student.smartedge.edu.lr',
                'phone' => '+231-770-990011',
                'cohort' => '2026 Cohort B',
                'courses' => ['DB-101', 'DB-102'],
            ],
            [
                'number' => 'SEA-STU-2026-00310',
                'name' => 'Alvin Tokpah',
                'email' => 'a.tokpah@student.smartedge.edu.lr',
                'phone' => '+231-770-123456',
                'cohort' => '2026 Cohort B',
                'courses' => ['SE-101', 'WD-101'],
            ],
        ];

        $today = now()->format('Y-m-d');
        $yesterday = now()->subDays(2)->format('Y-m-d');

        foreach ($studentsData as $idx => $data) {
            // 1. Create or update User
            $user = User::query()->updateOrCreate(
                ['email' => $data['email']],
                [
                    'full_name' => $data['name'],
                    'password_hash' => $defaultPassword,
                    'status' => 'active',
                    'force_password_change' => false,
                ]
            );

            $user->roles()->syncWithoutDetaching([$studentRole->id]);

            $parts = explode(' ', $data['name']);
            $firstName = $parts[0];
            $lastName = $parts[1] ?? 'Student';

            // 2. Create or update StudentProfile
            $profile = StudentProfile::query()->updateOrCreate(
                ['student_number' => $data['number']],
                [
                    'user_id' => $user->id,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'cohort' => $data['cohort'],
                    'status' => 'active',
                ]
            );

            // 3. Enroll into designated courses and sections
            foreach ($data['courses'] as $courseCode) {
                $course = Course::where('code', $courseCode)->first();
                if (! $course) {
                    continue;
                }

                $section = CourseSection::where('course_id', $course->id)->first();

                $enrollment = CourseEnrollment::query()->updateOrCreate(
                    [
                        'course_id' => $course->id,
                        'student_id' => $profile->id,
                    ],
                    [
                        'course_section_id' => $section?->id,
                        'status' => 'enrolled',
                        'progress_percent' => rand(45, 95),
                        'enrolled_at' => now(),
                    ]
                );

                // 4. Seed Attendance Records for today & recent session
                AttendanceRecord::query()->updateOrCreate(
                    [
                        'enrollment_id' => $enrollment->id,
                        'session_date' => $today,
                    ],
                    [
                        'status' => ($idx % 5 === 0) ? 'late' : (($idx === 4) ? 'absent' : 'present'),
                        'remarks' => ($idx % 5 === 0) ? 'Arrived 10 mins late due to transit' : 'Verified workstation seat',
                        'recorded_at' => now(),
                    ]
                );

                AttendanceRecord::query()->updateOrCreate(
                    [
                        'enrollment_id' => $enrollment->id,
                        'session_date' => $yesterday,
                    ],
                    [
                        'status' => 'present',
                        'remarks' => 'Completed scheduled practical lab',
                        'recorded_at' => now()->subDays(2),
                    ]
                );

                // 5. Seed Assessment Results for Gradebook Matrix
                $assessments = Assessment::where('course_id', $course->id)->get();
                foreach ($assessments as $assIdx => $assessment) {
                    $maxScore = (float) $assessment->maximum_score;
                    $scoreFraction = 0.70 + (rand(0, 25) / 100); // 70% to 95%
                    $score = round($maxScore * $scoreFraction, 1);

                    AssessmentResult::query()->updateOrCreate(
                        [
                            'assessment_id' => $assessment->id,
                            'student_id' => $profile->id,
                        ],
                        [
                            'score' => $score,
                            'feedback' => 'Good technical competency demonstrated in lab milestone.',
                        ]
                    );
                }
            }
        }
    }
}
