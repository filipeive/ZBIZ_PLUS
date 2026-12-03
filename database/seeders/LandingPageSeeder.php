<?php

namespace Database\Seeders;

use App\Services\Cms\LandingPageContentService;
use Illuminate\Database\Seeder;

class LandingPageSeeder extends Seeder
{
    public function run(): void
    {
        app(LandingPageContentService::class)->seedDefaults(false);
    }
}
