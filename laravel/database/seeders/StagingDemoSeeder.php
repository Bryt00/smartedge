<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class StagingDemoSeeder extends Seeder
{
    /**
     * Populate a remote test / staging / Docker demo environment with full institutional data,
     * permissions, settings, courses, cohorts, schedules, LMS quizzes, and demo accounts.
     */
    public function run(): void
    {
        $this->call([
            InstitutionalBaseSeeder::class,
            PermissionSeeder::class,
            SystemSettingsSeeder::class,
            UserSeeder::class,
            AcademicCourseSeeder::class,
            CohortSeeder::class,
            AcademicSchedulingSeeder::class,
            LmsContentSeeder::class,
            StudentCourseRosterSeeder::class,
        ]);
    }
}
