<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Assessment;
use App\Models\Course;
use App\Models\InstructorProfile;
use App\Models\Program;
use App\Models\User;
use Illuminate\Database\Seeder;

class AcademicCourseSeeder extends Seeder
{
    public function run(): void
    {
        $instructorUser = User::query()->where('email', 'instructor@smartedgetech-academy.net')->first();
        $instructorProfile = null;
        if ($instructorUser) {
            $instructorProfile = InstructorProfile::query()->firstOrCreate(
                ['user_id' => $instructorUser->id],
                [
                    'staff_id' => 'SEA-STF-014',
                    'specialization' => 'Software Engineering & Enterprise Architecture',
                    'status' => 'active',
                ]
            );
        }

        $catalog = [
            'Software Engineering' => [
                ['SE-101', 'Programming Fundamentals & Clean Code', 100],
                ['SE-102', 'Data Structures & Algorithms', 100],
                ['SE-103', 'Systems Architecture & Design Patterns', 100],
            ],
            'Web Development' => [
                ['WD-101', 'Modern Responsive UI & Frontend Systems', 100],
                ['WD-102', 'Full-Stack Web Applications with Laravel', 100],
                ['WD-103', 'RESTful API Engineering & Cloud Deployment', 100],
            ],
            'IT Network System Administration' => [
                ['NT-101', 'Linux & Windows Server Administration', 100],
                ['NT-102', 'Enterprise Routing, Switching & Protocols', 100],
                ['NT-103', 'Cloud Infrastructure & Virtualization', 100],
            ],
            'Low Voltage Cabling' => [
                ['LV-101', 'Structured Cabling Standards & Termination', 100],
                ['LV-102', 'Fiber Optic Systems & Testing', 100],
            ],
            'Database Systems & Data Analytics' => [
                ['DB-101', 'Relational Database Architecture & PostgreSQL', 100],
                ['DB-102', 'Data Engineering Pipelines & Analytics', 100],
            ],
            'Digital Foundations & Career Launch' => [
                ['DF-101', 'Applied Digital Literacy & Workplace Tools', 100],
                ['DF-102', 'Career Portfolio & Tech Communication', 100],
            ],
            'Cybersecurity' => [
                ['CS-101', 'Network Security Architecture & Threat Defense', 100],
                ['CS-102', 'Ethical Hacking & Incident Response', 100],
            ],
            'Hardware & Maintenance' => [
                ['HW-101', 'Computer Hardware Architecture & Diagnostics', 100],
                ['HW-102', 'Preventative Maintenance & Electronics Repair', 100],
            ],
            'Artificial Intelligence & Productivity' => [
                ['AI-101', 'Applied AI Tools & Prompt Engineering', 100],
                ['AI-102', 'Machine Learning Workflows & Model Deployment', 100],
            ],
        ];

        foreach ($catalog as $programName => $courses) {
            $program = Program::query()->where('name', $programName)->first();
            if (! $program) {
                continue;
            }

            foreach ($courses as $c) {
                [$code, $title, $maxPts] = $c;
                $course = Course::query()->firstOrCreate(
                    ['code' => $code],
                    [
                        'program_id' => $program->id,
                        'instructor_id' => $instructorProfile?->id,
                        'title' => $title,
                        'status' => 'active',
                    ]
                );

                Assessment::query()->firstOrCreate(
                    [
                        'course_id' => $course->id,
                        'title' => 'Midterm Practical Lab — ' . $code,
                    ],
                    [
                        'maximum_score' => 40.00,
                        'due_at' => now()->addDays(21),
                    ]
                );

                Assessment::query()->firstOrCreate(
                    [
                        'course_id' => $course->id,
                        'title' => 'Final Capstone Project — ' . $code,
                    ],
                    [
                        'maximum_score' => 60.00,
                        'due_at' => now()->addDays(56),
                    ]
                );
            }
        }
    }
}
