<?php

namespace Database\Seeders;

use App\Models\Company;
use Database\Seeders\Support\SeedCatalog;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        Company::updateOrCreate(
            ['email' => SeedCatalog::COMPANY_EMAIL],
            SeedCatalog::companyAttributes(),
        );
    }
}
