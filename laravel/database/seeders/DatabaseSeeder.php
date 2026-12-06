<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Dispatch default `php artisan db:seed` / `--seed` cleanly based on APP_ENV:
     * - production: clean ProductionBootstrapSeeder (roles, permissions, departments, courses, cohorts, single admin)
     * - staging / local / testing: full StagingDemoSeeder (including demo accounts, LMS quizzes & sample learners)
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->call(ProductionBootstrapSeeder::class);

            return;
        }

        $this->call(StagingDemoSeeder::class);
    }
}
