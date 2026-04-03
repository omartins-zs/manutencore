<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Support\SeedCatalog;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $company = SeedCatalog::companyModel();
        $emails = SeedCatalog::userEmails();

        foreach (SeedCatalog::userAttributes($company) as $key => $attributes) {
            User::updateOrCreate(
                ['email' => $emails[$key]],
                $attributes,
            );
        }
    }
}
