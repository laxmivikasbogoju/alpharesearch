<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Base data (always): admin account, plans, CMS template pages.
     * Demo data (clients, payments, recommendations, complaints): only outside
     * production and when SEED_DEMO_DATA=true.
     */
    public function run(): void
    {
        // Seeded rows are not admin actions — keep them out of the audit log.
        activity()->disableLogging();

        $this->call([
            AdminSeeder::class,
            PlanSeeder::class,
            CmsPageSeeder::class,
        ]);

        // Demo data uses model factories (Faker is a dev dependency, absent after `composer install --no-dev`).
        if (! app()->isProduction() && config('ra.seed_demo_data') && class_exists(\Faker\Factory::class)) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
