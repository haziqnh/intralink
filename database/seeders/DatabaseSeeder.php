<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            SystemSettingsSeeder::class,
            AcademicAndSettingsSeeder::class,
            RubricsSeeder::class,
            DemoUsersAndStudentsSeeder::class,
            DemoCompaniesAndOpeningsSeeder::class,
            AlumniPlacementsSeeder::class,
            ShowcaseWorkflowsSeeder::class,
            PolicyDocumentsSeeder::class,
            AuditLogsSeeder::class,
        ]);
    }
}
