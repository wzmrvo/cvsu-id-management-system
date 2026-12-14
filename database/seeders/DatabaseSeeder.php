<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            SettingsSeeder::class,
            LegalDocumentSeeder::class,
            MessagingSettingsSeeder::class,
            StudentTypeOptionSeeder::class,
            InitialAdminSeeder::class,
            CardTemplateSeeder::class,
        ]);

        if (app()->environment(['local', 'testing'])) {
            $this->call(DemoSeeder::class);
        }
    }
}
